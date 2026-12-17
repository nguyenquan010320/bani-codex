<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\ArticleMedia;
use App\Support\CataloguePresenter;
use App\Support\Screen;
use App\Support\SiteMedia;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffProductController extends Controller
{
    public function __construct(private CataloguePresenter $presenter) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        abort_unless($status === null || in_array($status, Product::STATUSES, true), 404);

        return Screen::render('staff.products.index', [
            'products' => Product::query()->with('category')->when($status, fn ($query) => $query->where('status', $status))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'statuses' => Product::STATUSES,
            'createUrl' => route('staff.products.create'),
        ]);
    }

    public function create(): View
    {
        return $this->form();
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        return $this->save($request, $product);
    }

    public function preview(Product $product): View
    {
        $product->load(['category', 'coverFile', 'catalogueFile', 'galleryImages']);

        return Screen::render('catalogue.show', [
            'product' => $this->presenter->product($product, preview: true),
            'quoteUrl' => null,
            'preview' => true,
            'previewStatus' => $product->status,
        ]);
    }

    public function media(Request $request, Product $product, string $kind): BinaryFileResponse|StreamedResponse
    {
        return CatalogueController::mediaResponse($product, $kind, $request->boolean('view'));
    }

    public function articleImage(Product $product, int $file): StreamedResponse
    {
        return SiteMedia::image($product->articleImages()->whereKey($file)->first());
    }

    public function galleryImage(Product $product, int $file): StreamedResponse
    {
        return SiteMedia::image($product->galleryImages()->whereKey($file)->first());
    }

    public function publish(Product $product): RedirectResponse
    {
        DB::transaction(function () use ($product): void {
            $category = ProductCategory::query()->lockForUpdate()->findOrFail($product->category_id);
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);
            $this->checkCategory($current, $product);
            $this->checkPublishable($current, $category);
            $current->fill(['status' => 'published', 'published_at' => $current->published_at ?? now()])->save();
        }, 3);

        return redirect()->route('staff.products.edit', $product, 303)->with('status', 'Đã xuất bản sản phẩm.');
    }

    public function hide(Product $product): RedirectResponse
    {
        DB::transaction(function () use ($product): void {
            ProductCategory::query()->lockForUpdate()->findOrFail($product->category_id);
            $current = Product::query()->lockForUpdate()->findOrFail($product->id);
            $this->checkCategory($current, $product);
            if ($current->status === 'published') {
                $current->update(['status' => 'hidden']);
            }
        }, 3);

        return redirect()->route('staff.products.edit', $product, 303)->with('status', 'Đã ẩn sản phẩm.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        ArticleMedia::deleteArticle($product);

        return redirect()->route('staff.products.index', status: 303)->with('status', 'Đã xóa sản phẩm.');
    }

    private function form(?Product $product = null): View
    {
        $product?->load(['variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'), 'coverFile', 'catalogueFile', 'galleryImages', 'articleImages']);

        return Screen::render('staff.products.form', [
            'product' => $product,
            'categories' => ProductCategory::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'is_active']),
            'variants' => $product?->variants ?? [],
            'editorBody' => $this->presenter->editorBody((string) old('body', $product?->body)),
            'media' => [
                'cover' => $product?->coverFile ? [
                    'name' => $product->coverFile->original_name,
                    'url' => route('staff.products.media', ['product' => $product, 'kind' => 'cover']),
                ] : null,
                'catalogue' => $product?->catalogueFile ? [
                    'name' => $product->catalogueFile->original_name,
                    'url' => route('staff.products.media', ['product' => $product, 'kind' => 'catalogue']),
                ] : null,
            ],
            'actionUrls' => [
                'save' => $product ? route('staff.products.update', $product) : route('staff.products.store'),
                'preview' => $product ? route('staff.products.preview', $product) : null,
                'public' => $product?->status === 'published' && $product->category?->is_active
                    ? route('catalogue.show', $product->slug) : null,
                'publish' => $product && $product->status !== 'published' ? route('staff.products.publish', $product) : null,
                'hide' => $product?->status === 'published' ? route('staff.products.hide', $product) : null,
            ],
        ]);
    }

    private function save(Request $request, ?Product $product = null): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists(ProductCategory::class, 'id')],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'summary' => ['nullable', 'string', 'max:12000'],
            'body' => ['nullable', 'required_with:article_images', 'string', 'max:100000'],
            'unit' => ['nullable', 'string', 'max:40'],
            'cover' => [Rule::prohibitedIf($request->boolean('remove_cover')), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'catalogue' => [Rule::prohibitedIf($request->boolean('remove_catalogue')), 'nullable', 'file', 'mimes:pdf', 'max:20480'],
            'remove_cover' => ['sometimes', 'boolean'],
            'remove_catalogue' => ['sometimes', 'boolean'],
            'gallery_images' => ['sometimes', 'array', 'max:'.Product::MAX_GALLERY_IMAGES],
            'gallery_images.*' => SiteMedia::imageRules(),
            'remove_gallery_images' => ['sometimes', 'array', 'max:'.Product::MAX_GALLERY_IMAGES],
            'remove_gallery_images.*' => ['required', 'integer', 'min:1', 'distinct'],
            'variants' => ['sometimes', 'array', 'max:100'],
            'variants.*' => ['array:id,label,code,specs,unit,is_active,sort_order'],
            'variants.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'variants.*.label' => ['required', 'string', 'max:160'],
            'variants.*.code' => ['nullable', 'string', 'max:64'],
            'variants.*.unit' => ['nullable', 'string', 'max:40'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
            'variants.*.sort_order' => ['sometimes', 'integer', 'between:0,2147483647'],
            'variants.*.specs' => ['nullable', 'array', 'max:50'],
            'variants.*.specs.*' => ['array:label,value,unit'],
            'variants.*.specs.*.label' => ['required', 'string', 'max:120'],
            'variants.*.specs.*.value' => ['required', 'string', 'max:180'],
            'variants.*.specs.*.unit' => ['nullable', 'string', 'max:40'],
        ] + ArticleMedia::rules(), [
            'cover.prohibited' => 'Chọn gỡ ảnh bìa hoặc tải ảnh bìa mới cho lần lưu này.',
            'catalogue.prohibited' => 'Chọn gỡ catalogue PDF hoặc tải PDF mới cho lần lưu này.',
            'gallery_images.max' => 'Mỗi sản phẩm dùng tối đa '.Product::MAX_GALLERY_IMAGES.' ảnh trong bộ ảnh.',
            'gallery_images.*.mimes' => 'Ảnh trong bộ ảnh phải là JPEG, PNG hoặc WebP.',
            'gallery_images.*.max' => 'Mỗi ảnh trong bộ ảnh tối đa 5 MB.',
            'gallery_images.*.uploaded' => 'Không tải được ảnh trong bộ ảnh. Hãy chọn ảnh dưới 5 MB và thử lại.',
        ]);

        $uploads = [];
        $galleryUploads = [];
        try {
            ArticleMedia::store($request->file('article_images', []), $uploads);
            foreach (array_filter($request->file('gallery_images', [])) as $image) {
                $galleryUploads[] = SiteMedia::store($image);
            }
            if (isset($data['body'])) {
                $data['body'] = $this->presenter->editorBody($data['body']);
            }
            foreach (['cover', 'catalogue'] as $kind) {
                if ($file = $request->file($kind)) {
                    $path = $file->store('catalogue', 'local');
                    if ($path === false) {
                        throw new RuntimeException('Không lưu được tệp sản phẩm.');
                    }
                    $uploads[$kind] = [
                        'storage_path' => $path,
                        'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                        'mime_type' => $file->getMimeType(),
                        'size_bytes' => $file->getSize(),
                    ];
                }
            }

            [$saved, $detached] = DB::transaction(function () use ($product, $data, $uploads, $galleryUploads): array {
                $groupIds = array_unique(array_filter([$product?->category_id, (int) $data['category_id']]));
                $groups = ProductCategory::query()->whereKey($groupIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $category = $groups->get((int) $data['category_id']);
                if (! $category) {
                    throw ValidationException::withMessages(['category_id' => 'Nhóm sản phẩm không còn tồn tại.']);
                }

                $current = $product ? Product::query()->lockForUpdate()->findOrFail($product->id) : new Product;
                if ($product) {
                    $this->checkCategory($current, $product);
                }
                $slug = $data['slug'] ?? $current->slug ?? $this->uniqueSlug($data['name']);
                if ($current->published_at !== null && $slug !== $current->slug) {
                    throw ValidationException::withMessages(['slug' => 'Giữ nguyên đường dẫn đã xuất bản.']);
                }

                $current->fill(Arr::only($data, ['category_id', 'name', 'summary', 'body', 'unit']) + ['slug' => $slug]);
                if ($current->status === 'published') {
                    $this->checkPublishable($current, $category);
                }
                $detached = [];
                foreach (['cover', 'catalogue'] as $kind) {
                    if (! isset($uploads[$kind]) && ! ($data['remove_'.$kind] ?? false)) {
                        continue;
                    }
                    $field = $kind.'_file_id';
                    $detached[] = $current->$field;
                    $current->$field = isset($uploads[$kind]) ? MediaFile::create($uploads[$kind])->id : null;
                }
                $current->save();
                $this->saveVariants($current, $data['variants'] ?? []);
                $removeGalleryIds = $data['remove_gallery_images'] ?? [];
                if ($removeGalleryIds || $galleryUploads) {
                    $this->saveGallery($current, $removeGalleryIds, $galleryUploads);
                    $detached = [...$detached, ...$removeGalleryIds];
                }
                if (array_key_exists('body', $data)) {
                    $detached = [...$detached, ...ArticleMedia::sync($current, $uploads)];
                }

                return [$current, array_unique(array_filter($detached))];
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_column([...$uploads, ...$galleryUploads], 'storage_path'));

            if ($exception instanceof UniqueConstraintViolationException) {
                $field = str_contains($exception->getMessage(), 'product_variants') ? 'variants' : 'slug';
                throw ValidationException::withMessages([$field => $field === 'variants'
                    ? 'Nhãn quy cách phải khác nhau trong cùng sản phẩm.'
                    : 'Đường dẫn sản phẩm đã được sử dụng.']);
            }

            throw $exception;
        }

        foreach ($detached as $fileId) {
            SiteMedia::deleteIfUnused($fileId);
        }

        $redirect = redirect()->route('staff.products.edit', $saved, 303)->with('status', 'Đã lưu sản phẩm.');

        return ArticleMedia::saveResponse($request, $redirect);
    }

    private function saveGallery(Product $product, array $removeIds, array $uploads): void
    {
        $gallery = $product->galleryImages();
        $existing = $gallery->pluck('media_files.id')->all();
        if (array_diff($removeIds, $existing)) {
            throw ValidationException::withMessages(['gallery_images' => 'Bộ ảnh đã thay đổi. Hãy tải lại trang trước khi lưu.']);
        }
        if (count($existing) - count($removeIds) + count($uploads) > Product::MAX_GALLERY_IMAGES) {
            throw ValidationException::withMessages(['gallery_images' => 'Mỗi sản phẩm dùng tối đa '.Product::MAX_GALLERY_IMAGES.' ảnh trong bộ ảnh. Hãy gỡ bớt ảnh rồi lưu lại.']);
        }

        $gallery->detach($removeIds);
        foreach ($uploads as $image) {
            $gallery->attach(MediaFile::create($image)->id);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::substr(Str::slug($name), 0, 170) ?: 'san-pham';
        $base = rtrim($base, '-');
        $slug = $base;
        for ($suffix = 2; Product::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = "$base-$suffix";
        }

        return $slug;
    }

    private function saveVariants(Product $product, array $variants): void
    {
        $existing = $product->variants()->lockForUpdate()->get()->keyBy('id');

        foreach ($variants as $index => $data) {
            $id = $data['id'] ?? null;
            if ($id !== null && ! $existing->has($id)) {
                throw ValidationException::withMessages(["variants.$index.id" => 'Quy cách không thuộc sản phẩm này.']);
            }
            if ($id !== null && $existing[$id]->label !== $data['label']) {
                // Free previous labels before writing renamed entries, including swaps.
                $existing[$id]->update(['label' => (string) Str::uuid()]);
            }
        }

        foreach ($variants as $data) {
            $variant = isset($data['id']) ? $existing[$data['id']] : $product->variants()->make();
            $attributes = Arr::except($data, ['id']);
            if (is_array($attributes['specs'] ?? null)) {
                $attributes['specs'] = array_values($attributes['specs']);
            }
            $variant->fill($attributes)->save();
        }
    }

    private function checkCategory(Product $current, Product $original): void
    {
        if ($original->category_id !== $current->category_id) {
            throw ValidationException::withMessages(['category_id' => 'Nhóm sản phẩm vừa thay đổi. Tải lại và thử lại.']);
        }
    }

    private function checkPublishable(Product $product, ProductCategory $category): void
    {
        $errors = [];
        if (! $category->is_active) {
            $errors['category_id'] = 'Chọn nhóm đang hiển thị để xuất bản.';
        }
        if (blank($product->summary)) {
            $errors['summary'] = 'Nhập mô tả ngắn để xuất bản.';
        }
        if (blank(strip_tags($this->presenter->cleanBody($product->body ?? '')))) {
            $errors['body'] = 'Nhập nội dung giới thiệu để xuất bản.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
