<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BusinessArea extends Model
{
    use PublishesContent;

    protected $fillable = ['name', 'slug', 'summary', 'body', 'sort_order', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_business_areas');
    }
}
