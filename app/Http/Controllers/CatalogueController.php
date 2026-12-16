<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\CataloguePresenter;
use App\Support\ResponsiveCover;
use App\Support\Screen;
use App\Support\SiteMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogueController extends Controller
{
    public function __construct(private CataloguePresenter $presenter) {}

    public function index(?string $slug = null): View
    {
        $groups = ProductCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $active = $slug === null ? null : $groups->firstWhere('slug', $slug);
        abort_if($slug !== null && $active === null, 404);

        $products = Product::published()->with(['category:id,name', 'coverFile'])
            ->when($active, fn ($query) => $query->where('category_id', $active->id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12)
            ->through(fn (Product $product): array => $this->presenter->card($product) + [
                'categoryName' => $product->category->name,
                'quoteUrl' => route('inquiries.quote', ['product_id' => $product->id]),
            ]);

        return Screen::render('catalogue.index', [
            'categories' => $groups->map(fn (ProductCategory $category): array => $this->presenter->category($category)
                + ['isCurrent' => $category->is($active)])->all(),
            'activeCategory' => $active ? ['name' => $active->name, 'description' => $active->description] : null,
            'products' => $products,
            'contactUrl' => route('inquiries.contact'),
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::published()->with(['category', 'coverFile', 'catalogueFile', 'galleryImages'])
            ->where('slug', $slug)->firstOrFail();

        return Screen::render('catalogue.show', [
            'product' => $this->presenter->product($product),
            'quoteUrl' => route('inquiries.quote'),
            'preview' => false,
        ]);
    }

    public function articleImage(string $slug, int $file): StreamedResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image($product->articleImages()->whereKey($file)->first());
    }

    public function galleryImage(Request $request, string $slug, int $file): BinaryFileResponse|StreamedResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $image = $product->galleryImages()->whereKey($file)->firstOrFail();
        $width = $request->query('w');
        if (is_string($width) && in_array((int) $width, ResponsiveCover::WIDTHS, true)
            && $width === (string) (int) $width && ($response = ResponsiveCover::response($request, $image, (int) $width))) {
            return $response;
        }

        return SiteMedia::image($image);
    }

    public function media(Request $request, string $slug, string $kind): BinaryFileResponse|StreamedResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $params = $request->query();
        $width = $params['w'] ?? null;
        if ($kind === 'cover' && is_string($width)
            && in_array($width, array_map('strval', ResponsiveCover::WIDTHS), true)) {
            $file = $product->coverFile;
            abort_unless($file, 404);
            abort_if(isset($params['v']) && $params['v'] !== (string) $file->id, 404);

            if ($response = ResponsiveCover::response($request, $file, (int) $width)) {
                return $response;
            }
        }

        return self::mediaResponse($product, $kind, $request->boolean('view'));
    }

    public static function mediaResponse(Product $product, string $kind, bool $inlineCatalogue = false): BinaryFileResponse|StreamedResponse
    {
        $file = $kind === 'cover' ? $product->coverFile : $product->catalogueFile;
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->storage_path), 404);

        $headers = [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($kind === 'catalogue' && $inlineCatalogue) {
            abort_unless($file->mime_type === 'application/pdf', 404);

            return response()->download($disk->path($file->storage_path), $file->original_name, $headers, 'inline')->setPrivate();
        }

        return $disk->response($file->storage_path, $file->original_name, $headers, $kind === 'cover' ? 'inline' : 'attachment');
    }
}
