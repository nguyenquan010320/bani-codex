<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeTestimonial extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'role', 'quote'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }
}
