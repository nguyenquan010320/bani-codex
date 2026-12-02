<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    use PublishesContent;

    protected $fillable = ['title', 'slug', 'summary', 'body', 'cover_file_id', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function coverFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_file_id');
    }
}
