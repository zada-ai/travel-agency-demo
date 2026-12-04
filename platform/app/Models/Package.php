<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    public const TYPES = ['hajj', 'umrah', 'ziyarah'];

    protected $guarded = [];

    protected $casts = [
        'inclusions' => 'array',
        'images' => 'array',
        'required_documents' => 'array',
        'seo' => 'array',
        'is_featured' => 'boolean',
        'base_price' => 'decimal:2',
    ];

    public function departures(): HasMany
    {
        return $this->hasMany(PackageDeparture::class)->orderBy('departs_on');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(PackageRoom::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PackageRegistration::class);
    }
}
