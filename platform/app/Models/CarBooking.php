<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarBooking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'car_snapshot' => 'array',
        'rate' => 'array',
        'pickup_at' => 'datetime',
        'dropoff_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
