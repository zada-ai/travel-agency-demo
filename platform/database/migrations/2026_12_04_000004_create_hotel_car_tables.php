<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hotel & car search cache + booking tables.
 * Search is live (RapidAPI, ported from just-travel); `hotels`/`cars` are a cache.
 * Booking tables exist now though booking is provider-unsupported — enabling a
 * booking-capable provider later needs no schema change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('rapidapi')->index();
            $table->string('provider_hotel_id')->nullable()->index();
            $table->string('name');
            $table->string('city')->nullable()->index();
            $table->string('country', 2)->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->unsignedTinyInteger('stars')->nullable();
            $table->json('images')->nullable();
            $table->json('amenities')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('rapidapi')->index();
            $table->string('provider_car_id')->nullable()->index();
            $table->string('name');
            $table->string('category')->nullable()->index();
            $table->string('vendor')->nullable();
            $table->string('location')->nullable()->index();
            $table->json('specs')->nullable();
            $table->json('images')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('provider')->default('rapidapi')->index();
            $table->string('provider_hotel_id')->nullable();
            $table->json('hotel_snapshot')->nullable(); // name/address/stars captured at booking time
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('rooms')->default(1);
            $table->json('guests')->nullable();
            $table->json('rate')->nullable();            // room/rate detail captured at booking
            $table->string('provider_booking_ref')->nullable(); // null until a booking API is wired
            $table->string('voucher_path')->nullable();
            $table->string('status')->default('pending')->index(); // pending|confirmed|cancelled
            $table->timestamps();
        });

        Schema::create('car_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('provider')->default('rapidapi')->index();
            $table->string('provider_car_id')->nullable();
            $table->json('car_snapshot')->nullable();
            $table->string('pickup_location');
            $table->string('dropoff_location')->nullable();
            $table->timestamp('pickup_at');
            $table->timestamp('dropoff_at');
            $table->json('rate')->nullable();
            $table->string('provider_booking_ref')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_bookings');
        Schema::dropIfExists('hotel_bookings');
        Schema::dropIfExists('cars');
        Schema::dropIfExists('hotels');
    }
};
