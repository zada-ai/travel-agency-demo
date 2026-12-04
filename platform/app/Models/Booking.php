<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Unified booking header. One row per order for every product type.
 * The matching product-detail row is reached via the typed one-to-one relations.
 */
class Booking extends Model
{
    use SoftDeletes;

    public const TYPES = ['flight', 'hotel', 'car', 'tour', 'visa', 'package'];

    protected $fillable = [
        'agency_id', 'user_id', 'reference', 'booking_type',
        'status', 'payment_status', 'currency',
        'base_amount', 'markup_amount', 'tax_amount', 'discount_amount', 'total_amount',
        'contact_name', 'contact_email', 'contact_phone', 'meta', 'booked_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'booked_at' => 'datetime',
        'base_amount' => 'decimal:2',
        'markup_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->reference ??= static::generateReference();
            $booking->agency_id ??= 1;
        });
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'BK-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    // Header relations
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    // Product detail relations (only the one matching booking_type is populated)
    public function flightBooking(): HasOne
    {
        return $this->hasOne(FlightBooking::class);
    }

    public function hotelBooking(): HasOne
    {
        return $this->hasOne(HotelBooking::class);
    }

    public function carBooking(): HasOne
    {
        return $this->hasOne(CarBooking::class);
    }

    public function tourBooking(): HasOne
    {
        return $this->hasOne(TourBooking::class);
    }

    public function visaApplications(): HasMany
    {
        return $this->hasMany(VisaApplication::class);
    }

    public function packageRegistrations(): HasMany
    {
        return $this->hasMany(PackageRegistration::class);
    }

    /** Resolve the detail model/collection for this booking's type. */
    public function detail()
    {
        return match ($this->booking_type) {
            'flight' => $this->flightBooking,
            'hotel' => $this->hotelBooking,
            'car' => $this->carBooking,
            'tour' => $this->tourBooking,
            'visa' => $this->visaApplications,
            'package' => $this->packageRegistrations,
            default => null,
        };
    }
}
