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
        // 1. Platform Commission Policies (Centralized Commission Governance & History - GAP 3)
        if (!Schema::hasTable('platform_commission_policies')) {
            Schema::create('platform_commission_policies', function (Blueprint $table) {
                $table->id();
                $table->decimal('commission_rate', 5, 2)->default(1.00); // Strict 1.00%
                $table->boolean('has_cofounder_split')->default(false);
                $table->decimal('software_owner_split_pct', 5, 2)->default(100.00); // 100% or 50%
                $table->decimal('cofounder_split_pct', 5, 2)->default(0.00);        // 0% or 50%
                $table->string('cofounder_name')->nullable();
                $table->string('cofounder_email')->nullable();
                $table->string('cofounder_razorpay_account_id')->nullable();
                $table->unsignedBigInteger('configured_by')->nullable();
                $table->timestamp('effective_from')->useCurrent();
                $table->text('change_reason')->nullable();
                $table->timestamps();
            });
        }

        // 2. Beneficiary Transfers (State Machine for Multi-Account Settlement - GAP 5 & GAP 16)
        if (!Schema::hasTable('beneficiary_transfers')) {
            Schema::create('beneficiary_transfers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_invoice_id')->nullable();
                $table->unsignedBigInteger('receipt_id')->nullable();
                $table->string('gateway_order_id')->nullable()->index();
                $table->string('beneficiary_type'); // 'software_owner', 'cofounder', 'school'
                $table->decimal('amount', 12, 2);
                $table->string('currency', 10)->default('INR');
                $table->string('status')->default('pending'); // pending, initiated, processing, transferred, failed, reversed
                $table->string('gateway_transfer_id')->nullable()->index();
                $table->string('destination_account_id')->nullable();
                $table->text('failure_reason')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();

                $table->foreign('subscription_invoice_id')->references('id')->on('subscription_invoices')->onDelete('set null');
                $table->foreign('receipt_id')->references('id')->on('receipts')->onDelete('set null');
            });
        }

        // 3. Receipt Reversals & Audit Adjustments (Immutability & Reversals - GAP 7 & GAP 16)
        if (!Schema::hasTable('receipt_reversals')) {
            Schema::create('receipt_reversals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('receipt_id');
                $table->unsignedBigInteger('reversed_by'); // Bursar or Super Admin user_id
                $table->string('reversal_type')->default('full_refund'); // full_refund, partial_adjustment, chargeback, void_correction
                $table->decimal('original_amount', 12, 2);
                $table->decimal('refunded_amount', 12, 2);
                $table->decimal('commission_reversed_amount', 12, 2)->default(0.00);
                $table->string('gateway_refund_id')->nullable()->index();
                $table->string('status')->default('completed'); // pending, completed, failed
                $table->text('reason');
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('receipt_id')->references('id')->on('receipts')->onDelete('cascade');
                $table->foreign('reversed_by')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // 4. Subscription Invoices columns for gateway orders
        Schema::table('subscription_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_invoices', 'gateway_order_id')) {
                $table->string('gateway_order_id')->nullable()->index()->after('transaction_ref');
            }
            if (!Schema::hasColumn('subscription_invoices', 'gateway_payment_id')) {
                $table->string('gateway_payment_id')->nullable()->index()->after('gateway_order_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_reversals');
        Schema::dropIfExists('beneficiary_transfers');
        Schema::dropIfExists('platform_commission_policies');

        Schema::table('subscription_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('subscription_invoices', 'gateway_order_id')) {
                $table->dropColumn('gateway_order_id');
            }
            if (Schema::hasColumn('subscription_invoices', 'gateway_payment_id')) {
                $table->dropColumn('gateway_payment_id');
            }
        });
    }
};
