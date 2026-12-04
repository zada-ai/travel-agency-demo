<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VisaApplication extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'pending', 'under_review', 'needs_correction',
        'processing', 'approved', 'rejected', 'completed',
    ];

    protected $casts = [
        'passport_expiry' => 'date',
        'dob' => 'date',
        'travel_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function visaType(): BelongsTo
    {
        return $this->belongsTo(VisaType::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
