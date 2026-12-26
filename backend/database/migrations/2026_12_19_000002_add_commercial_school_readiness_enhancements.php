<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (!Schema::hasColumn('student_records', 'apaar_id')) {
                    $table->string('apaar_id', 40)->nullable()->index();
                }
                if (!Schema::hasColumn('student_records', 'pen_number')) {
                    $table->string('pen_number', 40)->nullable()->index();
                }
                if (!Schema::hasColumn('student_records', 'social_category')) {
                    $table->string('social_category', 40)->nullable();
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'source_type')) {
                    $table->string('source_type', 40)->nullable();
                }
                if (!Schema::hasColumn('payments', 'source_id')) {
                    $table->unsignedBigInteger('source_id')->nullable();
                }
                $table->index(['school_id', 'source_type', 'source_id'], 'idx_payments_school_source');
            });
        }

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_records', 'source_type')) {
                    $table->string('source_type', 40)->nullable();
                }
                if (!Schema::hasColumn('payment_records', 'source_id')) {
                    $table->unsignedBigInteger('source_id')->nullable();
                }
                $table->index(['school_id', 'student_id', 'source_type', 'source_id'], 'idx_pr_school_student_source');
            });
        }

        if (Schema::hasTable('staff_salary_structures')) {
            Schema::table('staff_salary_structures', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_salary_structures', 'annual_paid_leave_quota')) {
                    $table->unsignedInteger('annual_paid_leave_quota')->default(12);
                }
                if (!Schema::hasColumn('staff_salary_structures', 'esi_deduction')) {
                    $table->decimal('esi_deduction', 10, 2)->default(0);
                }
            });
        }

        if (Schema::hasTable('staff_payslips')) {
            Schema::table('staff_payslips', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_payslips', 'paid_leave_days_used')) {
                    $table->unsignedInteger('paid_leave_days_used')->default(0);
                }
                if (!Schema::hasColumn('staff_payslips', 'unpaid_absent_days')) {
                    $table->unsignedInteger('unpaid_absent_days')->default(0);
                }
            });
        }

        if (!Schema::hasTable('password_otp_tokens')) {
            Schema::create('password_otp_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->string('identifier', 190);
                $table->string('channel', 30)->default('whatsapp');
                $table->string('otp_hash', 255);
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ptm_slots')) {
            Schema::create('ptm_slots', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('teacher_id')->index();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->unsignedBigInteger('student_record_id')->nullable()->index();
                $table->date('meeting_date')->index();
                $table->string('start_time', 20);
                $table->string('end_time', 20);
                $table->string('mode', 30)->default('in_person');
                $table->string('status', 30)->default('open')->index();
                $table->string('meeting_link', 255)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->string('endpoint_hash', 64);
                $table->text('endpoint');
                $table->text('p256dh')->nullable();
                $table->text('auth')->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'endpoint_hash'], 'uniq_push_user_endpoint');
            });
        }

        if (!Schema::hasTable('school_trial_requests')) {
            Schema::create('school_trial_requests', function (Blueprint $table) {
                $table->id();
                $table->string('school_name', 180);
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->string('contact_name', 150);
                $table->string('email', 160)->index();
                $table->string('phone', 40);
                $table->unsignedInteger('student_strength')->nullable();
                $table->string('board', 60)->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_trial_requests');
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('ptm_slots');
        Schema::dropIfExists('password_otp_tokens');

        if (Schema::hasTable('staff_payslips')) {
            Schema::table('staff_payslips', function (Blueprint $table) {
                foreach (['paid_leave_days_used', 'unpaid_absent_days'] as $col) {
                    if (Schema::hasColumn('staff_payslips', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('staff_salary_structures')) {
            Schema::table('staff_salary_structures', function (Blueprint $table) {
                foreach (['annual_paid_leave_quota', 'esi_deduction'] as $col) {
                    if (Schema::hasColumn('staff_salary_structures', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_pr_school_student_source');
                } catch (\Throwable $e) {
                }
                foreach (['source_type', 'source_id'] as $col) {
                    if (Schema::hasColumn('payment_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_payments_school_source');
                } catch (\Throwable $e) {
                }
                foreach (['source_type', 'source_id'] as $col) {
                    if (Schema::hasColumn('payments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                foreach (['apaar_id', 'pen_number', 'social_category'] as $col) {
                    if (Schema::hasColumn('student_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
