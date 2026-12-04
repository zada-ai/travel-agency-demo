<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    protected $guarded = [];

    protected $casts = [
        'specs' => 'array',
        'images' => 'array',
        'synced_at' => 'datetime',
    ];
}
