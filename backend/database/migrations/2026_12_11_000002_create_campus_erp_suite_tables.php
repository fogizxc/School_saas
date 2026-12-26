<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admission_enquiries')) {
            Schema::create('admission_enquiries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('student_name', 150);
                $table->string('parent_name', 150);
                $table->string('phone', 40)->index();
                $table->string('email', 150)->nullable();
                $table->string('class_applied', 80);
                $table->string('previous_school', 150)->nullable();
                $table->string('source', 60)->default('walk_in');
                $table->date('follow_up_date')->nullable();
                $table->string('status', 40)->default('new')->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->unsignedBigInteger('converted_student_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('transport_routes')) {
            Schema::create('transport_routes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('route_name', 120);
                $table->string('vehicle_no', 50);
                $table->string('driver_name', 120);
                $table->string('driver_phone', 40);
                $table->string('helper_name', 120)->nullable();
                $table->text('stops')->nullable();
                $table->decimal('monthly_fee', 10, 2)->default(0);
                $table->unsignedInteger('capacity')->default(40);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('transport_allocations')) {
            Schema::create('transport_allocations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('student_record_id')->index();
                $table->unsignedBigInteger('transport_route_id')->index();
                $table->string('pickup_stop', 150)->nullable();
                $table->string('status', 30)->default('active');
                $table->timestamps();

                $table->unique(['school_id', 'student_record_id'], 'uniq_school_student_transport');
            });
        }

        if (!Schema::hasTable('staff_salary_structures')) {
            Schema::create('staff_salary_structures', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('hra', 10, 2)->default(0);
                $table->decimal('da', 10, 2)->default(0);
                $table->decimal('ta', 10, 2)->default(0);
                $table->decimal('pf_deduction', 10, 2)->default(0);
                $table->decimal('tds_deduction', 10, 2)->default(0);
                $table->string('bank_account_no', 60)->nullable();
                $table->string('ifsc_code', 30)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['school_id', 'user_id'], 'uniq_school_staff_salary');
            });
        }

        if (!Schema::hasTable('staff_payslips')) {
            Schema::create('staff_payslips', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('month_year', 7)->index();
                $table->string('payslip_no', 60)->unique();
                $table->unsignedInteger('working_days')->default(26);
                $table->unsignedInteger('absent_days')->default(0);
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('allowances', 10, 2)->default(0);
                $table->decimal('deductions', 10, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('payment_status', 30)->default('generated');
                $table->string('payment_mode', 40)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('generated_by')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'user_id', 'month_year'], 'uniq_school_staff_month_payslip');
            });
        }

        if (!Schema::hasTable('visitor_logs')) {
            Schema::create('visitor_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('visitor_name', 150);
                $table->string('phone', 40);
                $table->string('purpose', 190);
                $table->string('visiting_person', 150)->nullable();
                $table->string('id_proof', 80)->nullable();
                $table->string('pass_code', 50)->nullable()->index();
                $table->timestamp('checked_in_at')->nullable();
                $table->timestamp('checked_out_at')->nullable();
                $table->unsignedBigInteger('logged_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('sku', 60)->nullable();
                $table->string('name', 160);
                $table->string('category', 60)->default('stationery');
                $table->integer('quantity')->default(0);
                $table->decimal('unit_price', 10, 2)->default(0);
                $table->integer('reorder_level')->default(10);
                $table->string('location', 120)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('dorms')) {
            Schema::table('dorms', function (Blueprint $table) {
                if (!Schema::hasColumn('dorms', 'capacity')) {
                    $table->unsignedInteger('capacity')->default(40)->after('description');
                }
                if (!Schema::hasColumn('dorms', 'warden_name')) {
                    $table->string('warden_name', 120)->nullable()->after('capacity');
                }
                if (!Schema::hasColumn('dorms', 'monthly_fee')) {
                    $table->decimal('monthly_fee', 10, 2)->default(0)->after('warden_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dorms')) {
            Schema::table('dorms', function (Blueprint $table) {
                $cols = array_filter(['capacity', 'warden_name', 'monthly_fee'], fn($c) => Schema::hasColumn('dorms', $c));
                if ($cols) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('visitor_logs');
        Schema::dropIfExists('staff_payslips');
        Schema::dropIfExists('staff_salary_structures');
        Schema::dropIfExists('transport_allocations');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('admission_enquiries');
    }
};
