<?php

namespace App\Models;

use App\Models\Concerns\HasArticleImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasArticleImages;

    public const STATUSES = ['draft', 'published', 'hidden'];

    public const MAX_GALLERY_IMAGES = 8;

    protected $fillable = [
        'category_id', 'name', 'slug', 'summary', 'body', 'unit',
        'cover_file_id', 'catalogue_file_id', 'status', 'published_at',
    ];

    protected $casts = ['published_at' => 'datetime'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function publicVariants(): HasMany
    {
        return $this->variants()->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function galleryImages(): BelongsToMany
    {
        return $this->belongsToMany(MediaFile::class, 'product_images')->orderByPivot('id');
    }

    public function coverFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_file_id');
    }

    public function catalogueFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'catalogue_file_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }
}
