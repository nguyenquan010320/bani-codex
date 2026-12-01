<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\CataloguePresenter;
use App\Support\ContentSection;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\WebsitePresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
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
        $records = $section->model()::query()->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return Screen::render('staff.content.index', compact('section', 'status', 'records') + [
            'canCreate' => $section !== ContentSection::Pages || ! Page::query()->exists(),
        ]);
    }

    public function create(string $contentKey): View
    {
        $section = ContentSection::from($contentKey);
        abort_if($section === ContentSection::Pages && Page::query()->exists(), 404);

        return $this->form($section);
    }

    public function edit(int $id, string $contentKey): View
    {
        $section = ContentSection::from($contentKey);

        return $this->form($section, $section->model()::findOrFail($id));
    }

    public function store(Request $request, string $contentKey): RedirectResponse
    {
        return $this->save($request, ContentSection::from($contentKey));
    }

    public function update(Request $request, int $id, string $contentKey): RedirectResponse
    {
        $section = ContentSection::from($contentKey);

        return $this->save($request, $section, $section->model()::findOrFail($id));
    }

    public function preview(int $id, string $contentKey): View
    {
        $section = ContentSection::from($contentKey);
        $record = $section->model()::findOrFail($id);

        return Screen::render($record instanceof Page ? 'website.about' : 'website.article', [
            'section' => $section->label(),
            'article' => $this->presenter->article($record, preview: true),
            'backUrl' => $section->route('edit', $id),
        ]);
    }

    public function media(int $id, int $file, string $contentKey): StreamedResponse
    {
        $section = ContentSection::from($contentKey);
        $record = $section->model()::findOrFail($id);
        $media = match (true) {
            $record instanceof Project => $record->images()->whereKey($file)->first(),
            $record instanceof Post && $record->cover_file_id === $file => $record->coverFile,
            default => null,
        };

        return SiteMedia::image($media);
    }

    public function publish(int $id, string $contentKey): RedirectResponse
    {
        $section = ContentSection::from($contentKey);
        DB::transaction(function () use ($section, $id): void {
            $record = $section->model()::lockForUpdate()->findOrFail($id);
            $areaIds = $record instanceof Project ? $record->areas()->pluck('business_areas.id')->all() : [];
            $this->checkPublishable($record, $areaIds);
            $record->update(['status' => 'published', 'published_at' => $record->published_at ?? now()]);
        }, 3);

        return redirect($section->route('edit', $id), 303)->with('status', 'Đã xuất bản.');
    }

    public function hide(int $id, string $contentKey): RedirectResponse
    {
        $section = ContentSection::from($contentKey);
        $section->model()::whereKey($id)->where('status', 'published')->update(['status' => 'hidden']);

        return redirect($section->route('edit', $id), 303)->with('status', 'Đã ẩn nội dung.');
    }

    private function form(ContentSection $section, ?Model $record = null): View
    {
        if ($record instanceof Project) {
            $record->load(['areas', 'products', 'images']);
        }

        return Screen::render('staff.content.form', compact('section', 'record') + [
            'chosenAreas' => old('area_ids', $record instanceof Project ? $record->areas->modelKeys() : []),
            'chosenProducts' => old('product_ids', $record instanceof Project ? $record->products->modelKeys() : []),
            'areas' => $section === ContentSection::Projects ? BusinessArea::orderBy('sort_order')->orderBy('id')->get() : [],
            'products' => $section === ContentSection::Projects ? Product::orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    private function save(Request $request, ContentSection $section, ?Model $record = null): RedirectResponse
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
        $rules += match ($section) {
            ContentSection::Areas => ['sort_order' => ['required', 'integer', 'between:0,2147483647']],
            ContentSection::Posts => ['cover' => SiteMedia::imageRules()],
            ContentSection::Projects => [
                'location' => ['nullable', 'string', 'max:160'],
                'bani_scope' => ['nullable', 'string', 'max:12000'],
                'area_ids' => ['nullable', 'array', 'max:30'],
                'area_ids.*' => ['integer', 'distinct', Rule::exists(BusinessArea::class, 'id')],
                'product_ids' => ['nullable', 'array', 'max:50'],
                'product_ids.*' => ['integer', 'distinct', Rule::exists(Product::class, 'id')],
                'images' => ['nullable', 'array', 'max:8'],
                'images.*' => SiteMedia::imageRules(),
                'remove_images' => ['nullable', 'array', 'max:50'],
                'remove_images.*' => ['integer', 'distinct'],
            ],
            default => [],
        };
        $data = $request->validate($rules);

        $uploads = [];
        try {
            if ($section === ContentSection::Projects) {
                foreach ($request->file('images', []) as $image) {
                    $uploads[] = SiteMedia::store($image);
                }
            }
            $cover = $section === ContentSection::Posts ? $request->file('cover') : null;
            if ($cover) {
                $uploads['cover'] = SiteMedia::store($cover);
            }

            $saved = DB::transaction(function () use ($model, $record, $data, $uploads): Model {
                $current = $record ? $model::lockForUpdate()->findOrFail($record->id) : new $model;
                if ($current->published_at && $current->slug !== $data['slug']) {
                    throw ValidationException::withMessages(['slug' => 'Giữ nguyên đường dẫn đã xuất bản.']);
                }
                $current->fill(Arr::except($data, ['cover', 'images', 'remove_images', 'area_ids', 'product_ids']));
                if ($current instanceof Post && isset($uploads['cover'])) {
                    $current->cover_file_id = MediaFile::create($uploads['cover'])->id;
                }
                if ($current->status === 'published') {
                    $this->checkPublishable($current, $data['area_ids'] ?? []);
                }
                $current->save();

                if ($current instanceof Project) {
                    $current->areas()->sync($data['area_ids'] ?? []);
                    $current->products()->sync($data['product_ids'] ?? []);
                    $current->images()->detach($data['remove_images'] ?? []);
                    $position = (int) $current->images()->max('project_images.sort_order');
                    foreach ($uploads as $image) {
                        $media = MediaFile::create($image);
                        $current->images()->attach($media, ['sort_order' => ++$position]);
                    }
                }

                return $current;
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_column($uploads, 'storage_path'));
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Đường dẫn đã được sử dụng.']);
            }

            throw $exception;
        }

        return redirect($section->route('edit', $saved->id), 303)->with('status', 'Đã lưu nội dung.');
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
            if (blank($record->bani_scope)) {
                $errors['bani_scope'] = 'Nhập hạng mục Bani Group đảm nhận.';
            }
            if (! BusinessArea::published()->whereKey($areaIds)->exists()) {
                $errors['area_ids'] = 'Chọn ít nhất một lĩnh vực đã xuất bản.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
