<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelBooking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'hotel_snapshot' => 'array',
        'guests' => 'array',
        'rate' => 'array',
        'check_in' => 'date',
        'check_out' => 'date',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
