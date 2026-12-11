<?php

namespace App\Http\Controllers;

use App\Models\HomeBannerSlide;
use App\Models\HomeBenefit;
use App\Models\HomePageSetting;
use App\Models\HomeTestimonial;
use App\Models\MediaFile;
use App\Support\CompanyDirectory;
use App\Support\HomeBanner;
use App\Support\HomeBenefits;
use App\Support\HomeFeaturedSection;
use App\Support\HomeTestimonials;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use App\Support\WebsiteCopy;
use App\Support\YouTubeVideo;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StaffHomePageController extends Controller
{
    public function edit(Request $request, SiteProfile $profile): View
    {
        $homeSettings = HomePageSetting::current()?->load('aboutImage');
        $featured = [];
        if ($homeSettings?->supportsFeaturedItems()) {
            foreach (HomeFeaturedSection::cases() as $section) {
                $saved = $section->saved($homeSettings);
                $featured[$section->value] = $section->formOptions($saved) + ['section' => $section, 'saved' => $saved];
            }
        }

        return Screen::render('staff.website.home', [
            'homeSettings' => $homeSettings,
            'bannerSlides' => $homeSettings && HomeBanner::managed() ? HomeBanner::slides($homeSettings) : [],
            'copy' => $homeSettings?->supportsCopy() ? WebsiteCopy::home($profile->brand()['name'], $homeSettings) : [],
            'featured' => $featured,
            'benefits' => HomeBenefits::managed() ? HomeBenefits::cards($profile->brand()) : [],
            'testimonials' => HomeTestimonials::managed() ? HomeTestimonial::orderBy('position')->orderBy('id')->get() : null,
            'directoryVisibility' => $request->user()->hasRole('admin') ? [
                CompanyDirectory::Members->value => CompanyDirectory::Members->hasPublicEntries(),
                CompanyDirectory::Partners->value => CompanyDirectory::Partners->hasPublicEntries(),
            ] : [],
        ]);
    }

    public function featured(Request $request, HomeFeaturedSection $section): RedirectResponse
    {
        $settings = HomePageSetting::current();
        abort_unless($settings?->supportsFeaturedItems(), 503);
        $field = $section->field();
        $limit = $section->selectionLimit($section->saved($settings));
        $data = $request->validate([
            $field => ['present', 'array', 'list', 'max:'.$limit],
            $field.'.*' => ['nullable', 'integer', 'min:1', 'distinct'],
        ], [
            $field.'.max' => "Chọn tối đa $limit mục cho khối này.",
            $field.'.*.distinct' => 'Mỗi mục chỉ được chọn một lần trong cùng khối.',
        ]);
        $ids = array_values(array_map('intval', array_filter($data[$field], fn ($id) => $id !== null)));

        DB::transaction(function () use ($section, $ids, $field): void {
            $settings = HomePageSetting::lockForUpdate()->findOrFail(1);
            // An old selection can be kept or removed after it becomes hidden. A new selection must be public.
            $new = array_values(array_diff($ids, $section->saved($settings)));
            if ($new !== [] && $section->published()->whereKey($new)->count() !== count($new)) {
                throw ValidationException::withMessages([$field => 'Chỉ có thể chọn thêm mục đang công khai.']);
            }
            $settings->featured_items = array_replace($settings->featured_items ?? [], [$section->value => $ids]);
            $settings->save();
        }, 3);

        return redirect(route('staff.website.home').'#noi-bat-'.$section->value, 303)
            ->with('homepage_featured_saved', $section->value);
    }

    public function copy(Request $request, string $block, SiteProfile $profile): RedirectResponse
    {
        $settings = HomePageSetting::current();
        abort_unless($settings?->supportsCopy(), 503);
        $fields = WebsiteCopy::home($profile->brand()['name'], $settings)[$block];
        $data = $request->validate(WebsiteCopy::rules($fields), [], array_map(fn ($field) => $field['label'], $fields));

        return $this->save($request, $block, [], function (HomePageSetting $settings) use ($fields, $data): array {
            $this->updateCopy($settings, $fields, $data);

            return [];
        });
    }

    public function banner(Request $request): RedirectResponse
    {
        abort_unless(HomePageSetting::current() && HomeBanner::managed(), 503);
        $slots = array_keys(HomeBanner::SLOTS);
        $rules = [
            'banner_title' => ['nullable', 'string', 'max:120'],
            'slide_order' => ['required', 'array', 'list', 'size:3'],
            'slide_order.*' => ['required', 'string', Rule::in($slots), 'distinct:strict'],
            'slides' => ['required', 'array:'.implode(',', $slots), 'size:3'],
        ];
        $messages = [
            'banner_title.max' => 'Tiêu đề trang chủ dài tối đa 120 ký tự.',
            'slide_order.size' => 'Thứ tự phải gồm đủ ba slide.',
            'slide_order.*.in' => 'Slide được chọn không hợp lệ.',
            'slide_order.*.distinct' => 'Mỗi slide chỉ xuất hiện một lần.',
            'slides.size' => 'Cần gửi đủ thông tin của ba slide.',
            'slides.*.alt.max' => 'Mô tả ảnh dài tối đa 255 ký tự.',
        ];
        $uploads = [];

        foreach ($slots as $slot) {
            $prefix = 'slides.'.$slot;
            $rules[$prefix] = ['required', 'array:alt,desktop,mobile,remove_desktop,remove_mobile'];
            $rules[$prefix.'.alt'] = ['nullable', 'string', 'max:255'];
            foreach (HomeBanner::DEVICES as $device => $label) {
                $field = $prefix.'.'.$device;
                $removal = $prefix.'.remove_'.$device;
                $rules[$field] = [Rule::prohibitedIf($request->boolean($removal)), ...SiteMedia::imageRules()];
                $rules[$removal] = ['sometimes', 'boolean'];
                $messages[$field.'.prohibited'] = 'Chọn tải ảnh mới hoặc dùng lại ảnh mặc định cho '.$label.'.';
                $messages += $this->imageMessages($field);
                if ($request->hasFile($field)) {
                    $uploads[$field] = $request->file($field);
                }
            }
        }
        $data = $request->validate($rules, $messages);

        return $this->save($request, 'banner', $uploads, function (HomePageSetting $settings, array $imageIds) use ($data): array {
            $slides = HomeBannerSlide::orderBy('slot')->lockForUpdate()->get()->keyBy('slot');
            $detached = [];
            foreach ($data['slide_order'] as $index => $slot) {
                $slide = $slides[$slot];
                $fields = $data['slides'][$slot];
                $slide->position = $index + 1;
                $slide->image_alt = $fields['alt'] ?? null;

                foreach (array_keys(HomeBanner::DEVICES) as $device) {
                    $column = $device.'_image_id';
                    $previous = $slide->{$column};
                    $slide->{$column} = ! empty($fields['remove_'.$device])
                        ? null
                        : ($imageIds['slides.'.$slot.'.'.$device] ?? $previous);
                    if ($previous !== null && $previous !== $slide->{$column}) {
                        $detached[] = $previous;
                    }
                }
                $slide->save();
            }

            $title = $data['banner_title'] ?? null;
            $settings->banner_title = $title === HomePageSetting::BANNER_TITLE ? null : $title;
            // Keep the legacy image reference valid if the slide migration is rolled back.
            $settings->banner_image_id = $slides['aac']->desktop_image_id;
            $settings->banner_image_alt = $slides['aac']->image_alt;

            return $detached;
        });
    }

    public function about(Request $request, SiteProfile $profile): RedirectResponse
    {
        $settings = HomePageSetting::current();
        abort_unless($settings, 503);
        $fields = $settings->supportsCopy() ? WebsiteCopy::home($profile->brand()['name'], $settings)['gioi-thieu'] : [];
        $data = $request->validate([
            'about_mode' => ['required', Rule::in(['logo', 'image', 'youtube'])],
            'about_image' => ['exclude_unless:about_mode,image', ...SiteMedia::imageRules()],
            'about_image_alt' => ['exclude_unless:about_mode,image', 'nullable', 'string', 'max:255'],
            'about_video_url' => ['exclude_unless:about_mode,youtube', 'required', 'string', 'max:2048', function ($attribute, $value, $fail): void {
                if (YouTubeVideo::id($value) === null) {
                    $fail('Nhập đường dẫn tới một video YouTube hợp lệ qua HTTPS.');
                }
            }],
        ] + WebsiteCopy::rules($fields), [
            'about_mode.*' => 'Chọn logo, ảnh tải lên hoặc video YouTube.',
            'about_video_url.required' => 'Nhập đường dẫn video YouTube.',
            'about_video_url.max' => 'Đường dẫn video dài tối đa 2048 ký tự.',
            'about_image_alt.max' => 'Mô tả ảnh dài tối đa 255 ký tự.',
        ] + $this->imageMessages('about_image'), array_map(fn ($field) => $field['label'], $fields));

        $upload = $data['about_image'] ?? null;

        return $this->save($request, 've-chung-toi', $upload ? ['about' => $upload] : [],
            function (HomePageSetting $settings, array $imageIds) use ($data, $fields): array {
                $imageId = $imageIds['about'] ?? null;
                $this->updateCopy($settings, $fields, $data);
                $settings->about_mode = $data['about_mode'];
                if ($settings->about_mode === 'youtube') {
                    $settings->about_video_id = YouTubeVideo::id($data['about_video_url']);
                }
                if ($settings->about_mode !== 'image') {
                    return [];
                }

                $oldImage = $settings->about_image_id;
                if ($imageId === null && $oldImage === null) {
                    throw ValidationException::withMessages(['about_image' => 'Chọn ảnh để hiển thị trong khối Về chúng tôi.']);
                }
                $settings->about_image_id = $imageId ?? $oldImage;
                $settings->about_image_alt = $data['about_image_alt'] ?? null;

                return $imageId !== null && $oldImage !== null ? [$oldImage] : [];
            });
    }

    public function benefits(Request $request, SiteProfile $profile): RedirectResponse
    {
        $settings = HomePageSetting::current();
        abort_unless($settings?->supportsCopy() && HomeBenefits::managed(), 503);

        $slots = array_keys(HomeBenefits::DEFAULTS);
        $fields = WebsiteCopy::home($profile->brand()['name'], $settings)['loi-ich'];
        $rules = WebsiteCopy::rules($fields) + [
            'benefit_order' => ['required', 'array', 'list', 'size:3'],
            'benefit_order.*' => ['required', 'string', Rule::in($slots), 'distinct:strict'],
            'benefits' => ['required', 'array:'.implode(',', $slots), 'size:3'],
        ];
        $messages = [
            'benefit_order.*.in' => 'Thứ tự chỉ nhận ba thẻ lợi ích hiện có.',
            'benefit_order.*.distinct' => 'Mỗi thẻ chỉ xuất hiện một lần.',
        ];
        $labels = array_map(fn ($field) => $field['label'], $fields);
        $uploads = [];
        foreach ($slots as $slot) {
            $prefix = 'benefits.'.$slot;
            $file = $prefix.'.image';
            $rules[$prefix] = ['required', 'array:title,description,alt,image,reset_image'];
            $rules[$prefix.'.title'] = ['required', 'string', 'max:100'];
            $rules[$prefix.'.description'] = ['required', 'string', 'max:500'];
            $rules[$prefix.'.alt'] = ['nullable', 'string', 'max:255'];
            $rules[$prefix.'.reset_image'] = ['sometimes', 'boolean'];
            $rules[$file] = [Rule::prohibitedIf($request->boolean($prefix.'.reset_image')), ...SiteMedia::imageRules()];
            $messages += $this->imageMessages($file) + [
                $file.'.prohibited' => 'Chọn tải ảnh mới hoặc dùng lại ảnh mặc định.',
            ];
            $labels += [
                $prefix.'.title' => 'Tiêu đề thẻ',
                $prefix.'.description' => 'Mô tả thẻ',
                $prefix.'.alt' => 'Mô tả ảnh',
            ];
            if ($request->hasFile($file)) {
                $uploads[$slot] = $request->file($file);
            }
        }
        $data = $request->validate($rules, $messages, $labels);

        return $this->save($request, 'loi-ich', $uploads, function (HomePageSetting $settings, array $imageIds) use ($data, $fields): array {
            $this->updateCopy($settings, $fields, $data);
            $detached = [];
            foreach ($data['benefit_order'] as $index => $slot) {
                $card = HomeBenefit::firstOrNew(['slot' => $slot]);
                $values = $data['benefits'][$slot];
                $old = $card->image_id;
                $image = ! empty($values['reset_image']) ? null : ($imageIds[$slot] ?? $old);
                $card->fill([
                    'position' => $index + 1,
                    'title' => $values['title'],
                    'description' => $values['description'],
                    'image_alt' => $values['alt'] ?? null,
                    'image_id' => $image,
                ])->save();
                if ($old && $old !== $image) {
                    $detached[] = $old;
                }
            }

            return $detached;
        });
    }

    public function testimonial(Request $request, ?int $testimonial = null): RedirectResponse
    {
        abort_unless(HomePageSetting::current() && HomeTestimonials::managed(), 503);
        if ($testimonial !== null) {
            HomeTestimonial::findOrFail($testimonial);
        }
        $field = 'feedback.'.($testimonial ?? 'new');
        $avatar = $field.'.avatar';
        $rules = [
            $field.'.quote' => ['required', 'string', 'max:1500'],
            $field.'.name' => ['required', 'string', 'max:120'],
            $field.'.role' => ['nullable', 'string', 'max:160'],
            $avatar => [Rule::prohibitedIf($request->boolean($field.'.remove_avatar')), ...SiteMedia::imageRules()],
            $field.'.remove_avatar' => ['sometimes', 'boolean'],
        ];
        $data = $request->validate($rules, $this->imageMessages($avatar) + [
            $avatar.'.prohibited' => 'Chọn tải ảnh mới hoặc gỡ ảnh hiện tại.',
        ], [
            $field.'.quote' => 'Trích dẫn',
            $field.'.name' => 'Tên người nhận xét',
            $field.'.role' => 'Chức danh hoặc đơn vị',
        ]);
        $values = data_get($data, $field);
        $upload = $values['avatar'] ?? null;

        return $this->save($request, 'khach-hang', $upload ? ['avatar' => $upload] : [],
            function (HomePageSetting $settings, array $imageIds) use ($testimonial, $values): array {
                $entry = $testimonial === null ? new HomeTestimonial : HomeTestimonial::findOrFail($testimonial);
                $old = $entry->avatar_id;
                if (! $entry->exists) {
                    $entry->position = HomeTestimonial::max('position') + 1;
                }
                $entry->avatar_id = ! empty($values['remove_avatar']) ? null : ($imageIds['avatar'] ?? $old);
                $entry->fill([
                    'quote' => $values['quote'],
                    'name' => $values['name'],
                    'role' => $values['role'] ?? null,
                ])->save();

                return $old && $old !== $entry->avatar_id ? [$old] : [];
            }, saved: 'testimonial-saved');
    }

    public function testimonialVisibility(Request $request, int $testimonial): RedirectResponse
    {
        abort_unless(HomeTestimonials::managed(), 503);
        $data = $request->validate(['is_published' => ['required', 'boolean']]);
        $entry = HomeTestimonial::findOrFail($testimonial);
        $entry->is_published = $data['is_published'];
        $entry->save();

        return redirect(route('staff.website.home').'#sua-khach-hang', 303)
            ->with('homepage_saved', $entry->is_published ? 'testimonial-published' : 'testimonial-hidden');
    }

    public function testimonialReorder(Request $request, int $testimonial): RedirectResponse
    {
        abort_unless(HomeTestimonials::managed(), 503);
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        DB::transaction(function () use ($testimonial, $data): void {
            HomePageSetting::lockForUpdate()->findOrFail(1);
            $entries = HomeTestimonial::orderBy('position')->orderBy('id')->get();
            $index = $entries->search(fn (HomeTestimonial $entry) => $entry->id === $testimonial);
            abort_if($index === false, 404);
            $neighbor = $entries->get($index + ($data['direction'] === 'up' ? -1 : 1));
            if ($neighbor) {
                $entry = $entries[$index];
                [$entry->position, $neighbor->position] = [$neighbor->position, $entry->position];
                $entry->save();
                $neighbor->save();
            }
        }, 3);

        return redirect(route('staff.website.home').'#sua-khach-hang', 303)->with('homepage_saved', 'testimonial-order');
    }

    private function updateCopy(HomePageSetting $settings, array $fields, array $data): void
    {
        if (array_intersect_key($data, $fields) !== []) {
            $settings->copy_overrides = WebsiteCopy::merge($fields, $settings->copy_overrides ?? [], $data) ?: null;
        }
    }

    public function image(string $block, int $file): StreamedResponse
    {
        $settings = HomePageSetting::current();
        $image = match ($block) {
            'banner' => HomeBanner::image($settings, $file),
            'benefit' => HomeBenefits::image($file),
            'testimonial' => HomeTestimonials::image($file, staff: true),
            'about' => $settings?->aboutImage,
        };
        abort_unless($image?->id === $file, 404);

        return SiteMedia::image($image);
    }

    private function save(Request $request, string $block, array $uploads, Closure $update, ?string $saved = null): RedirectResponse
    {
        $attributes = [];
        $url = route('staff.website.home').'#sua-'.$block;

        try {
            foreach ($uploads as $field => $upload) {
                $attributes[$field] = SiteMedia::store($upload);
            }
            $detached = DB::transaction(function () use ($attributes, $update): array {
                $settings = HomePageSetting::lockForUpdate()->findOrFail(1);
                $imageIds = array_map(fn (array $image) => MediaFile::create($image)->id, $attributes);
                $detached = $update($settings, $imageIds);
                $settings->save();

                return $detached;
            }, 3);
        } catch (Throwable $exception) {
            foreach ($attributes as $image) {
                Storage::disk('local')->delete($image['storage_path']);
            }
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            report($exception);

            return redirect($url, 303)->withInput($request->except('_token'))
                ->withErrors(['homepage' => 'Chưa lưu được thay đổi. Nội dung và ảnh đã lưu vẫn được giữ.']);
        }

        foreach (array_unique($detached) as $file) {
            SiteMedia::deleteIfUnused($file);
        }

        return redirect($url, 303)->with('homepage_saved', $saved ?? $block);
    }

    private function imageMessages(string $field): array
    {
        return [
            $field.'.mimes' => 'Chọn ảnh JPG, PNG hoặc WebP.',
            $field.'.max' => 'Ảnh có dung lượng tối đa 5 MB.',
            $field.'.uploaded' => 'Tải ảnh thất bại. Hãy kiểm tra dung lượng tệp và thử lại.',
        ];
    }
}
