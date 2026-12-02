<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\SiteSetting;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use App\Support\StaffNavigation;
use App\Support\WebsiteCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class StaffSettingsController extends Controller
{
    public function edit(Request $request, SiteProfile $profile): View
    {
        return Screen::render('staff.settings', [
            'values' => $profile->editableContact(),
            'clearedFields' => $profile->clearedContactFields(),
            'footerCopy' => $profile->footerCopy(),
            'canSave' => Schema::hasColumn('site_settings', 'contact_overrides'),
            'settingsGroup' => StaffNavigation::settingsGroup($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('site_settings', 'contact_overrides'), 503);

        if ($request->boolean('remove_maps')) {
            $request->merge(['maps_url' => null, 'maps_embed_url' => null]);
        }

        $rules = [
            'brand_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'facebook_name' => ['nullable', 'string', 'max:150'],
            'maps_confirmed' => ['sometimes', 'boolean'],
            'remove_maps' => ['sometimes', 'boolean'],
            'remove_logo' => ['sometimes', 'boolean'],
            'logo' => SiteMedia::imageRules(),
        ];
        foreach (['public_phone', 'second_phone'] as $field) {
            $rules[$field] = ['nullable', function ($attribute, $value, $fail): void {
                if (SiteProfile::normalizePhone($value) === null) {
                    $fail('Nhập số điện thoại có từ 7 đến 15 chữ số, ví dụ 09 6263 3855.');
                }
            }];
        }
        foreach (['public_email', 'inquiry_mail_to'] as $field) {
            $rules[$field] = ['nullable', 'string', 'max:254', function ($attribute, $value, $fail): void {
                if (SiteProfile::emailAddress($value) === null) {
                    $fail('Nhập địa chỉ email hợp lệ.');
                }
            }];
        }
        foreach ([
            'maps_url' => 'Nhập liên kết mở địa điểm trên Google Maps qua HTTPS.',
            'maps_embed_url' => 'Chỉ nhập URL HTTPS từ chức năng Nhúng bản đồ của Google Maps.',
            'facebook_url' => 'Nhập URL fanpage trên Facebook qua HTTPS.',
            'zalo_url' => 'Nhập URL Zalo qua HTTPS.',
            'messenger_url' => 'Nhập URL Messenger qua HTTPS, ví dụ https://m.me/ten-trang.',
        ] as $field => $message) {
            $rules[$field] = ['nullable', 'string', 'max:4096', function ($attribute, $value, $fail) use ($field, $message): void {
                if (SiteProfile::contactUrl($field, $value) === null) {
                    $fail($message);
                }
            }];
        }
        $footer = WebsiteCopy::footer();
        $data = $request->validate($rules + WebsiteCopy::rules($footer), [], array_map(fn ($field) => $field['label'], $footer));

        $attributes = null;
        try {
            DB::transaction(function () use ($data, $footer, $request, &$attributes): void {
                $settings = SiteSetting::query()->lockForUpdate()->find(1) ?? new SiteSetting(['id' => 1]);
                $before = SiteProfile::contactValuesFor($settings);
                $overrides = Arr::only($data, array_keys($before));
                $this->checkMaps($before, array_replace($before, $overrides), $request->boolean('maps_confirmed'));

                $upload = $request->file('logo');
                if ($upload) {
                    $attributes = SiteMedia::store($upload);
                    $settings->logo_file_id = MediaFile::create($attributes)->id;
                } elseif ($request->boolean('remove_logo')) {
                    $settings->logo_file_id = null;
                } elseif (! $settings->exists && is_file(public_path(SiteProfile::BUNDLED_LOGO))) {
                    $attributes = SiteMedia::store(new UploadedFile(public_path(SiteProfile::BUNDLED_LOGO), basename(SiteProfile::BUNDLED_LOGO), test: true));
                    $settings->logo_file_id = MediaFile::create($attributes)->id;
                }

                $settings->brand_name = $data['brand_name'];
                $existing = array_replace($settings->contact_overrides ?? [], $overrides);
                $settings->contact_overrides = WebsiteCopy::merge($footer, $existing, $data);
                $settings->save();
            });
        } catch (Throwable $exception) {
            if ($attributes) {
                Storage::disk('local')->delete($attributes['storage_path']);
            }

            throw $exception;
        }

        return redirect(StaffNavigation::settingsUrl(StaffNavigation::settingsGroup($request)), 303)
            ->with('status', 'Đã lưu cấu hình website.');
    }

    private function checkMaps(array $before, array $after, bool $confirmed): void
    {
        if ($confirmed || $before['address'] === $after['address']
            || SiteProfile::contactUrl('maps_url', $after['maps_url']) === null) {
            return;
        }

        foreach (['maps_url', 'maps_embed_url'] as $field) {
            if ($before[$field] === $after[$field] && SiteProfile::contactUrl($field, $before[$field]) !== null) {
                throw ValidationException::withMessages([
                    'maps_confirmed' => 'Địa chỉ đã đổi. Hãy đối chiếu vị trí trên Maps và xác nhận, hoặc gỡ bản đồ cũ trước khi lưu.',
                ]);
            }
        }
    }
}
