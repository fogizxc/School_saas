<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWhatsappMetaAndDunningToSchools extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Extend schools table for Meta WhatsApp BYOK credentials & daily penalty policies
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'whatsapp_enabled')) {
                $table->boolean('whatsapp_enabled')->default(false)->after('payment_payout_enabled');
            }
            if (!Schema::hasColumn('schools', 'whatsapp_phone_number_id')) {
                $table->string('whatsapp_phone_number_id', 50)->nullable()->after('whatsapp_enabled');
            }
            if (!Schema::hasColumn('schools', 'whatsapp_waba_id')) {
                $table->string('whatsapp_waba_id', 50)->nullable()->after('whatsapp_phone_number_id');
            }
            if (!Schema::hasColumn('schools', 'whatsapp_access_token')) {
                $table->text('whatsapp_access_token')->nullable()->after('whatsapp_waba_id');
            }
            if (!Schema::hasColumn('schools', 'whatsapp_sender_phone')) {
                $table->string('whatsapp_sender_phone', 30)->nullable()->after('whatsapp_access_token');
            }
            if (!Schema::hasColumn('schools', 'daily_late_fine')) {
                $table->decimal('daily_late_fine', 10, 2)->default(100.00)->after('whatsapp_sender_phone');
            }
            if (!Schema::hasColumn('schools', 'late_fine_enabled')) {
                $table->boolean('late_fine_enabled')->default(true)->after('daily_late_fine');
            }
            if (!Schema::hasColumn('schools', 'max_late_fine_cap')) {
                $table->decimal('max_late_fine_cap', 10, 2)->default(0.00)->after('late_fine_enabled');
            }
        });

        // 2. Extend payment_records table for 4-stage automated dunning tracking
        Schema::table('payment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_records', 'reminder_stage_0_sent_at')) {
                $table->timestamp('reminder_stage_0_sent_at')->nullable()->after('due_date');
            }
            if (!Schema::hasColumn('payment_records', 'reminder_stage_3_sent_at')) {
                $table->timestamp('reminder_stage_3_sent_at')->nullable()->after('reminder_stage_0_sent_at');
            }
            if (!Schema::hasColumn('payment_records', 'reminder_stage_7_sent_at')) {
                $table->timestamp('reminder_stage_7_sent_at')->nullable()->after('reminder_stage_3_sent_at');
            }
            if (!Schema::hasColumn('payment_records', 'reminder_stage_9_sent_at')) {
                $table->timestamp('reminder_stage_9_sent_at')->nullable()->after('reminder_stage_7_sent_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payment_records', function (Blueprint $table) {
            $table->dropColumn([
                'reminder_stage_0_sent_at',
                'reminder_stage_3_sent_at',
                'reminder_stage_7_sent_at',
                'reminder_stage_9_sent_at',
            ]);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp_enabled',
                'whatsapp_phone_number_id',
                'whatsapp_waba_id',
                'whatsapp_access_token',
                'whatsapp_sender_phone',
                'daily_late_fine',
                'late_fine_enabled',
                'max_late_fine_cap',
            ]);
        });
    }
}
