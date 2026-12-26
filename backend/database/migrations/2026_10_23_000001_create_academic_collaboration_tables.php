<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcademicCollaborationTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Assignments
        if (!Schema::hasTable('assignments')) {
            Schema::create('assignments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('teacher_id')->index();
                $table->unsignedInteger('my_class_id')->nullable()->index();
                $table->unsignedInteger('section_id')->nullable()->index();
                $table->string('class_name')->nullable()->default('Grade 5-B');
                $table->string('subject_name')->nullable()->default('General Science');
                $table->string('title');
                $table->text('instructions')->nullable();
                $table->dateTime('due_date')->nullable();
                $table->integer('points')->default(100);
                $table->string('category')->default('Homework');
                $table->string('attachment_path')->nullable();
                $table->string('status')->default('active'); // active, closed
                $table->timestamps();
            });
        }

        // 2. Assignment Submissions
        if (!Schema::hasTable('assignment_submissions')) {
            Schema::create('assignment_submissions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('assignment_id')->index();
                $table->unsignedInteger('student_id')->index(); // user_id or student_record_id
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->string('file_path')->nullable();
                $table->dateTime('submitted_at')->nullable();
                $table->integer('score')->nullable();
                $table->string('grade', 10)->nullable();
                $table->text('feedback')->nullable();
                $table->string('status')->default('submitted'); // submitted, graded, returned
                $table->unsignedInteger('graded_by')->nullable();
                $table->dateTime('graded_at')->nullable();
                $table->timestamps();
            });
        }

        // 3. Parent-Teacher Direct Communication Messages
        if (!Schema::hasTable('parent_teacher_messages')) {
            Schema::create('parent_teacher_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('parent_id')->index();
                $table->unsignedInteger('teacher_id')->nullable()->index();
                $table->unsignedInteger('student_id')->nullable()->index();
                $table->string('recipient_name')->nullable();
                $table->string('subject');
                $table->text('message');
                $table->text('reply')->nullable();
                $table->string('status')->default('pending'); // pending, replied
                $table->dateTime('replied_at')->nullable();
                $table->timestamps();
            });
        }

        // 4. Attendance Excuse & Medical Leave Requests
        if (!Schema::hasTable('attendance_excuses')) {
            Schema::create('attendance_excuses', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('student_id')->index();
                $table->unsignedInteger('submitted_by')->index();
                $table->date('excuse_date');
                $table->string('reason');
                $table->text('remarks')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('status')->default('pending'); // pending, approved, rejected
                $table->unsignedInteger('reviewed_by')->nullable();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Homeroom Thoughts
        if (!Schema::hasTable('homeroom_thoughts')) {
            Schema::create('homeroom_thoughts', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('teacher_id')->index();
                $table->string('class_name')->default('Grade 5-B');
                $table->text('quote');
                $table->string('author')->default('Homeroom Teacher');
                $table->date('date_for')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 6. Extend payment_records with exam_cleared flags for Exam Admit Card gate
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_records', 'exam_cleared')) {
                    $table->boolean('exam_cleared')->default(false)->after('paid');
                }
                if (!Schema::hasColumn('payment_records', 'exam_cleared_by')) {
                    $table->unsignedInteger('exam_cleared_by')->nullable()->after('exam_cleared');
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
        Schema::dropIfExists('homeroom_thoughts');
        Schema::dropIfExists('attendance_excuses');
        Schema::dropIfExists('parent_teacher_messages');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (Schema::hasColumn('payment_records', 'exam_cleared')) {
                    $table->dropColumn('exam_cleared');
                }
                if (Schema::hasColumn('payment_records', 'exam_cleared_by')) {
                    $table->dropColumn('exam_cleared_by');
                }
            });
        }
    }
}
