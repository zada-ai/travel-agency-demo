<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tours module — built from scratch (source repo #3 absent).
 * Destinations, tours, itineraries, departures (seats), add-ons, and bookings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('name');
            $table->string('slug')->index();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->json('seo')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['agency_id', 'slug']);
        });

        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('title');
            $table->string('slug')->index();
            $table->string('category')->nullable()->index();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->decimal('base_price', 12, 2)->default(0);
            $table->decimal('discount_price', 12, 2)->nullable();
            $table->string('currency', 3)->default('PKR');
            $table->unsignedSmallInteger('duration_days')->default(1);
            $table->json('images')->nullable();
            $table->json('inclusions')->nullable();
            $table->json('exclusions')->nullable();
            $table->decimal('rating', 3, 1)->default(5.0);
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status')->default('draft')->index(); // draft|published|archived
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['agency_id', 'slug']);
        });

        Schema::create('tour_destination', function (Blueprint $table) {
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->primary(['tour_id', 'destination_id']);
        });

        Schema::create('tour_itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->unsignedSmallInteger('day_no');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('meals')->nullable();
            $table->string('accommodation')->nullable();
            $table->timestamps();
            $table->unique(['tour_id', 'day_no']);
        });

        Schema::create('tour_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->date('departs_on')->index();
            $table->date('returns_on')->nullable();
            $table->decimal('price_override', 12, 2)->nullable();
            $table->unsignedInteger('seats_total')->default(0);
            $table->unsignedInteger('seats_booked')->default(0);
            $table->string('status')->default('open')->index(); // open|closed|full|cancelled
            $table->timestamps();
        });

        Schema::create('tour_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->string('type')->default('per_person'); // per_person|per_booking
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tour_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->foreignId('tour_departure_id')->nullable()->constrained('tour_departures')->nullOnDelete();
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            $table->unsignedSmallInteger('infants')->default(0);
            $table->json('travelers')->nullable();
            $table->json('addons')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_bookings');
        Schema::dropIfExists('tour_addons');
        Schema::dropIfExists('tour_departures');
        Schema::dropIfExists('tour_itineraries');
        Schema::dropIfExists('tour_destination');
        Schema::dropIfExists('tours');
        Schema::dropIfExists('destinations');
    }
};
