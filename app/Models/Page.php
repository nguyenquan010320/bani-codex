<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use PublishesContent;

    protected $fillable = ['title', 'slug', 'body', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];
}
