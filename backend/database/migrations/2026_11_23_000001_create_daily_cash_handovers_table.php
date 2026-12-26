<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('daily_cash_handovers')) {
            Schema::create('daily_cash_handovers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->date('handover_date')->index();
                $table->decimal('cash_amount', 12, 2)->default(0.00);
                $table->decimal('upi_pos_amount', 12, 2)->default(0.00);
                $table->decimal('cheque_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->integer('receipts_count')->default(0);
                $table->string('status', 30)->default('pending')->index(); // pending, acknowledged
                $table->unsignedBigInteger('handed_over_by')->nullable();
                $table->unsignedBigInteger('acknowledged_by')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'handover_date']);
                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_cash_handovers');
    }
};
