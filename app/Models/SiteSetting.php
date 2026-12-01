<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    public $incrementing = false;

    protected $fillable = ['id', 'brand_name', 'logo_file_id', 'public_phone', 'public_email', 'address'];

    protected $casts = ['contact_overrides' => 'array'];

    public function logoFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'logo_file_id');
    }
}
