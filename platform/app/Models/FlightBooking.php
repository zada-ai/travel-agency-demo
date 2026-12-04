<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlightBooking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'baggage_info' => 'array',
        'raw' => 'array',
        'adt_fare' => 'decimal:2',
        'adt_tax' => 'decimal:2',
        'chd_fare' => 'decimal:2',
        'chd_tax' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(FlightBookingPassenger::class);
    }

    public function segments(): HasMany
    {
        return $this->hasMany(FlightBookingSegment::class);
    }
}
