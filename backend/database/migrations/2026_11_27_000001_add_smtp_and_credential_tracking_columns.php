<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'email_enabled')) {
                $table->boolean('email_enabled')->default(false);
            }
            if (!Schema::hasColumn('schools', 'smtp_provider')) {
                $table->string('smtp_provider', 40)->nullable()->default('gmail');
            }
            if (!Schema::hasColumn('schools', 'smtp_host')) {
                $table->string('smtp_host')->nullable();
            }
            if (!Schema::hasColumn('schools', 'smtp_port')) {
                $table->integer('smtp_port')->nullable()->default(587);
            }
            if (!Schema::hasColumn('schools', 'smtp_encryption')) {
                $table->string('smtp_encryption', 16)->nullable()->default('tls');
            }
            if (!Schema::hasColumn('schools', 'smtp_email')) {
                $table->string('smtp_email')->nullable();
            }
            if (!Schema::hasColumn('schools', 'smtp_app_password')) {
                $table->text('smtp_app_password')->nullable();
            }
            if (!Schema::hasColumn('schools', 'smtp_from_name')) {
                $table->string('smtp_from_name')->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'initial_password_encrypted')) {
                $table->text('initial_password_encrypted')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            foreach ([
                'email_enabled',
                'smtp_provider',
                'smtp_host',
                'smtp_port',
                'smtp_encryption',
                'smtp_email',
                'smtp_app_password',
                'smtp_from_name',
            ] as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'initial_password_encrypted')) {
                $table->dropColumn('initial_password_encrypted');
            }
        });
    }
};
