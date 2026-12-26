<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePrincipalManagementTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Principal Official Circulars & High-Priority Directives
        if (!Schema::hasTable('principal_announcements')) {
            Schema::create('principal_announcements', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('author_id')->nullable()->index();
                $table->string('author_name')->default('Dr. Arthur Vance (Principal)');
                $table->string('title');
                $table->text('message');
                $table->string('audience', 30)->default('all'); // all, teachers, parents, students
                $table->string('priority', 30)->default('normal'); // normal, urgent, directive, accolade
                $table->boolean('is_active')->default(true);
                $table->boolean('require_acknowledgement')->default(false);
                $table->string('attachment_path')->nullable();
                $table->timestamps();
            });
        }

        // 2. Parent-Principal Confidential Inquiries & Escalation Desk
        if (!Schema::hasTable('parent_principal_inquiries')) {
            Schema::create('parent_principal_inquiries', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('parent_id')->nullable()->index();
                $table->string('parent_name')->nullable();
                $table->unsignedInteger('student_id')->nullable()->index();
                $table->string('student_name')->nullable();
                $table->string('subject');
                $table->text('message');
                $table->text('internal_notes')->nullable(); // Private internal context for staff/VP
                $table->text('reply')->nullable();
                $table->string('status', 30)->default('pending'); // pending, delegated, resolved
                $table->unsignedInteger('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        // 3. Principal's Office Hours Appointments (15-min consultation slots)
        if (!Schema::hasTable('principal_appointments')) {
            Schema::create('principal_appointments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('parent_id')->nullable()->index();
                $table->string('parent_name')->nullable();
                $table->unsignedInteger('student_id')->nullable()->index();
                $table->string('student_name')->nullable();
                $table->date('appointment_date');
                $table->string('appointment_time', 30)->default('02:00 PM');
                $table->string('topic');
                $table->string('mode', 30)->default('in_person'); // in_person, virtual
                $table->string('status', 30)->default('requested'); // requested, confirmed, completed, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 4. Principal's Honor Roll & Golden Seal Commendation Awards
        if (!Schema::hasTable('principal_honors')) {
            Schema::create('principal_honors', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('student_id')->index();
                $table->string('student_name');
                $table->string('class_name')->nullable()->default('Grade 5-B');
                $table->unsignedInteger('awarded_by')->nullable();
                $table->string('title'); // e.g. "Principal's Honor Roll", "STEM Prodigy Award"
                $table->string('category', 40)->default('academic'); // academic, leadership, stem, arts, sports
                $table->string('term', 50)->nullable()->default('Term 1');
                $table->string('session', 50)->nullable();
                $table->text('citation'); // Special citation quote by Head of School
                $table->string('badge_color', 30)->default('#D5AF62'); // Gold seal color
                $table->timestamps();
            });
        }

        // 5. Term Exam Official Results Release Sign-off
        if (!Schema::hasTable('term_result_releases')) {
            Schema::create('term_result_releases', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('exam_id')->nullable()->index();
                $table->string('exam_name');
                $table->string('term', 50)->default('First Term');
                $table->string('session', 50)->default('2026/2027');
                $table->boolean('is_released')->default(true);
                $table->unsignedInteger('released_by')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->text('re_moderation_notes')->nullable();
                $table->timestamps();
            });
        }

        // 6. Faculty Leave & Substitute Teacher Cover Allocation
        if (!Schema::hasTable('staff_leave_requests')) {
            Schema::create('staff_leave_requests', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('teacher_id')->index();
                $table->string('teacher_name');
                $table->string('leave_type', 40)->default('casual'); // medical, casual, maternity, study, emergency
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason');
                $table->unsignedInteger('substitute_teacher_id')->nullable()->index();
                $table->string('substitute_teacher_name')->nullable();
                $table->string('status', 30)->default('pending'); // pending, approved, rejected
                $table->unsignedInteger('approved_by')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        // 7. Add concession approval columns to payment_records if not present
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_records', 'concession_status')) {
                    $table->string('concession_status', 30)->default('approved')->after('concession_amount');
                }
                if (!Schema::hasColumn('payment_records', 'concession_reason')) {
                    $table->string('concession_reason')->nullable()->after('concession_status');
                }
                if (!Schema::hasColumn('payment_records', 'concession_approved_by')) {
                    $table->unsignedInteger('concession_approved_by')->nullable()->after('concession_reason');
                }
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
        Schema::dropIfExists('principal_announcements');
        Schema::dropIfExists('parent_principal_inquiries');
        Schema::dropIfExists('principal_appointments');
        Schema::dropIfExists('principal_honors');
        Schema::dropIfExists('term_result_releases');
        Schema::dropIfExists('staff_leave_requests');

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (Schema::hasColumn('payment_records', 'concession_status')) {
                    $table->dropColumn(['concession_status', 'concession_reason', 'concession_approved_by']);
                }
            });
        }
    }
}
