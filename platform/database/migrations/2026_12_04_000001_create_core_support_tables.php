<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core support + reference data: settings (key/value), countries, airports, airlines.
 * Reference tables ported from flygasal-api / just-travel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('group')->default('general')->index(); // general|payment|seo|api|mail
            $table->string('key');
            $table->longText('value')->nullable();      // JSON-encoded payload
            $table->boolean('is_encrypted')->default(false); // true for API secrets stored in DB
            $table->timestamps();
            $table->unique(['agency_id', 'group', 'key']);
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('iso2', 2)->nullable()->index();
            $table->string('iso3', 3)->nullable()->index();
            $table->string('phone_code', 8)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('flag_emoji', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->string('iata', 4)->nullable()->index();
            $table->string('icao', 8)->nullable()->index();
            $table->string('name');
            $table->string('city')->nullable()->index();
            $table->string('country', 2)->nullable()->index();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->string('timezone')->nullable();
            $table->timestamps();
        });

        Schema::create('airlines', function (Blueprint $table) {
            $table->id();
            $table->string('iata', 4)->nullable()->index();
            $table->string('icao', 8)->nullable()->index();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airlines');
        Schema::dropIfExists('airports');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('settings');
    }
};
