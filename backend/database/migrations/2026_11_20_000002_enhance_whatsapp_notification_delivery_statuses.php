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
        Schema::table('whatsapp_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('whatsapp_notifications', 'provider_message_id')) {
                $table->string('provider_message_id')->nullable()->index()->after('id');
            }
            if (!Schema::hasColumn('whatsapp_notifications', 'delivery_status')) {
                $table->string('delivery_status')->default('queued')->index()->after('status'); // queued, submitted, accepted, delivered, read, failed
            }
            if (!Schema::hasColumn('whatsapp_notifications', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable()->after('sent_at');
            }
            if (!Schema::hasColumn('whatsapp_notifications', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('accepted_at');
            }
            if (!Schema::hasColumn('whatsapp_notifications', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('delivered_at');
            }
            if (!Schema::hasColumn('whatsapp_notifications', 'failed_at')) {
                $table->timestamp('failed_at')->nullable()->after('read_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_notifications', function (Blueprint $table) {
            $cols = ['provider_message_id', 'delivery_status', 'accepted_at', 'delivered_at', 'read_at', 'failed_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('whatsapp_notifications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
