<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightBookingPassenger extends Model
{
    protected $guarded = [];

    protected $casts = [
        'birthday' => 'date',
        'card_expired_date' => 'date',
    ];

    public function flightBooking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class);
    }
}
