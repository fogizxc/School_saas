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
        // 1. Multi-Tenant Institutional Timezone on schools
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (!Schema::hasColumn('schools', 'timezone')) {
                    $table->string('timezone', 50)->default('Asia/Kolkata')->after('postal_code');
                }
            });
        }

        // 2. Dead-Letter Queue (DLQ) and Error Tracking on whatsapp_notifications
        if (Schema::hasTable('whatsapp_notifications')) {
            Schema::table('whatsapp_notifications', function (Blueprint $table) {
                if (!Schema::hasColumn('whatsapp_notifications', 'error_code')) {
                    $table->string('error_code', 50)->nullable()->after('error_message');
                }
                if (!Schema::hasColumn('whatsapp_notifications', 'is_dlq')) {
                    $table->boolean('is_dlq')->default(false)->after('error_code');
                }
                if (!Schema::hasColumn('whatsapp_notifications', 'dlq_reason')) {
                    $table->string('dlq_reason', 255)->nullable()->after('is_dlq');
                }
            });
        }

        // 3. WhatsApp Reachability Status on users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'whatsapp_unreachable')) {
                    $table->boolean('whatsapp_unreachable')->default(false)->after('whatsapp_opt_out');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('schools')) {
            Schema::table('schools', function (Blueprint $table) {
                if (Schema::hasColumn('schools', 'timezone')) {
                    $table->dropColumn('timezone');
                }
            });
        }

        if (Schema::hasTable('whatsapp_notifications')) {
            Schema::table('whatsapp_notifications', function (Blueprint $table) {
                $columns = ['error_code', 'is_dlq', 'dlq_reason'];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('whatsapp_notifications', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'whatsapp_unreachable')) {
                    $table->dropColumn('whatsapp_unreachable');
                }
            });
        }
    }
};
