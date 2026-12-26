<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHelpdeskAndLessonPlansTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Helpdesk Support Tickets (Student & Parent Helpdesk)
        if (!Schema::hasTable('helpdesk_tickets')) {
            Schema::create('helpdesk_tickets', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('user_id')->index();
                $table->string('user_type', 30)->default('student'); // student, parent
                $table->string('ticket_no', 60)->unique();
                $table->string('category', 100)->default('General Support');
                $table->string('subject');
                $table->text('message');
                $table->string('priority', 30)->default('normal'); // low, normal, urgent
                $table->string('status', 30)->default('open'); // open, in_progress, resolved
                $table->text('reply')->nullable();
                $table->unsignedInteger('replied_by')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Teacher Lesson Plans
        if (!Schema::hasTable('teacher_lesson_plans')) {
            Schema::create('teacher_lesson_plans', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('teacher_id')->index();
                $table->string('week', 100);
                $table->string('unit', 255);
                $table->string('subject', 100);
                $table->text('objectives');
                $table->text('activities')->nullable();
                $table->text('materials')->nullable();
                $table->string('status', 30)->default('Planned');
                $table->string('badge', 30)->default('info');
                $table->timestamps();
            });
        }

        // 3. Extend homeroom_thoughts with category, reflection, title
        if (Schema::hasTable('homeroom_thoughts')) {
            Schema::table('homeroom_thoughts', function (Blueprint $table) {
                if (!Schema::hasColumn('homeroom_thoughts', 'title')) {
                    $table->string('title')->nullable()->after('class_name');
                }
                if (!Schema::hasColumn('homeroom_thoughts', 'reflection')) {
                    $table->text('reflection')->nullable()->after('quote');
                }
                if (!Schema::hasColumn('homeroom_thoughts', 'category')) {
                    $table->string('category')->nullable()->after('reflection');
                }
                if (!Schema::hasColumn('homeroom_thoughts', 'category_color')) {
                    $table->string('category_color', 30)->nullable()->after('category');
                }
                if (!Schema::hasColumn('homeroom_thoughts', 'category_icon')) {
                    $table->string('category_icon', 50)->nullable()->after('category_color');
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
        Schema::dropIfExists('teacher_lesson_plans');
        Schema::dropIfExists('helpdesk_tickets');

        if (Schema::hasTable('homeroom_thoughts')) {
            Schema::table('homeroom_thoughts', function (Blueprint $table) {
                if (Schema::hasColumn('homeroom_thoughts', 'title')) {
                    $table->dropColumn(['title', 'reflection', 'category', 'category_color', 'category_icon']);
                }
            });
        }
    }
}
