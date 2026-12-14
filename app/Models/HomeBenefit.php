<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeBenefit extends Model
{
    protected $primaryKey = 'slot';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['slot', 'position', 'title', 'description', 'image_id', 'image_alt'];

    public function image(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }
}
