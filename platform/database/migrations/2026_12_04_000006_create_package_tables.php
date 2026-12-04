<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hajj / Umrah / Ziyarah packages. Workflow ported from Haramain-Tour but
 * de-Indonesianized (no NIK/golongan_darah/Midtrans). type distinguishes the three.
 * Registrations carry the approval workflow; documents attach via the polymorphic
 * `documents` table; payment flows through the unified bookings header.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('type')->index();                 // hajj|umrah|ziyarah
            $table->string('category')->nullable();          // economy|standard|premium|vip
            $table->string('title');
            $table->string('slug')->index();
            $table->unsignedSmallInteger('duration_days')->default(1);
            $table->string('hotel_makkah')->nullable();
            $table->string('hotel_madinah')->nullable();
            $table->string('hotel_other')->nullable();
            $table->decimal('base_price', 12, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->decimal('rating', 3, 1)->default(5.0);
            $table->longText('description')->nullable();
            $table->json('inclusions')->nullable();
            $table->json('images')->nullable();
            $table->json('required_documents')->nullable();  // passport|photo|vaccine ...
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status')->default('draft')->index(); // draft|published|archived
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['agency_id', 'slug']);
        });

        Schema::create('package_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->date('departs_on')->index();
            $table->date('returns_on')->nullable();
            $table->decimal('price_override', 12, 2)->nullable();
            $table->unsignedInteger('seats_total')->default(0);
            $table->unsignedInteger('seats_booked')->default(0);
            $table->string('status')->default('open')->index();
            $table->timestamps();
        });

        Schema::create('package_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('room_type'); // quad|triple|double|single
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['package_id', 'room_type']);
        });

        Schema::create('package_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_departure_id')->constrained('package_departures')->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('leader_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('package_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('package_departure_id')->nullable()->constrained('package_departures')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('package_groups')->nullOnDelete();
            $table->boolean('is_lead')->default(false);
            // Pilgrim identity
            $table->string('full_name');
            $table->string('passport_no')->nullable();
            $table->date('passport_expiry')->nullable();
            $table->string('cnic')->nullable();
            $table->string('gender', 8)->nullable();         // male|female
            $table->date('dob')->nullable();
            $table->string('phone', 32)->nullable();
            $table->text('address')->nullable();
            $table->string('nationality', 2)->nullable();
            $table->string('mahram_name')->nullable();       // where required
            $table->string('mahram_relation')->nullable();
            $table->string('room_type')->nullable();
            $table->text('medical_notes')->nullable();
            // Workflow
            $table->string('status')->default('pending')->index(); // pending|under_review|approved|rejected|completed
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_registrations');
        Schema::dropIfExists('package_groups');
        Schema::dropIfExists('package_rooms');
        Schema::dropIfExists('package_departures');
        Schema::dropIfExists('packages');
    }
};
