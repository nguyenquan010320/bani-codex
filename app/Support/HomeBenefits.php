<?php

namespace App\Support;

use App\Models\HomeBenefit;
use App\Models\MediaFile;
use Illuminate\Support\Facades\Schema;

final class HomeBenefits
{
    public const DEFAULTS = [
        'selection' => [
            'title' => 'Tư vấn chọn vật liệu',
            'description' => 'Trao đổi về nhu cầu sử dụng để chọn gạch AAC hoặc tấm panel ALC phù hợp với công trình.',
        ],
        'specifications' => [
            'title' => 'Hỗ trợ rà soát quy cách',
            'description' => 'Đối chiếu kích thước và số lượng đang dự kiến trước khi gửi yêu cầu báo giá.',
        ],
        'supply' => [
            'title' => 'Trao đổi kế hoạch cung ứng',
            'description' => 'Chia sẻ thời điểm cần vật liệu và thông tin giao nhận để cùng chuẩn bị phương án cung ứng.',
        ],
    ];

    public static function managed(): bool
    {
        return Schema::hasTable('home_benefits');
    }

    public static function cards(array $brand): array
    {
        $saved = self::managed() ? HomeBenefit::orderBy('position')->get()->keyBy('slot') : collect();
        $examples = PublicReview::enabled() ? config('bani-home-preview.benefit_images', []) : [];

        return $saved->keys()->merge(array_keys(self::DEFAULTS))->unique()
            ->mapWithKeys(function (string $slot) use ($saved, $examples, $brand): array {
                $card = $saved->get($slot);
                $example = $examples[$slot] ?? null;
                $illustrative = ! $card?->image_id && $example && is_file(public_path($example));
                $url = match (true) {
                    (bool) $card?->image_id => route('home.image', ['block' => 'benefit', 'file' => $card->image_id]),
                    $illustrative => asset($example),
                    default => $brand['logoUrl'] ?? asset(SiteProfile::BUNDLED_LOGO),
                };

                return [$slot => [
                    'title' => $card?->title ?? self::DEFAULTS[$slot]['title'],
                    'description' => $card?->description ?? self::DEFAULTS[$slot]['description'],
                    'alt' => $card?->image_alt ?? '',
                    'image' => $url,
                    'illustrative' => $illustrative,
                    'logo' => ! $card?->image_id && ! $illustrative,
                    'uploaded' => (bool) $card?->image_id,
                ]];
            })->all();
    }

    public static function image(int $file): ?MediaFile
    {
        return self::managed() && HomeBenefit::where('image_id', $file)->exists() ? MediaFile::find($file) : null;
    }
}
