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
        $product = Product::published()->with(['category', 'publicVariants', 'coverFile', 'catalogueFile'])
            ->where('slug', $slug)->firstOrFail();

        return Screen::render('catalogue.show', [
            'product' => $this->presenter->product($product),
            'variants' => $this->presenter->variants($product),
            'quoteUrl' => route('inquiries.quote'),
            'preview' => false,
        ]);
    }

    public function articleImage(string $slug, int $file): StreamedResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image($product->articleImages()->whereKey($file)->first());
    }

    public function media(Request $request, string $slug, string $kind): BinaryFileResponse|StreamedResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $params = $request->query();
        $width = $params['w'] ?? null;
        if ($kind === 'cover' && is_string($width)
            && in_array($width, array_map('strval', ResponsiveCover::WIDTHS), true)) {
            $file = $product->coverFile;
            abort_unless($file && Storage::disk('local')->exists($file->storage_path), 404);
            abort_if(isset($params['v']) && $params['v'] !== (string) $file->id, 404);

            if ($path = ResponsiveCover::cachedPath($file, (int) $width)) {
                $response = response()->file($path, [
                    'Content-Type' => 'image/webp',
                    'Cache-Control' => 'private, no-cache',
                    'X-Content-Type-Options' => 'nosniff',
                ])->setPrivate()->setAutoEtag();
                $response->isNotModified($request);

                return $response;
            }
        }

        return self::mediaResponse($product, $kind);
    }

    public static function mediaResponse(Product $product, string $kind): StreamedResponse
    {
        $file = $kind === 'cover' ? $product->coverFile : $product->catalogueFile;
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->storage_path), 404);

        return $disk->response($file->storage_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $kind === 'cover' ? 'inline' : 'attachment');
    }
}
