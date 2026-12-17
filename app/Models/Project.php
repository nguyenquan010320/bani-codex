<?php

namespace App\Models;

use App\Models\Concerns\HasArticleImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Project extends Model
{
    use HasArticleImages;
    protected $fillable = ['title', 'slug', 'summary', 'bani_scope', 'body', 'location', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime', 'cover_file_id' => 'integer'];

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(BusinessArea::class, 'project_business_areas');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'project_products');
    }

    public function images(): BelongsToMany
    {
        return $this->belongsToMany(MediaFile::class, 'project_images')
            ->withPivot(['sort_order', 'caption'])->orderByPivot('sort_order')->orderBy('media_files.id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereHas('areas', fn (Builder $areas) => $areas->published());
    }
}
