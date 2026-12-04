<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected $guarded = [];

    protected $casts = [
        'images' => 'array',
        'amenities' => 'array',
        'synced_at' => 'datetime',
    ];
}
