<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\SiteSetting;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class StaffSettingsController extends Controller
{
    public function edit(SiteProfile $profile): View
    {
        return Screen::render('staff.settings', ['contact' => $profile->contact()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:150'],
            'public_phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9][0-9 ()\-.]{5,30}[0-9]$/D'],
            'public_email' => ['nullable', 'email:rfc', 'max:254'],
            'address' => ['nullable', 'string', 'max:2000'],
            'remove_logo' => ['sometimes', 'boolean'],
            'logo' => SiteMedia::imageRules(),
        ]);

        $attributes = null;
        try {
            DB::transaction(function () use ($data, $request, &$attributes): void {
                $settings = SiteSetting::query()->lockForUpdate()->find(1) ?? new SiteSetting(['id' => 1]);
                $upload = $request->file('logo');
                if ($upload) {
                    $attributes = SiteMedia::store($upload);
                    $settings->logo_file_id = MediaFile::create($attributes)->id;
                } elseif ($request->boolean('remove_logo')) {
                    $settings->logo_file_id = null;
                } elseif (! $settings->exists && is_file(public_path('brand/bani-group.jpg'))) {
                    $attributes = SiteMedia::store(new UploadedFile(public_path('brand/bani-group.jpg'), 'bani-group.jpg', test: true));
                    $settings->logo_file_id = MediaFile::create($attributes)->id;
                }

                $settings->fill(Arr::only($data, ['brand_name', 'public_phone', 'public_email', 'address']))->save();
            });
        } catch (Throwable $exception) {
            if ($attributes) {
                Storage::disk('local')->delete($attributes['storage_path']);
            }

            throw $exception;
        }

        return redirect()->route('staff.settings.edit', status: 303)->with('status', 'Đã lưu thông tin công khai.');
    }
}
