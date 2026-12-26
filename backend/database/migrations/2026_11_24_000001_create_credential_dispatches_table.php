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
        Schema::create('credential_dispatches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('student_record_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('channel', 32)->index(); // 'whatsapp', 'email', 'zip_export'
            $table->string('recipient_name', 255)->nullable();
            $table->string('recipient_contact', 255)->nullable(); // phone or email
            $table->unsignedBigInteger('dispatched_by')->nullable()->index(); // user_id of operator
            $table->string('status', 32)->default('sent')->index(); // 'sent', 'queued', 'failed'
            $table->string('batch_id', 64)->nullable()->index();
            $table->text('message_preview')->nullable();
            $table->text('error_message')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('dispatched_at')->nullable()->index();
            $table->timestamps();

            // Compound indexes for high-velocity deduplication & auditing
            $table->index(['school_id', 'channel', 'status']);
            $table->index(['student_record_id', 'channel', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credential_dispatches');
    }
};
