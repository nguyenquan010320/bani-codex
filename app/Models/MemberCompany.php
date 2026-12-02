<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberCompany extends Model
{
    protected $fillable = ['name', 'website_url', 'is_visible'];

    protected $casts = ['is_visible' => 'boolean', 'logo_file_id' => 'integer'];

    public function logoFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'logo_file_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function displayPosition(): int
    {
        // Unmoved and newly created companies use their original ID as their position.
        return (int) ($this->sort_order ?? $this->id);
    }
}
