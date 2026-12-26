<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhanceFeeManagementTables extends Migration
{
    public function up()
    {
        // 1. Extend payments table
        Schema::table('payments', function (Blueprint $table) {
            $table->string('fee_head')->default('tuition')->after('title');
            $table->date('due_date')->nullable()->after('amount');
            $table->decimal('late_fee', 10, 2)->default(0)->after('due_date');
            $table->boolean('concession_allowed')->default(true)->after('late_fee');
        });

        // 2. Extend payment_records table
        Schema::table('payment_records', function (Blueprint $table) {
            $table->decimal('concession_amount', 10, 2)->default(0)->after('balance');
            $table->decimal('late_fee_amount', 10, 2)->default(0)->after('concession_amount');
            $table->string('status', 30)->default('pending')->after('paid'); // pending, partial, paid, reversed
            $table->date('due_date')->nullable()->after('status');
        });

        // 3. Extend receipts table
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('receipt_no', 100)->nullable()->after('id');
            $table->string('status', 30)->default('verified')->after('year'); // pending_verification, verified, issued, rejected
            $table->string('payment_method', 50)->default('cash')->after('status'); // cash, upi, bank_transfer, card, gateway
            $table->string('transaction_reference', 150)->nullable()->after('payment_method'); // UTR / Gateway order ID / slip ref
            $table->string('evidence_file')->nullable()->after('transaction_reference'); // path to receipt/slip image or document
            $table->text('notes')->nullable()->after('evidence_file');
            $table->unsignedInteger('verified_by')->nullable()->after('notes');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');
        });

        // 4. Create fee_audit_logs table
        Schema::create('fee_audit_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedInteger('user_id')->nullable(); // user who initiated action (accountant, parent, admin)
            $table->unsignedInteger('payment_record_id')->nullable();
            $table->unsignedInteger('receipt_id')->nullable();
            $table->string('action', 60); // payment_recorded, offline_submitted, accountant_verified, receipt_issued, rejected, reversed
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('reference', 150)->nullable();
            $table->text('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_audit_logs');

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn([
                'receipt_no',
                'status',
                'payment_method',
                'transaction_reference',
                'evidence_file',
                'notes',
                'verified_by',
                'verified_at',
                'rejection_reason',
            ]);
        });

        Schema::table('payment_records', function (Blueprint $table) {
            $table->dropColumn([
                'concession_amount',
                'late_fee_amount',
                'status',
                'due_date',
            ]);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'fee_head',
                'due_date',
                'late_fee',
                'concession_allowed',
            ]);
        });
    }
}
