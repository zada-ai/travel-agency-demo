<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unified booking core. Every money-bearing product (flight/hotel/car/tour/visa/package)
 * creates ONE bookings header row + one product-detail row. Payments, refunds, invoices
 * and the ledger all attach to this header so they behave identically for every product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('reference')->unique();                 // human ref e.g. BK-2026-ABC123
            $table->string('booking_type')->index();               // flight|hotel|car|tour|visa|package
            $table->string('status')->default('pending')->index(); // pending|confirmed|cancelled|completed|failed
            $table->string('payment_status')->default('unpaid')->index(); // unpaid|partial|paid|refunded

            $table->string('currency', 3)->default('PKR');
            $table->decimal('base_amount', 12, 2)->default(0);     // provider/net cost
            $table->decimal('markup_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);    // what the customer pays

            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();

            $table->json('meta')->nullable();                      // product-agnostic extras
            $table->timestamp('booked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('PKR');
            $table->string('type')->index();     // payment|refund|wallet_topup|wallet_debit|commission
            $table->string('status')->default('pending')->index(); // pending|completed|failed
            $table->string('payment_gateway_reference')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('transaction_date')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('bookings');
    }
};
