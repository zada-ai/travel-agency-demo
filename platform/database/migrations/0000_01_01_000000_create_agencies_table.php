<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agencies — tenancy anchor. One row is seeded (the platform agency, id=1).
 * Every tenant-scoped table carries agency_id defaulting to it, so enabling
 * multi-agency later is additive (a global scope) with no data backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('active')->index(); // active|suspended
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->json('contact')->nullable();   // address, social, support
            $table->json('branding')->nullable();  // logo, colors, font
            $table->json('settings')->nullable();   // agency-level overrides
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};
