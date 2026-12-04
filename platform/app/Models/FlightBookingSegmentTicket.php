<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightBookingSegmentTicket extends Model
{
    protected $guarded = [];

    public function segment(): BelongsTo
    {
        return $this->belongsTo(FlightBookingSegment::class, 'segment_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(FlightBookingPassenger::class, 'passenger_id');
    }
}
