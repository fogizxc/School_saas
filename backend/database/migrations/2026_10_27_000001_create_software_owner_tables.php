<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoftwareOwnerTables extends Migration
{
    public function up()
    {
        // Subscription invoices / billing history
        if (!Schema::hasTable('subscription_invoices')) {
            Schema::create('subscription_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('invoice_number')->unique();
                $table->string('plan'); // starter, growth, premium, mega, ultimate, enterprise
                $table->decimal('amount', 12, 2);
                $table->string('currency', 10)->default('INR');
                $table->string('status')->default('pending'); // pending, paid, overdue, cancelled
                $table->string('payment_method')->nullable(); // upi, bank_transfer, card, cash
                $table->string('transaction_ref')->nullable();
                $table->date('billing_period_start');
                $table->date('billing_period_end');
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('renewed_by')->nullable(); // user_id of school_owner who renewed
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            });
        }

        // Credential audit log (for account manager operations)
        if (!Schema::hasTable('credential_audit_logs')) {
            Schema::create('credential_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('performed_by'); // account_manager user_id
                $table->unsignedBigInteger('target_user_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('action'); // created, password_reset, deactivated, reactivated, updated
                $table->string('target_user_type')->nullable();
                $table->string('target_user_name')->nullable();
                $table->string('target_user_email')->nullable();
                $table->text('details')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamps();

                $table->index(['performed_by', 'created_at']);
                $table->index(['school_id', 'created_at']);
            });
        }

        // Platform activity log (for software owner visibility)
        if (!Schema::hasTable('platform_activity_logs')) {
            Schema::create('platform_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('event_type'); // login, subscription_renewed, user_created, etc.
                $table->string('description')->nullable();
                $table->json('metadata')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamps();

                $table->index(['event_type', 'created_at']);
                $table->index(['school_id', 'created_at']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('platform_activity_logs');
        Schema::dropIfExists('credential_audit_logs');
        Schema::dropIfExists('subscription_invoices');
    }
}
