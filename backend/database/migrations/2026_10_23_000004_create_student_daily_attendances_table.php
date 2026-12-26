<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentDailyAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('student_daily_attendances')) {
            Schema::create('student_daily_attendances', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedInteger('student_id')->index(); // user_id or student_record_id
                $table->unsignedInteger('student_record_id')->nullable()->index();
                $table->date('attendance_date')->index();
                $table->string('status', 30)->default('present'); // present, absent, excused, late
                $table->string('time_in', 20)->nullable();
                $table->string('time_out', 20)->nullable();
                $table->unsignedInteger('marked_by')->nullable()->index(); // teacher user_id
                $table->string('remarks')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'attendance_date'], 'student_date_unique');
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
        Schema::dropIfExists('student_daily_attendances');
    }
}
