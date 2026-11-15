<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ExtendStudentAndUserFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'middle_name')) {
                $table->string('middle_name')->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable()->after('middle_name');
            }
            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city')->nullable()->after('address');
            }
            if (!Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code')->nullable()->after('city');
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }
        });

        Schema::table('student_records', function (Blueprint $table) {
            if (!Schema::hasColumn('student_records', 'roll_number')) {
                $table->string('roll_number')->nullable()->after('section_id');
            }
            if (!Schema::hasColumn('student_records', 'admission_date')) {
                $table->string('admission_date')->nullable()->after('year_admitted');
            }
            if (!Schema::hasColumn('student_records', 'student_status')) {
                $table->string('student_status')->default('active')->after('roll_number');
            }
            if (!Schema::hasColumn('student_records', 'emergency_contact_name')) {
                $table->string('emergency_contact_name')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian1_occupation')) {
                $table->string('guardian1_occupation')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian2_name')) {
                $table->string('guardian2_name')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian2_phone')) {
                $table->string('guardian2_phone')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian2_relation')) {
                $table->string('guardian2_relation')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian2_email')) {
                $table->string('guardian2_email')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'guardian2_occupation')) {
                $table->string('guardian2_occupation')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'transport_required')) {
                $table->boolean('transport_required')->default(false);
            }
            if (!Schema::hasColumn('student_records', 'transport_route')) {
                $table->string('transport_route')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'hostel_required')) {
                $table->boolean('hostel_required')->default(false);
            }
            if (!Schema::hasColumn('student_records', 'medical_alert')) {
                $table->text('medical_alert')->nullable();
            }
            if (!Schema::hasColumn('student_records', 'notes')) {
                $table->text('notes')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name', 'city', 'postal_code', 'must_change_password']);
        });

        Schema::table('student_records', function (Blueprint $table) {
            $table->dropColumn([
                'roll_number', 'admission_date', 'student_status', 'emergency_contact_name', 'emergency_contact_phone',
                'guardian1_occupation', 'guardian2_name', 'guardian2_phone', 'guardian2_relation', 'guardian2_email',
                'guardian2_occupation', 'transport_required', 'transport_route', 'hostel_required', 'medical_alert', 'notes'
            ]);
        });
    }
}
