<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhanceExamAndPromotionSystems extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Enhance exams table
        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                if (!Schema::hasColumn('exams', 'category')) {
                    $table->string('category')->default('term_exam')->after('name');
                }
                if (!Schema::hasColumn('exams', 'is_final')) {
                    $table->boolean('is_final')->default(false)->after('category');
                }
                if (!Schema::hasColumn('exams', 'assessment_weight')) {
                    $table->integer('assessment_weight')->default(40)->after('is_final');
                }
                if (!Schema::hasColumn('exams', 'theory_weight')) {
                    $table->integer('theory_weight')->default(60)->after('assessment_weight');
                }
                if (!Schema::hasColumn('exams', 'pass_percentage')) {
                    $table->integer('pass_percentage')->default(33)->after('theory_weight');
                }
            });
        }

        // 2. Enhance my_classes table
        if (Schema::hasTable('my_classes')) {
            Schema::table('my_classes', function (Blueprint $table) {
                if (!Schema::hasColumn('my_classes', 'pipeline_order')) {
                    $table->integer('pipeline_order')->nullable()->after('class_type_id');
                }
                if (!Schema::hasColumn('my_classes', 'next_class_id')) {
                    $table->unsignedBigInteger('next_class_id')->nullable()->after('pipeline_order');
                }
            });
        }

        // 3. Enhance promotions table
        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (!Schema::hasColumn('promotions', 'promotion_type')) {
                    $table->string('promotion_type')->default('manual')->after('status');
                }
                if (!Schema::hasColumn('promotions', 'grace_reason')) {
                    $table->text('grace_reason')->nullable()->after('promotion_type');
                }
                if (!Schema::hasColumn('promotions', 'authorized_by')) {
                    $table->unsignedBigInteger('authorized_by')->nullable()->after('grace_reason');
                }
            });
        }

        // 4. Enhance student_records table
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (!Schema::hasColumn('student_records', 'promotion_status')) {
                    $table->string('promotion_status')->default('regular')->after('grad_date');
                }
                if (!Schema::hasColumn('student_records', 'grace_notes')) {
                    $table->text('grace_notes')->nullable()->after('promotion_status');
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
        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                $cols = ['category', 'is_final', 'assessment_weight', 'theory_weight', 'pass_percentage'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('exams', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('my_classes')) {
            Schema::table('my_classes', function (Blueprint $table) {
                $cols = ['pipeline_order', 'next_class_id'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('my_classes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                $cols = ['promotion_type', 'grace_reason', 'authorized_by'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('promotions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                $cols = ['promotion_status', 'grace_notes'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('student_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
}
