<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGatewayAndNotificationTables extends Migration
{
    public function up()
    {
        // 1. Gateway Orders Table (Razorpay, Cashfree, Mock)
        Schema::create('gateway_orders', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedInteger('payment_record_id');
            $table->unsignedInteger('user_id'); // parent or student who initiated
            $table->string('gateway', 30)->default('razorpay'); // razorpay, cashfree, mock
            $table->string('order_id', 150)->unique();
            $table->string('payment_id', 150)->nullable();
            $table->string('signature', 255)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('INR');
            $table->decimal('platform_fee', 10, 2)->default(0); // 1% Lumora commission
            $table->decimal('school_amount', 10, 2)->default(0); // 99% School settlement
            $table->string('status', 30)->default('created'); // created, authorized, captured, failed, refunded
            $table->text('payload')->nullable();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('payment_record_id')->references('id')->on('payment_records')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // 2. WhatsApp Notification Queue Table
        Schema::create('whatsapp_notifications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedInteger('receipt_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('recipient_phone', 30);
            $table->string('recipient_name', 150)->nullable();
            $table->string('template_name', 60); // fee_receipt_issued, fee_due_reminder, offline_payment_verified, offline_payment_rejected
            $table->text('message_body');
            $table->string('status', 30)->default('queued'); // queued, sent, failed
            $table->tinyInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('receipt_id')->references('id')->on('receipts')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('whatsapp_notifications');
        Schema::dropIfExists('gateway_orders');
    }
}
