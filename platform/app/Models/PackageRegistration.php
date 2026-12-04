<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PackageRegistration extends Model
{
    protected $guarded = [];

    public const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'completed'];

    protected $casts = [
        'passport_expiry' => 'date',
        'dob' => 'date',
        'reviewed_at' => 'datetime',
        'is_lead' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(PackageDeparture::class, 'package_departure_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PackageGroup::class, 'group_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
