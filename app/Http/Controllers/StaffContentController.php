<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\ArticleMedia;
use App\Support\CataloguePresenter;
use App\Support\ContentSection;
use App\Support\ProjectArticle;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\WebsitePresenter;
use Illuminate\Database\Eloquent\Model;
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
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffContentController extends Controller
{
    public function __construct(private WebsitePresenter $presenter, private CataloguePresenter $catalogue) {}

    public function index(Request $request, string $contentKey): View
    {
        $section = ContentSection::from($contentKey);
        $status = $request->query('status');
        abort_unless($status === null || in_array($status, Product::STATUSES, true), 404);
        $records = $section->query()->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return Screen::render('staff.content.index', compact('section', 'status', 'records') + [
            'canCreate' => $section !== ContentSection::Pages || ! Page::where('slug', Page::ABOUT_SLUG)->exists(),
        ]);
    }

    public function create(string $contentKey): View
    {
        $section = ContentSection::from($contentKey);
        abort_if($section === ContentSection::Pages && Page::where('slug', Page::ABOUT_SLUG)->exists(), 404);

        return $this->form($section);
    }

    public function edit(int $id, string $contentKey): View
    {
        $section = ContentSection::from($contentKey);

        return $this->form($section, $section->query()->findOrFail($id));
    }

    public function store(Request $request, string $contentKey): RedirectResponse|JsonResponse
    {
        return $this->save($request, ContentSection::from($contentKey));
    }

    public function update(Request $request, int $id, string $contentKey): RedirectResponse|JsonResponse
    {
        $section = ContentSection::from($contentKey);

        return $this->save($request, $section, $section->query()->findOrFail($id));
    }

    public function preview(int $id, string $contentKey): View
    {
        $section = ContentSection::from($contentKey);
        $record = $section === ContentSection::Areas
            ? BusinessArea::withCoverProject()->findOrFail($id)
            : $section->query()->findOrFail($id);

        return Screen::render($record instanceof Page ? 'website.about' : 'website.article', [
            'section' => $section->label(),
            'article' => $this->presenter->article($record, preview: true),
            'backUrl' => $section->route('edit', $id),
        ]);
    }

    public function media(int $id, int $file, string $contentKey): StreamedResponse
    {
        $section = ContentSection::from($contentKey);
        $record = $section->query()->findOrFail($id);
        $media = match (true) {
            $record instanceof Project => $record->images()->whereKey($file)->first(),
            $section->hasCoverUpload() && (int) $record->cover_file_id === $file => $record->coverFile,
            default => null,
        };

        return SiteMedia::image($media ?? ($section->hasArticleImages()
            ? $record->articleImages()->whereKey($file)->first() : null));
    }

    public function publish(int $id, string $contentKey): RedirectResponse
    {
        $section = ContentSection::from($contentKey);
        DB::transaction(function () use ($section, $id): void {
            $record = $section->query()->lockForUpdate()->findOrFail($id);
            $areaIds = $record instanceof Project ? $record->areas()->pluck('business_areas.id')->all() : [];
            $this->checkPublishable($record, $areaIds);
            $record->update(['status' => 'published', 'published_at' => $record->published_at ?? now()]);
        }, 3);

        return redirect($section->route('edit', $id), 303)->with('status', 'Đã xuất bản.');
    }

    public function hide(int $id, string $contentKey): RedirectResponse
    {
        $section = ContentSection::from($contentKey);
        $section->query()->whereKey($id)->where('status', 'published')->update(['status' => 'hidden']);

        return redirect($section->route('edit', $id), 303)->with('status', 'Đã ẩn nội dung.');
    }

    public function destroyArea(int $id): RedirectResponse
    {
        ArticleMedia::deleteArticle(BusinessArea::findOrFail($id));

        return redirect(ContentSection::Areas->route('index'), 303)->with('status', 'Đã xóa bài lĩnh vực.');
    }

    private function form(ContentSection $section, ?Model $record = null): View
    {
        $body = old('body', $record?->body);
        if ($record instanceof Project) {
            $record->load(['areas', 'products', 'images']);
        } elseif ($section->hasCoverUpload()) {
            $record?->load('coverFile');
        }

        return Screen::render('staff.content.form', compact('section', 'record') + [
            'publicUrl' => $record?->status === 'published' ? match ($section) {
                ContentSection::Pages => $record->slug === Page::ABOUT_SLUG ? route('website.about') : null,
                default => route('website.'.$section->value.'.show', $record->slug),
            } : null,
            'chosenAreas' => old('area_ids', $record instanceof Project ? $record->areas->modelKeys() : []),
            'chosenProducts' => old('product_ids', $record instanceof Project ? $record->products->modelKeys() : []),
            'editorBody' => $section === ContentSection::Projects || $section->hasArticleImages()
                ? $this->catalogue->editorBody(is_string($body) ? $body : '', $section->hasArticleImages()) : null,
            'areas' => $section === ContentSection::Projects ? BusinessArea::orderBy('sort_order')->orderBy('id')->get() : [],
            'products' => $section === ContentSection::Projects ? Product::orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    private function save(Request $request, ContentSection $section, ?Model $record = null): RedirectResponse|JsonResponse
    {
        $titleField = $section->titleField();
        $model = $section->model();
        if ($section === ContentSection::Pages) {
            $request->merge(['slug' => Page::ABOUT_SLUG]);
        } elseif ($request->input('slug') === null && is_string($request->input($titleField))) {
            $request->merge(['slug' => $record?->slug ?? rtrim(Str::limit(Str::slug($request->input($titleField)), 155, ''), '-')]);
        }

        $rules = [
            $titleField => ['required', 'string', 'max:'.($section === ContentSection::Areas ? 150 : 180)],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique($model, 'slug')->ignore($record?->id)],
            'body' => ['nullable', 'string', 'max:100000'],
        ];
        if ($section !== ContentSection::Pages) {
            $rules['summary'] = ['nullable', 'string', 'max:12000'];
        }
        if ($section->hasCoverUpload()) {
            $rules['cover'] = [Rule::prohibitedIf($request->boolean('remove_cover')), ...SiteMedia::imageRules()];
            $rules['remove_cover'] = ['sometimes', 'boolean'];
        }
        $rules += match ($section) {
            ContentSection::Areas => ['sort_order' => ['required', 'integer', 'between:0,2147483647']],
            ContentSection::Projects => [
                'location' => ['nullable', 'string', 'max:160'],
                'bani_scope' => ['nullable', 'string', 'max:12000'],
                'area_ids' => ['nullable', 'array', 'max:30'],
                'area_ids.*' => ['integer', 'distinct', Rule::exists(BusinessArea::class, 'id')],
                'product_ids' => ['nullable', 'array', 'max:50'],
                'product_ids.*' => ['integer', 'distinct', Rule::exists(Product::class, 'id')],
                'images' => ['nullable', 'array', 'list', 'max:8'],
                'images.*' => SiteMedia::imageRules(),
                'project_cover' => SiteMedia::imageRules(),
                'article_images' => ['sometimes', 'array', 'max:'.ArticleMedia::MAX_NEW_IMAGES],
                'article_images.*' => SiteMedia::imageRules(),
                'cover_image_id' => ['nullable', 'integer', 'min:1'],
                'gallery' => ['sometimes', 'array'],
                'gallery.*' => ['array:sort_order,caption'],
                'gallery.*.sort_order' => ['required', 'integer', 'between:0,2147483647'],
                'gallery.*.caption' => ['nullable', 'string', 'max:255'],
                'remove_images' => ['nullable', 'array', 'max:50'],
                'remove_images.*' => ['integer', 'min:1', 'distinct'],
            ],
            default => [],
        };
        if ($section->hasArticleImages()) {
            $rules['body'][] = 'required_with:article_images';
            $rules += ArticleMedia::rules();
        }

        $data = $request->validate($rules, [
            'cover.prohibited' => 'Chọn gỡ ảnh đại diện hoặc tải ảnh thay thế cho lần lưu này.',
            'gallery.*.sort_order.*' => 'Thứ tự ảnh phải là số nguyên không âm.',
            'gallery.*.caption.max' => 'Chú thích ảnh chỉ được tối đa 255 ký tự.',
        ]);

        $uploads = [];
        try {
            if ($section === ContentSection::Projects) {
                if (array_key_exists('body', $data) && $data['body'] !== null) {
                    $data['body'] = $this->catalogue->cleanBody($data['body'], projectImages: true);
                }
                $articleFiles = $request->file('article_images', []);
                foreach (array_keys($articleFiles) as $key) {
                    if (! ProjectArticle::isPendingImage($key)) {
                        throw ValidationException::withMessages(['body' => 'Ảnh chèn chưa hợp lệ. Chọn lại ảnh trong bài.']);
                    }
                }
                $projectFiles = $request->file('images', []);
                if ($projectCover = $request->file('project_cover')) {
                    $projectFiles['project_cover'] = $projectCover;
                }
                foreach (array_filter($projectFiles + $articleFiles) as $key => $image) {
                    $uploads[$key] = SiteMedia::store($image);
                }
            }
            if ($section->hasArticleImages()) {
                ArticleMedia::store($request->file('article_images', []), $uploads);
                if (isset($data['body'])) {
                    $data['body'] = $this->catalogue->editorBody($data['body']);
                }
            }
            $cover = $section->hasCoverUpload() ? $request->file('cover') : null;
            if ($cover) {
                $uploads['cover'] = SiteMedia::store($cover);
            }

            [$saved, $detached] = DB::transaction(function () use ($section, $record, $data, $uploads): array {
                $query = $section->query();
                $current = $record ? $query->lockForUpdate()->findOrFail($record->id) : $query->make();
                if (! $record && $section === ContentSection::Recruitment) {
                    $current->kind = Post::RECRUITMENT;
                }
                if ($current->published_at && $current->slug !== $data['slug']) {
                    throw ValidationException::withMessages(['slug' => 'Giữ nguyên đường dẫn đã xuất bản.']);
                }
                $current->fill(Arr::except($data, [
                    'cover', 'remove_cover', 'images', 'gallery', 'cover_image_id', 'remove_images',
                    'project_cover', 'article_images', 'area_ids', 'product_ids',
                ]));
                $detached = [];
                if ($section->hasCoverUpload() && (isset($uploads['cover']) || ($data['remove_cover'] ?? false))) {
                    $detached[] = $current->cover_file_id;
                    $current->cover_file_id = isset($uploads['cover']) ? MediaFile::create($uploads['cover'])->id : null;
                }
                if ($current->status === 'published') {
                    $this->checkPublishable($current, $data['area_ids'] ?? []);
                }
                $current->save();

                if ($current instanceof Project) {
                    $current->areas()->sync($data['area_ids'] ?? []);
                    $current->products()->sync($data['product_ids'] ?? []);
                    $detached = $this->saveProjectImages($current, $data, $uploads);
                } elseif ($section->hasArticleImages() && array_key_exists('body', $data)) {
                    $detached = [...$detached, ...ArticleMedia::sync($current, $uploads)];
                }

                return [$current, $detached];
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_column($uploads, 'storage_path'));
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Đường dẫn đã được sử dụng.']);
            }

            throw $exception;
        }

        foreach (array_filter($detached) as $fileId) {
            SiteMedia::deleteIfUnused($fileId);
        }

        $redirect = redirect($section->route('edit', $saved->id), 303)->with('status', 'Đã lưu nội dung.');

        return $section->hasArticleImages() ? ArticleMedia::saveResponse($request, $redirect) : $redirect;
    }

    private function saveProjectImages(Project $project, array $data, array $uploads): array
    {
        $existingIds = $project->images()->pluck('media_files.id')->all();
        $removeIds = array_map('intval', $data['remove_images'] ?? []);
        $gallery = $data['gallery'] ?? [];
        $coverId = array_key_exists('cover_image_id', $data) ? $data['cover_image_id'] : $project->cover_file_id;
        if ($coverId !== null && ! in_array((int) $coverId, $existingIds, true)) {
            throw ValidationException::withMessages(['cover_image_id' => 'Chọn ảnh bìa từ bộ ảnh của dự án này.']);
        }
        if (array_diff([...array_keys($gallery), ...$removeIds], $existingIds)) {
            throw ValidationException::withMessages(['gallery' => 'Bộ ảnh đã thay đổi hoặc có ảnh không thuộc dự án. Tải lại trang rồi thử lại.']);
        }
        $body = $project->body ?? '';
        $references = ProjectArticle::imageReferences($body);
        $pending = array_filter($references, ProjectArticle::isPendingImage(...));
        $articleUploadKeys = array_filter(array_keys($uploads), ProjectArticle::isPendingImage(...));
        if (array_diff($pending, $articleUploadKeys) || array_diff($articleUploadKeys, $pending)) {
            throw ValidationException::withMessages(['body' => 'Chọn lại các tệp ảnh chèn chưa tải trong bài.']);
        }
        if (array_diff($references, $pending, array_diff($existingIds, $removeIds))) {
            throw ValidationException::withMessages(['body' => 'Ảnh trong bài phải thuộc dự án này. Hãy gỡ ảnh khỏi nội dung trước khi gỡ tệp.']);
        }

        $project->images()->detach($removeIds);
        foreach (array_diff_key($gallery, array_flip($removeIds)) as $fileId => $fields) {
            $project->images()->updateExistingPivot($fileId, $fields);
        }
        $uploadedIds = [];
        if ($uploads !== []) {
            $position = (int) $project->images()->max('project_images.sort_order');
            foreach ($uploads as $key => $image) {
                $media = MediaFile::create($image);
                $project->images()->attach($media, ['sort_order' => ++$position]);
                $uploadedIds[$key] = $media->id;
            }
        }

        if ($pending !== []) {
            $project->body = ProjectArticle::replaceImages($body, fn (string $id) => ProjectArticle::imageMarker(ProjectArticle::isPendingImage($id) ? $uploadedIds[$id] : $id));
        }
        $project->cover_file_id = $uploadedIds['project_cover']
            ?? ($coverId !== null && ! in_array((int) $coverId, $removeIds, true) ? (int) $coverId : null);
        if ($project->isDirty(['body', 'cover_file_id'])) {
            $project->save();
        }

        return $removeIds;
    }

    private function checkPublishable(Model $record, array $areaIds): void
    {
        $errors = [];
        if (! $record instanceof Page && blank($record->summary)) {
            $errors['summary'] = 'Nhập mô tả ngắn để xuất bản.';
        }
        if (! $record instanceof Project && blank(strip_tags($this->catalogue->cleanBody($record->body ?? '')))) {
            $errors['body'] = 'Nhập nội dung để xuất bản.';
        }
        if ($record instanceof Project) {
            if (! BusinessArea::published()->whereKey($areaIds)->exists()) {
                $errors['area_ids'] = 'Chọn ít nhất một lĩnh vực đã xuất bản.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
