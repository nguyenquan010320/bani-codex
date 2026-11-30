<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    protected $fillable = ['storage_path', 'original_name', 'mime_type', 'size_bytes', 'alt_text'];
}
