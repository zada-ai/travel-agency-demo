<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tour extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'images' => 'array',
        'inclusions' => 'array',
        'exclusions' => 'array',
        'seo' => 'array',
        'is_featured' => 'boolean',
        'base_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
    ];

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'tour_destination');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(TourItinerary::class)->orderBy('day_no');
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TourDeparture::class)->orderBy('departs_on');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(TourAddon::class);
    }
}
