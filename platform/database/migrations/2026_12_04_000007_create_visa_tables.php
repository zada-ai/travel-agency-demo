<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visa module — built from scratch using Haramain's document + approval pattern.
 * Multiple applicants = multiple visa_applications rows under one bookings header.
 * Full status workflow per requirements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visa_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->index();
            $table->string('entry_type')->default('single'); // single|multiple
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->unsignedSmallInteger('processing_days')->nullable();
            $table->decimal('fee', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->json('required_documents')->nullable(); // [{key,label,required}]
            $table->longText('description')->nullable();
            $table->string('status')->default('published')->index();
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['agency_id', 'slug']);
        });

        Schema::create('visa_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('visa_type_id')->constrained('visa_types')->cascadeOnDelete();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            // Applicant
            $table->string('applicant_name');
            $table->string('passport_no')->nullable();
            $table->date('passport_expiry')->nullable();
            $table->string('nationality', 2)->nullable();
            $table->string('gender', 8)->nullable();
            $table->date('dob')->nullable();
            $table->date('travel_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            // Workflow (per requirements)
            $table->string('status')->default('pending')->index();
            // pending|under_review|needs_correction|processing|approved|rejected|completed
            $table->text('admin_notes')->nullable();
            $table->text('correction_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visa_applications');
        Schema::dropIfExists('visa_types');
    }
};
