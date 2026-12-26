<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhancePromotionsAndEarlyChildhood extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (!Schema::hasColumn('student_records', 'immunization_checklist')) {
                    $table->text('immunization_checklist')->nullable()->after('medical_alert');
                }
                if (!Schema::hasColumn('student_records', 'dietary_restrictions')) {
                    $table->string('dietary_restrictions')->nullable()->after('immunization_checklist');
                }
                if (!Schema::hasColumn('student_records', 'authorized_pickup_info')) {
                    $table->text('authorized_pickup_info')->nullable()->after('dietary_restrictions');
                }
                if (!Schema::hasColumn('student_records', 'compartment_subject_id')) {
                    $table->unsignedBigInteger('compartment_subject_id')->nullable()->after('grace_notes');
                }
                if (!Schema::hasColumn('student_records', 'compartment_score')) {
                    $table->float('compartment_score')->nullable()->after('compartment_subject_id');
                }
            });
        }

        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (!Schema::hasColumn('promotions', 'promotion_code')) {
                    $table->string('promotion_code')->nullable()->after('status');
                }
                if (!Schema::hasColumn('promotions', 'certificate_issued_at')) {
                    $table->timestamp('certificate_issued_at')->nullable()->after('promotion_code');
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
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                $cols = ['immunization_checklist', 'dietary_restrictions', 'authorized_pickup_info', 'compartment_subject_id', 'compartment_score'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('student_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                $cols = ['promotion_code', 'certificate_issued_at'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('promotions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
}
