<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageDeparture extends Model
{
    protected $guarded = [];

    protected $casts = [
        'departs_on' => 'date',
        'returns_on' => 'date',
        'price_override' => 'decimal:2',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function seatsAvailable(): int
    {
        return max(0, (int) $this->seats_total - (int) $this->seats_booked);
    }
}
