<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VisaType extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'required_documents' => 'array',
        'seo' => 'array',
        'fee' => 'decimal:2',
        'service_fee' => 'decimal:2',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(VisaApplication::class);
    }
}
