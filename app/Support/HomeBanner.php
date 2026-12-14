<?php

namespace App\Support;

use App\Models\HomeBannerSlide;
use App\Models\HomePageSetting;
use App\Models\MediaFile;
use Illuminate\Support\Facades\Schema;

final class HomeBanner
{
    public const SLOTS = [
        'aac' => 'Bê tông khí chưng áp',
        'interior' => 'Nội thất',
        'art' => 'Mỹ thuật',
    ];

    public const DEVICES = ['desktop' => 'Desktop', 'mobile' => 'Mobile'];

    public static function managed(): bool
    {
        return Schema::hasTable('home_banner_slides');
    }

    public static function slides(?HomePageSetting $settings): array
    {
        $managed = self::managed();
        $records = $managed
            ? HomeBannerSlide::with(['desktopImage', 'mobileImage'])->orderBy('position')->get()->keyBy('slot')
            : collect();
        $legacyImage = $managed ? null : $settings?->bannerImage;
        $order = $records->keys()->merge(array_keys(self::SLOTS))->unique();

        return $order->mapWithKeys(function (string $slot) use ($records, $legacyImage, $settings): array {
            $record = $records->get($slot);
            $legacy = $slot === 'aac' ? $legacyImage : null;
            $alt = $record?->image_alt ?? ($legacy ? $settings->banner_image_alt : null);

            return [$slot => [
                'label' => self::SLOTS[$slot],
                'alt' => $alt ?? self::defaultAlt($slot),
                'customAlt' => $alt,
                'desktop' => self::variant($slot, 'desktop', $record?->desktopImage ?? $legacy),
                'mobile' => self::variant($slot, 'mobile', $record?->mobileImage ?? $legacy),
            ]];
        })->all();
    }

    public static function defaultAlt(string $slot): string
    {
        return config('bani.home_banners.'.$slot) ?? 'Bani Group · '.self::SLOTS[$slot];
    }

    public static function image(int $file): ?MediaFile
    {
        if (! self::managed()) {
            $image = HomePageSetting::current()?->bannerImage;

            return $image?->id === $file ? $image : null;
        }

        return HomeBannerSlide::where('desktop_image_id', $file)->orWhere('mobile_image_id', $file)->exists()
            ? MediaFile::find($file)
            : null;
    }

    private static function variant(string $slot, string $device, ?MediaFile $file): array
    {
        if ($file) {
            $url = route('home.image', ['block' => 'banner', 'file' => $file->id]);

            return ['url' => $url, 'srcset' => $url, 'responsive' => false, 'file' => $file];
        }

        $base = 'brand/banners/'.$slot;
        $sizes = $device === 'desktop'
            ? [$base.'-wide-1280.webp' => 1280, $base.'-wide-2400.webp' => 2400]
            : [$base.'-840.webp' => 840, $base.'.webp' => 1672];
        $available = array_filter($sizes, fn (string $path): bool => is_file(public_path($path)), ARRAY_FILTER_USE_KEY);
        $default = array_key_first($available);
        $url = asset($default ?? (is_file(public_path($base.'.webp')) ? $base.'.webp' : SiteProfile::BUNDLED_LOGO));
        $sources = [];
        foreach ($available as $path => $width) {
            $sources[] = asset($path).' '.$width.'w';
        }

        return [
            'url' => $url,
            'srcset' => $sources === [] ? $url : implode(', ', $sources),
            'responsive' => $sources !== [],
            'file' => null,
        ];
    }
}
