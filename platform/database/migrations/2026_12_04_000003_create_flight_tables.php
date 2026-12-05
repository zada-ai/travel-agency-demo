<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flight detail tables, ported from flygasal-api and re-homed under the unified
 * bookings header. flygasal's monolithic `bookings` splits here: order/fare specifics
 * live in flight_bookings; passengers/segments/tickets keep their original shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('provider')->default('pkfare')->index(); // pkfare|amadeus
            $table->string('order_num')->unique();                  // provider order number
            $table->string('pnr')->nullable();
            $table->text('solution_id')->nullable();
            $table->string('fare_type')->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('adt_fare', 10, 2)->default(0);
            $table->decimal('adt_tax', 10, 2)->default(0);
            $table->decimal('chd_fare', 10, 2)->default(0);
            $table->decimal('chd_tax', 10, 2)->default(0);
            $table->unsignedTinyInteger('adults')->default(0);
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedTinyInteger('infants')->default(0);
            $table->string('plating_carrier')->nullable();
            $table->json('baggage_info')->nullable();
            $table->json('raw')->nullable();                        // raw provider payload
            $table->timestamps();
        });

        Schema::create('flight_booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();
            $table->unsignedInteger('passenger_index')->index();    // aligns with webhook passengerIndex
            $table->string('psg_type', 8)->index();                 // ADT|CHD|INF
            $table->string('sex', 4)->nullable();
            $table->date('birthday')->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('nationality', 4)->nullable();
            $table->string('card_type', 8)->nullable();             // PP|N|O
            $table->string('card_num', 64)->nullable();
            $table->date('card_expired_date')->nullable();
            $table->string('ticket_num', 64)->nullable();
            $table->unsignedInteger('associated_passenger_index')->nullable(); // INF -> ADT
            $table->timestamps();
            // Explicit short name: the auto-generated one exceeds MySQL's 64-char limit.
            $table->unique(['flight_booking_id', 'passenger_index'], 'fbp_booking_pax_unique');
        });

        Schema::create('flight_booking_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_booking_id')->constrained('flight_bookings')->cascadeOnDelete();
            $table->unsignedInteger('segment_no')->index();
            $table->string('segment_id')->nullable();
            $table->string('airline', 8)->nullable();
            $table->string('equipment', 8)->nullable();
            $table->string('departure_terminal', 8)->nullable();
            $table->string('arrival_terminal', 8)->nullable();
            $table->timestamp('departure_date')->nullable();
            $table->timestamp('arrival_date')->nullable();
            $table->string('departure', 8);
            $table->string('arrival', 8);
            $table->string('flight_num', 16)->nullable();
            $table->string('air_pnr', 64)->nullable();
            $table->string('pnr', 64)->nullable();
            $table->string('cabin_class', 24)->nullable();
            $table->string('booking_code', 8)->nullable();
            $table->timestamps();
            $table->unique(['flight_booking_id', 'segment_no']);
        });

        Schema::create('flight_booking_segment_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('segment_id')->constrained('flight_booking_segments')->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('flight_booking_passengers')->cascadeOnDelete();
            $table->string('ticket_num', 64)->nullable();
            $table->string('status')->default('pending'); // pending|issued|void|refunded
            $table->timestamps();
            $table->unique(['segment_id', 'passenger_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_booking_segment_tickets');
        Schema::dropIfExists('flight_booking_segments');
        Schema::dropIfExists('flight_booking_passengers');
        Schema::dropIfExists('flight_bookings');
    }
};
