<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkupRule extends Model
{
    protected $guarded = [];

    protected $casts = [
        'match' => 'array',
        'active' => 'boolean',
        'value' => 'decimal:2',
    ];
}
