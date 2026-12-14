<?php

namespace App\Models;

use App\Models\Concerns\HasArticleImages;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    use HasArticleImages;
    use PublishesContent;

    public const NEWS = 'news';

    public const RECRUITMENT = 'recruitment';

    protected $attributes = ['kind' => self::NEWS];

    protected $fillable = ['title', 'slug', 'summary', 'body', 'cover_file_id', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function scopeOfKind(Builder $query, string $kind): Builder
    {
        return $query->where('kind', $kind);
    }

    public function coverFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_file_id');
    }
}
