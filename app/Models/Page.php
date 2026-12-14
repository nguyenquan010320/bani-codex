<?php

namespace App\Models;

use App\Models\Concerns\HasArticleImages;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasArticleImages;
    use PublishesContent;

    public const ABOUT_SLUG = 'gioi-thieu';

    protected $fillable = ['title', 'slug', 'body', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];
}
