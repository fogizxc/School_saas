<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddSchoolIdToTables extends Migration
{
    /**
     * List of tables to add school_id to.
     */
    protected $tables = [
        'users',
        'settings',
        'my_classes',
        'sections',
        'subjects',
        'student_records',
        'staff_records',
        'dorms',
        'exams',
        'marks',
        'grades',
        'pins',
        'skills',
        'exam_records',
        'books',
        'book_requests',
        'payments',
        'payment_records',
        'receipts',
        'time_tables',
        'time_table_records',
        'time_slots',
        'promotions',
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add school_id column to all tenant-scoped tables
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'school_id')) {
                        $table->unsignedBigInteger('school_id')->nullable()->after('id')->index();
                    }
                });
            }
        }

        // 2. Seed Default Demonstration School
        $now = now();
        $defaultSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Lumora Demonstration Academy',
            'slug' => 'lumora-demo',
            'code' => 'LUM-001',
            'email' => 'contact@lumoracluster.com',
            'phone' => '+91 98765 43210',
            'address' => 'Knowledge Boulevard, Institutional Area',
            'city' => 'New Delhi',
            'state' => 'Delhi',
            'postal_code' => '110001',
            'status' => 'active',
            'subscription_plan' => 'premium',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session' => '2026-2027',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 3. Backfill all existing records into default school
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'school_id')) {
                if ($tableName === 'users') {
                    // Backfill school-level users, but keep platform super_admin unattached (null)
                    DB::table('users')->where('user_type', '!=', 'super_admin')->update(['school_id' => $defaultSchoolId]);
                } else {
                    DB::table($tableName)->whereNull('school_id')->update(['school_id' => $defaultSchoolId]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('school_id');
                });
            }
        }
    }
}
