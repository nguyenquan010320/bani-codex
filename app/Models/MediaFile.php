<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    protected $fillable = ['storage_path', 'original_name', 'mime_type', 'size_bytes', 'alt_text', 'in_article_library'];

    protected $casts = ['in_article_library' => 'boolean'];

    public function scopeInArticleLibrary(Builder $query): Builder
    {
        return $query->where('in_article_library', true);
    }
}
