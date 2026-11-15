<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPerformanceCompositeIndexes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Indexes on marks
        if (Schema::hasTable('marks')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->index(['student_id', 'exam_id', 'year'], 'idx_marks_student_exam_year');
                $table->index(['my_class_id', 'section_id', 'exam_id', 'year'], 'idx_marks_class_sec_exam_year');
            });
        }

        // 2. Indexes on student_records
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->index(['my_parent_id'], 'idx_sr_parent');
                $table->index(['my_class_id', 'section_id'], 'idx_sr_class_section');
            });
        }

        // 3. Indexes on receipts
        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                $table->index(['status', 'year'], 'idx_receipts_status_year');
            });
        }

        // 4. Indexes on payment_records
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $table->index(['student_id', 'year'], 'idx_pr_student_year');
            });
        }

        // 5. Indexes on users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index(['school_id', 'user_type'], 'idx_users_school_type');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('marks')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropIndex('idx_marks_student_exam_year');
                $table->dropIndex('idx_marks_class_sec_exam_year');
            });
        }

        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->dropIndex('idx_sr_parent');
                $table->dropIndex('idx_sr_class_section');
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                $table->dropIndex('idx_receipts_status_year');
            });
        }

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $table->dropIndex('idx_pr_student_year');
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_school_type');
            });
        }
    }
}
