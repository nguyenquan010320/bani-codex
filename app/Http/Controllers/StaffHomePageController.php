<?php

namespace App\Http\Controllers;

use App\Models\HomePageSetting;
use App\Models\MediaFile;
use App\Models\MemberCompany;
use App\Support\HomeFeaturedSection;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use App\Support\WebsiteCopy;
use App\Support\YouTubeVideo;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
        $homeSettings = HomePageSetting::current()?->load(['bannerImage', 'aboutImage']);
        $featured = [];
        if ($homeSettings?->supportsFeaturedItems()) {
            foreach (HomeFeaturedSection::cases() as $section) {
                $saved = $section->saved($homeSettings);
                $featured[$section->value] = $section->formOptions($saved) + ['section' => $section, 'saved' => $saved];
            }
        }

        return Screen::render('staff.website.home', [
            'homeSettings' => $homeSettings,
            'copy' => $homeSettings?->supportsCopy() ? WebsiteCopy::home($profile->brand()['name'], $homeSettings) : [],
            'featured' => $featured,
            'membersPublic' => $request->user()->hasRole('admin') && MemberCompany::visible()->exists(),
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

        return $this->save($request, $block, null, function (HomePageSetting $settings) use ($fields, $data): ?int {
            $this->updateCopy($settings, $fields, $data);

            return null;
        });
    }

    public function banner(Request $request, SiteProfile $profile): RedirectResponse
    {
        $settings = HomePageSetting::current();
        abort_unless($settings, 503);
        $fields = $settings->supportsCopy() ? WebsiteCopy::home($profile->brand()['name'], $settings)['banner'] : [];
        $remove = $request->boolean('remove_banner_image');
        $data = $request->validate([
            'banner_title' => ['nullable', 'string', 'max:120'],
            'banner_description' => ['nullable', 'string', 'max:500'],
            'banner_image' => [Rule::prohibitedIf($remove), ...SiteMedia::imageRules()],
            'banner_image_alt' => ['nullable', 'string', 'max:255'],
            'remove_banner_image' => ['sometimes', 'boolean'],
        ] + WebsiteCopy::rules($fields), [
            'banner_title.max' => 'Tiêu đề banner dài tối đa 120 ký tự.',
            'banner_description.max' => 'Mô tả banner dài tối đa 500 ký tự.',
            'banner_image.prohibited' => 'Chọn thay ảnh hoặc gỡ ảnh trong mỗi lần lưu.',
            'banner_image_alt.max' => 'Mô tả ảnh dài tối đa 255 ký tự.',
        ] + $this->imageMessages('banner_image'), array_map(fn ($field) => $field['label'], $fields));

        return $this->save($request, 'banner', $request->file('banner_image'),
            function (HomePageSetting $settings, ?int $imageId) use ($data, $remove, $fields): ?int {
                $oldImage = $settings->banner_image_id;
                $title = $data['banner_title'] ?? null;
                $description = $data['banner_description'] ?? null;
                $settings->banner_title = $title === HomePageSetting::BANNER_TITLE ? null : $title;
                $settings->banner_description = $description === HomePageSetting::BANNER_DEFAULT_DESCRIPTION ? null : $description;
                $this->updateCopy($settings, $fields, $data);
                $settings->banner_image_id = $remove ? null : ($imageId ?? $oldImage);
                $settings->banner_image_alt = $settings->banner_image_id
                    ? ($data['banner_image_alt'] ?? null) : null;

                return $oldImage !== $settings->banner_image_id ? $oldImage : null;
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

        return $this->save($request, 've-chung-toi', $upload,
            function (HomePageSetting $settings, ?int $imageId) use ($data, $fields): ?int {
                $this->updateCopy($settings, $fields, $data);
                $settings->about_mode = $data['about_mode'];
                if ($settings->about_mode === 'youtube') {
                    $settings->about_video_id = YouTubeVideo::id($data['about_video_url']);
                }
                if ($settings->about_mode !== 'image') {
                    return null;
                }

                $oldImage = $settings->about_image_id;
                if ($imageId === null && $oldImage === null) {
                    throw ValidationException::withMessages(['about_image' => 'Chọn ảnh để hiển thị trong khối Về chúng tôi.']);
                }
                $settings->about_image_id = $imageId ?? $oldImage;
                $settings->about_image_alt = $data['about_image_alt'] ?? null;

                return $imageId !== null ? $oldImage : null;
            });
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
        $image = $block === 'banner' ? $settings?->bannerImage : $settings?->aboutImage;
        abort_unless($image?->id === $file, 404);

        return SiteMedia::image($image);
    }

    private function save(Request $request, string $block, ?UploadedFile $upload, Closure $update): RedirectResponse
    {
        $attributes = null;
        $url = route('staff.website.home').'#sua-'.$block;

        try {
            $attributes = $upload ? SiteMedia::store($upload) : null;
            $detached = DB::transaction(function () use ($attributes, $update): ?int {
                $settings = HomePageSetting::lockForUpdate()->findOrFail(1);
                $imageId = $attributes ? MediaFile::create($attributes)->id : null;
                $detached = $update($settings, $imageId);
                $settings->save();

                return $detached;
            }, 3);
        } catch (Throwable $exception) {
            if ($attributes) {
                Storage::disk('local')->delete($attributes['storage_path']);
            }
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            report($exception);

            return redirect($url, 303)->withInput($request->except('_token'))
                ->withErrors(['homepage' => 'Chưa lưu được thay đổi. Nội dung và ảnh đã lưu vẫn được giữ.']);
        }

        if ($detached !== null) {
            SiteMedia::deleteIfUnused($detached);
        }

        return redirect($url, 303)->with('homepage_saved', $block);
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
