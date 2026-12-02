<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class HomePageSetting extends Model
{
    public const BANNER_TITLE = 'Bê tông khí chưng áp cho công trình';

    public const BANNER_DESCRIPTION = 'Cung ứng tấm panel ALC và gạch bê tông khí chưng áp AA cho nhà thầu, kiến trúc sư và chủ đầu tư';

    public const BANNER_DESKTOP_SUFFIX = ' trên toàn quốc';

    public const BANNER_DEFAULT_DESCRIPTION = self::BANNER_DESCRIPTION.self::BANNER_DESKTOP_SUFFIX.'.';

    public $incrementing = false;

    protected $casts = ['featured_items' => 'array', 'copy_overrides' => 'array'];

    public function supportsCopy(): bool
    {
        return array_key_exists('copy_overrides', $this->attributes);
    }

    public function supportsFeaturedItems(): bool
    {
        return array_key_exists('featured_items', $this->attributes);
    }

    public static function current(): ?self
    {
        // Keep the old homepage available until an installation runs the migration.
        return Schema::hasTable('home_page_settings') ? self::find(1) : null;
    }

    public function bannerImage(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'banner_image_id');
    }

    public function aboutImage(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'about_image_id');
    }
}
