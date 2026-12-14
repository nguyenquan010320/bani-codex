<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicMenuSetting extends Model
{
    public $timestamps = false;

    protected $casts = ['groups' => 'array'];
}
