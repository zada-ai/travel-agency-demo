<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourAddon extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
