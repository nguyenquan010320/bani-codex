<?php

namespace App\Models\Concerns;

use App\Models\MediaFile;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasArticleImages
{
    public function articleImages(): MorphToMany
    {
        return $this->morphToMany(MediaFile::class, 'article', 'article_images');
    }
}
