<?php

namespace App\Models;

use App\Models\Concerns\HasArticleImages;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BusinessArea extends Model
{
    use HasArticleImages;
    use PublishesContent;

    protected $fillable = ['name', 'slug', 'summary', 'body', 'sort_order', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function coverFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_file_id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_business_areas');
    }

    public function scopeWithCoverProject(Builder $query, bool $withImages = true): Builder
    {
        return $query->with(['coverFile', 'projects' => fn ($projects) => $projects->published()->whereHas('images')
            ->when($withImages, fn ($query) => $query->with('images'))
            ->latest('published_at')->latest('projects.id')->limit(1)]);
    }
}
