<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeBannerSlide extends Model
{
    protected $primaryKey = 'slot';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = ['position' => 'integer', 'desktop_image_id' => 'integer', 'mobile_image_id' => 'integer'];

    public function desktopImage(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }

    public function mobileImage(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }
}
