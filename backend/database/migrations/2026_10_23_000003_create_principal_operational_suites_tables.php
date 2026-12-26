<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePrincipalOperationalSuitesTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Daily Faculty Attendance
        if (!Schema::hasTable('teacher_attendances')) {
            Schema::create('teacher_attendances', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('teacher_id')->index();
                $table->date('attendance_date');
                $table->string('status', 30)->default('present'); // present, absent, late, on_leave, half_day
                $table->string('arrival_time', 20)->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedInteger('marked_by')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'teacher_id', 'attendance_date'], 'teacher_attendance_unique');
            });
        }

        // 2. Timetable Substitutions (Free teacher slot replacement)
        if (!Schema::hasTable('timetable_substitutions')) {
            Schema::create('timetable_substitutions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->date('substitution_date');
                $table->unsignedInteger('time_slot_id')->nullable()->index();
                $table->string('slot_label', 80)->nullable(); // e.g., "Period 2 (10:00 - 10:45 AM)"
                $table->unsignedInteger('my_class_id')->index();
                $table->unsignedInteger('section_id')->nullable()->index();
                $table->unsignedInteger('subject_id')->index();
                $table->unsignedInteger('absent_teacher_id')->index();
                $table->unsignedInteger('substitute_teacher_id')->index();
                $table->unsignedInteger('assigned_by')->nullable();
                $table->string('status', 30)->default('assigned'); // assigned, completed, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 3. Student Disciplinary Records & Sanction Fines
        if (!Schema::hasTable('student_disciplinary_records')) {
            Schema::create('student_disciplinary_records', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('student_id')->index();
                $table->string('offense_title');
                $table->string('offense_category', 50)->default('misconduct'); // property_damage, academic_dishonesty, bullying, uniform_conduct, misconduct
                $table->string('severity', 30)->default('medium'); // low, medium, high, critical
                $table->text('description');
                $table->string('action_taken', 40)->default('warning'); // warning, fine, conduct_strike, suspension, detention
                $table->decimal('fine_amount', 10, 2)->default(0.00);
                $table->string('fine_status', 30)->default('none'); // none, pending, paid, waived
                $table->date('incident_date');
                $table->unsignedInteger('issued_by')->nullable();
                $table->boolean('parent_notified')->default(true);
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        // 4. Syllabus / Curriculum Trackers
        if (!Schema::hasTable('syllabus_trackers')) {
            Schema::create('syllabus_trackers', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('my_class_id')->index();
                $table->unsignedInteger('subject_id')->index();
                $table->unsignedInteger('teacher_id')->nullable()->index();
                $table->integer('total_units')->default(10);
                $table->integer('completed_units')->default(0);
                $table->integer('completion_percent')->default(0);
                $table->string('term', 50)->default('First Term');
                $table->string('status', 30)->default('on_track'); // on_track, behind_schedule, completed
                $table->text('principal_feedback')->nullable();
                $table->timestamps();
            });
        }

        // 5. Student Transfer & Character Certificates
        if (!Schema::hasTable('student_transfer_certificates')) {
            Schema::create('student_transfer_certificates', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('student_id')->index();
                $table->string('certificate_no')->unique();
                $table->string('certificate_type', 40)->default('transfer_certificate'); // transfer_certificate, character_certificate, bonafide
                $table->string('reason_for_leaving')->nullable();
                $table->string('conduct_rating', 40)->default('exemplary'); // exemplary, good, satisfactory
                $table->boolean('library_cleared')->default(true);
                $table->boolean('fees_cleared')->default(true);
                $table->date('issued_date');
                $table->boolean('signed_by_principal')->default(true);
                $table->text('principal_remarks')->nullable();
                $table->string('verification_code', 64)->nullable()->index();
                $table->timestamps();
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
        Schema::dropIfExists('student_transfer_certificates');
        Schema::dropIfExists('syllabus_trackers');
        Schema::dropIfExists('student_disciplinary_records');
        Schema::dropIfExists('timetable_substitutions');
        Schema::dropIfExists('teacher_attendances');
    }
}
