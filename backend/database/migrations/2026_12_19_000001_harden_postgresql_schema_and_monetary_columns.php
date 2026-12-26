<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Upgrade legacy integer money columns to fixed decimal(12, 2)
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->decimal('amount', 12, 2)->change();
            });
        }

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $table->decimal('amt_paid', 12, 2)->nullable()->change();
                $table->decimal('balance', 12, 2)->nullable()->change();
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                $table->decimal('amt_paid', 12, 2)->change();
                $table->decimal('balance', 12, 2)->change();
            });
        }

        // 1b. Harden boolean / integer / numeric columns for strict PostgreSQL queries
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            if (Schema::hasTable('book_requests') && Schema::hasColumn('book_requests', 'returned')) {
                DB::statement('ALTER TABLE book_requests ALTER COLUMN returned DROP DEFAULT');
                DB::statement("ALTER TABLE book_requests ALTER COLUMN returned TYPE boolean USING (CASE WHEN LOWER(TRIM(returned::text)) IN ('1','true','yes','on') THEN true ELSE false END)");
                DB::statement('ALTER TABLE book_requests ALTER COLUMN returned SET DEFAULT false');
            }
            if (Schema::hasTable('pins')) {
                if (Schema::hasColumn('pins', 'used')) {
                    DB::statement('ALTER TABLE pins ALTER COLUMN used DROP DEFAULT');
                    DB::statement("ALTER TABLE pins ALTER COLUMN used TYPE boolean USING (CASE WHEN LOWER(TRIM(used::text)) IN ('1','true','yes','on') THEN true ELSE false END)");
                    DB::statement('ALTER TABLE pins ALTER COLUMN used SET DEFAULT false');
                }
                if (Schema::hasColumn('pins', 'times_used')) {
                    DB::statement('ALTER TABLE pins ALTER COLUMN times_used DROP DEFAULT');
                    DB::statement("ALTER TABLE pins ALTER COLUMN times_used TYPE integer USING COALESCE(NULLIF(regexp_replace(TRIM(times_used::text), '[^0-9-]', '', 'g'), ''), '0')::integer");
                    DB::statement('ALTER TABLE pins ALTER COLUMN times_used SET DEFAULT 0');
                }
            }
            if (Schema::hasTable('payment_records') && Schema::hasColumn('payment_records', 'paid')) {
                DB::statement('ALTER TABLE payment_records ALTER COLUMN paid DROP DEFAULT');
                DB::statement("ALTER TABLE payment_records ALTER COLUMN paid TYPE boolean USING (CASE WHEN LOWER(TRIM(paid::text)) IN ('1','true','yes','on') THEN true ELSE false END)");
                DB::statement('ALTER TABLE payment_records ALTER COLUMN paid SET DEFAULT false');
            }
            if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'cum_ave')) {
                DB::statement("ALTER TABLE marks ALTER COLUMN cum_ave TYPE numeric(8,2) USING NULLIF(regexp_replace(TRIM(cum_ave::text), '[^0-9.-]', '', 'g'), '')::numeric(8,2)");
            }
            if (Schema::hasTable('exam_records')) {
                foreach (['ave', 'class_ave'] as $col) {
                    if (Schema::hasColumn('exam_records', $col)) {
                        DB::statement("ALTER TABLE exam_records ALTER COLUMN {$col} TYPE numeric(8,2) USING NULLIF(regexp_replace(TRIM({$col}::text), '[^0-9.-]', '', 'g'), '')::numeric(8,2)");
                    }
                }
            }
        } else {
            if (Schema::hasTable('book_requests') && Schema::hasColumn('book_requests', 'returned')) {
                DB::table('book_requests')->whereNull('returned')->update(['returned' => 0]);
                Schema::table('book_requests', function (Blueprint $table) {
                    $table->boolean('returned')->default(false)->change();
                });
            }
            if (Schema::hasTable('pins')) {
                Schema::table('pins', function (Blueprint $table) {
                    if (Schema::hasColumn('pins', 'used')) {
                        $table->boolean('used')->default(false)->change();
                    }
                    if (Schema::hasColumn('pins', 'times_used')) {
                        $table->integer('times_used')->default(0)->change();
                    }
                });
            }
            if (Schema::hasTable('payment_records') && Schema::hasColumn('payment_records', 'paid')) {
                DB::table('payment_records')->whereNull('paid')->update(['paid' => 0]);
                Schema::table('payment_records', function (Blueprint $table) {
                    $table->boolean('paid')->default(false)->change();
                });
            }
            if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'cum_ave')) {
                Schema::table('marks', function (Blueprint $table) {
                    $table->decimal('cum_ave', 8, 2)->nullable()->change();
                });
            }
            if (Schema::hasTable('exam_records')) {
                Schema::table('exam_records', function (Blueprint $table) {
                    if (Schema::hasColumn('exam_records', 'ave')) {
                        $table->decimal('ave', 8, 2)->nullable()->change();
                    }
                    if (Schema::hasColumn('exam_records', 'class_ave')) {
                        $table->decimal('class_ave', 8, 2)->nullable()->change();
                    }
                });
            }
        }

        // 2. Align previously-migrated PostgreSQL / MySQL FK column widths cleanly
        if (in_array($driver, ['pgsql', 'mysql'], true)) {
            $bigintSchoolTables = [
                'fee_audit_logs',
                'gateway_orders',
                'whatsapp_notifications',
                'assignments',
                'assignment_submissions',
                'parent_teacher_messages',
                'attendance_excuses',
                'homeroom_thoughts',
                'principal_announcements',
                'parent_principal_inquiries',
                'principal_appointments',
                'principal_honors',
                'term_result_releases',
                'staff_leave_requests',
                'teacher_attendances',
                'timetable_substitutions',
                'student_disciplinary_records',
                'syllabus_trackers',
                'student_transfer_certificates',
                'student_daily_attendances',
                'helpdesk_tickets',
                'teacher_lesson_plans',
            ];

            foreach ($bigintSchoolTables as $tbl) {
                if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'school_id')) {
                    Schema::table($tbl, function (Blueprint $table) {
                        $table->unsignedBigInteger('school_id')->nullable()->change();
                    });
                }
            }
        }

        // 3. Scope legacy single-school unique indexes to include school_id so multiple schools can coexist
        $uniqueMigrations = [
            ['table' => 'exams', 'old' => 'exams_term_year_unique', 'cols' => ['school_id', 'term', 'year'], 'name' => 'exams_school_term_year_unique'],
            ['table' => 'my_classes', 'old' => 'my_classes_class_type_id_name_unique', 'cols' => ['school_id', 'class_type_id', 'name'], 'name' => 'my_classes_school_type_name_unique'],
            ['table' => 'dorms', 'old' => 'dorms_name_unique', 'cols' => ['school_id', 'name'], 'name' => 'dorms_school_name_unique'],
            ['table' => 'grades', 'old' => 'grades_name_class_type_id_remark_unique', 'cols' => ['school_id', 'name', 'class_type_id', 'remark'], 'name' => 'grades_school_name_type_remark_unique'],
            ['table' => 'time_table_records', 'old' => 'time_table_records_name_unique', 'cols' => ['school_id', 'name'], 'name' => 'ttr_school_name_unique'],
            ['table' => 'time_table_records', 'old' => 'time_table_records_my_class_id_exam_id_year_unique', 'cols' => ['school_id', 'my_class_id', 'exam_id', 'year'], 'name' => 'ttr_school_class_exam_year_unique'],
            ['table' => 'student_records', 'old' => 'student_records_adm_no_unique', 'cols' => ['school_id', 'adm_no'], 'name' => 'student_records_school_adm_no_unique'],
            ['table' => 'staff_records', 'old' => 'staff_records_code_unique', 'cols' => ['school_id', 'code'], 'name' => 'staff_records_school_code_unique'],
            ['table' => 'student_transfer_certificates', 'old' => 'student_transfer_certificates_certificate_no_unique', 'cols' => ['school_id', 'certificate_no'], 'name' => 'stc_school_cert_no_unique'],
            ['table' => 'helpdesk_tickets', 'old' => 'helpdesk_tickets_ticket_no_unique', 'cols' => ['school_id', 'ticket_no'], 'name' => 'helpdesk_school_ticket_no_unique'],
            ['table' => 'staff_payslips', 'old' => 'staff_payslips_payslip_no_unique', 'cols' => ['school_id', 'payslip_no'], 'name' => 'staff_payslips_school_payslip_no_unique'],
            ['table' => 'payments', 'old' => 'payments_ref_no_unique', 'cols' => ['school_id', 'ref_no'], 'name' => 'payments_school_ref_no_unique'],
            ['table' => 'payment_records', 'old' => 'payment_records_ref_no_unique', 'cols' => ['school_id', 'ref_no'], 'name' => 'payment_records_school_ref_no_unique'],
            ['table' => 'pins', 'old' => 'pins_code_unique', 'cols' => ['school_id', 'code'], 'name' => 'pins_school_code_unique'],
            ['table' => 'student_daily_attendances', 'old' => 'student_date_unique', 'cols' => ['school_id', 'student_id', 'attendance_date'], 'name' => 'sda_school_student_date_unique'],
        ];

        foreach ($uniqueMigrations as $um) {
            $tbl = $um['table'];
            if (!Schema::hasTable($tbl) || !Schema::hasColumn($tbl, 'school_id')) {
                continue;
            }

            try {
                Schema::table($tbl, function (Blueprint $table) use ($um) {
                    $table->dropUnique($um['old']);
                });
            } catch (\Throwable $e) {
                // Index already dropped or named differently
            }

            try {
                if (!Schema::hasIndex($tbl, $um['name'])) {
                    Schema::table($tbl, function (Blueprint $table) use ($um) {
                        $table->unique($um['cols'], $um['name']);
                    });
                }
            } catch (\Throwable $e) {
                // Existing duplicate legacy rows should not abort deployment migration
            }
        }
    }

    public function down(): void
    {
        // Additive schema hardening: intentionally left intact cleanly on rollback
    }
};
