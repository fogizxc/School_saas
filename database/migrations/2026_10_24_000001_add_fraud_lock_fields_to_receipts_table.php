<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFraudLockFieldsToReceiptsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('receipts', function (Blueprint $table) {
            if (!Schema::hasColumn('receipts', 'whatsapp_dispatched')) {
                $table->boolean('whatsapp_dispatched')->default(0)->after('status');
            }
            if (!Schema::hasColumn('receipts', 'whatsapp_sent_at')) {
                $table->timestamp('whatsapp_sent_at')->nullable()->after('whatsapp_dispatched');
            }
            if (!Schema::hasColumn('receipts', 'is_locked')) {
                $table->boolean('is_locked')->default(0)->after('whatsapp_sent_at');
            }
            if (!Schema::hasColumn('receipts', 'locked_reason')) {
                $table->string('locked_reason')->nullable()->after('is_locked');
            }
            if (!Schema::hasColumn('receipts', 'reversal_requested')) {
                $table->boolean('reversal_requested')->default(0)->after('locked_reason');
            }
            if (!Schema::hasColumn('receipts', 'reversal_request_reason')) {
                $table->text('reversal_request_reason')->nullable()->after('reversal_requested');
            }
            if (!Schema::hasColumn('receipts', 'reversal_requested_by')) {
                $table->unsignedInteger('reversal_requested_by')->nullable()->after('reversal_request_reason');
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
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp_dispatched',
                'whatsapp_sent_at',
                'is_locked',
                'locked_reason',
                'reversal_requested',
                'reversal_request_reason',
                'reversal_requested_by',
            ]);
        });
    }
}
