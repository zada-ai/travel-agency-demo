<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageRoom extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2'];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
