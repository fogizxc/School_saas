<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create offline_fee_commissions table
        if (!Schema::hasTable('offline_fee_commissions')) {
            Schema::create('offline_fee_commissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('receipt_id')->nullable();
                $table->unsignedBigInteger('payment_record_id')->nullable();
                $table->string('receipt_no', 100)->nullable();
                $table->decimal('offline_amount', 12, 2);
                $table->decimal('commission_rate', 5, 2)->default(1.00); // 1%
                $table->decimal('commission_amount', 12, 2); // 1% of offline_amount
                $table->string('billing_month', 10)->index(); // '2026-11'
                $table->unsignedBigInteger('subscription_invoice_id')->nullable();
                $table->string('status', 30)->default('accrued'); // accrued, invoiced, paid
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('receipt_id')->references('id')->on('receipts')->onDelete('set null');
                $table->foreign('payment_record_id')->references('id')->on('payment_records')->onDelete('set null');
                $table->index(['school_id', 'billing_month']);
                $table->index(['school_id', 'status']);
            });
        }

        // 2. Extend subscription_invoices table for offline processing fees
        Schema::table('subscription_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_invoices', 'invoice_type')) {
                $table->string('invoice_type', 30)->default('subscription')->after('invoice_number'); // subscription, offline_commission, hybrid
            }
            if (!Schema::hasColumn('subscription_invoices', 'offline_fee_collected')) {
                $table->decimal('offline_fee_collected', 12, 2)->default(0.00)->after('amount');
            }
            if (!Schema::hasColumn('subscription_invoices', 'offline_commission_amount')) {
                $table->decimal('offline_commission_amount', 12, 2)->default(0.00)->after('offline_fee_collected');
            }
        });

        // 3. Add foreign key link from offline_fee_commissions to subscription_invoices
        Schema::table('offline_fee_commissions', function (Blueprint $table) {
            $table->foreign('subscription_invoice_id')->references('id')->on('subscription_invoices')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('offline_fee_commissions', function (Blueprint $table) {
            $table->dropForeign(['subscription_invoice_id']);
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropColumn(['invoice_type', 'offline_fee_collected', 'offline_commission_amount']);
        });

        Schema::dropIfExists('offline_fee_commissions');
    }
};
