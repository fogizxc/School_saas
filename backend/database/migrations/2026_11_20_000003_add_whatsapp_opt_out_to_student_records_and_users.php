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
        if (Schema::hasTable('student_records') && !Schema::hasColumn('student_records', 'whatsapp_opt_out')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->boolean('whatsapp_opt_out')->default(false)->after('mother_phone');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'whatsapp_opt_out')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('whatsapp_opt_out')->default(false)->after('email');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('student_records') && Schema::hasColumn('student_records', 'whatsapp_opt_out')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_out');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'whatsapp_opt_out')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_out');
            });
        }
    }
};
