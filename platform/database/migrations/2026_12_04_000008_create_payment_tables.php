<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payments, wallet, refunds, invoices, and pricing (markup/commission).
 * Gateways come from the pak-pay package (jazzcash/easypaisa/safepay/nayapay) plus
 * app-level `manual` (bank transfer + proof) and `wallet`. Refunds are capability-gated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->decimal('balance', 14, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->string('type')->index(); // topup|debit|refund|adjustment
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gateway')->index(); // jazzcash|easypaisa|safepay|nayapay|payfast|raast|manual|wallet
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('PKR');
            $table->string('status')->default('pending')->index(); // pending|completed|failed|refunded
            $table->string('gateway_txn_id')->nullable()->index();
            $table->string('gateway_reference')->nullable();
            $table->json('payload')->nullable();                  // gateway request/response snapshot
            $table->unsignedBigInteger('proof_document_id')->nullable(); // manual: FK resolved at app level
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('PKR');
            $table->text('reason')->nullable();
            $table->string('status')->default('requested')->index();
            // requested|approved|rejected|processing|completed|failed
            $table->string('method')->default('manual'); // gateway|manual|wallet
            $table->string('provider_refund_ref')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('number')->unique();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('PKR');
            $table->string('status')->default('issued')->index(); // draft|issued|paid|void
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('markup_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('product_type')->index(); // flight|hotel|car|tour|visa|package|*
            $table->string('provider')->nullable();  // null = any provider
            $table->json('match')->nullable();        // optional conditions (airline, country...)
            $table->string('type')->default('percentage'); // percentage|fixed
            $table->decimal('value', 12, 2)->default(0);
            $table->unsignedInteger('priority')->default(0)->index();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->decimal('base', 12, 2)->default(0);
            $table->decimal('rate', 8, 4)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->default('pending'); // pending|earned|paid
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('markup_rules');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
