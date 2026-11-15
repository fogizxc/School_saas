<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Fee Components Catalog & School Custom Components
        if (!Schema::hasTable('fee_components')) {
            Schema::create('fee_components', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->string('name');
                $table->string('code')->index();
                $table->string('category')->default('academic'); // academic, infrastructure, extracurricular, facilities, transport, hostel, administrative
                $table->string('requirement_type')->default('mandatory'); // mandatory, conditional, optional
                $table->string('billing_type')->default('recurring'); // recurring, annual_one_time, admission_only
                $table->decimal('default_amount', 12, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'is_active']);
                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            });
        }

        // 2. Class Fee Structures
        if (!Schema::hasTable('class_fee_structures')) {
            Schema::create('class_fee_structures', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('my_class_id');
                $table->string('year', 20)->default('2026-2027');
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 30)->default('draft'); // draft, published, archived
                $table->unsignedInteger('instalment_count')->default(4); // N terms (1 to 12)
                $table->decimal('recurring_total', 12, 2)->default(0.00);
                $table->decimal('annual_total', 12, 2)->default(0.00);
                $table->decimal('total_annual_fee', 12, 2)->default(0.00);
                $table->decimal('admission_fee_total', 12, 2)->default(0.00);
                $table->unsignedBigInteger('published_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('my_class_id')->references('id')->on('my_classes')->onDelete('cascade');
                $table->foreign('published_by')->references('id')->on('users')->onDelete('set null');
                $table->unique(['school_id', 'my_class_id', 'year', 'version'], 'class_fee_struct_unique');
            });
        }

        // 3. Class Fee Structure Items
        if (!Schema::hasTable('class_fee_structure_items')) {
            Schema::create('class_fee_structure_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_fee_structure_id');
                $table->unsignedBigInteger('fee_component_id');
                $table->decimal('term_1_amount', 12, 2)->default(0.00);
                $table->string('requirement_type')->default('mandatory');
                $table->string('billing_type')->default('recurring');
                $table->boolean('is_included')->default(true);
                $table->string('applicable_condition')->nullable(); // transport_required, hostel_required, new_admission
                $table->timestamps();

                $table->foreign('class_fee_structure_id')->references('id')->on('class_fee_structures')->onDelete('cascade');
                $table->foreign('fee_component_id')->references('id')->on('fee_components')->onDelete('cascade');
            });
        }

        // 4. Fee Structure Instalments
        if (!Schema::hasTable('fee_structure_instalments')) {
            Schema::create('fee_structure_instalments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('class_fee_structure_id');
                $table->unsignedInteger('instalment_number'); // 1, 2, ... N
                $table->string('title', 100); // "Term 1", "Term 2", etc.
                $table->decimal('recurring_amount', 12, 2)->default(0.00);
                $table->decimal('annual_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->string('status', 30)->default('draft'); // draft, published, archived
                $table->date('due_date')->nullable();
                $table->unsignedInteger('grace_period_days')->default(0);
                $table->decimal('late_fee_daily_amount', 10, 2)->default(100.00);
                $table->unsignedBigInteger('published_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->unsignedInteger('payment_id')->nullable();
                $table->timestamps();

                $table->foreign('class_fee_structure_id')->references('id')->on('class_fee_structures')->onDelete('cascade');
                $table->foreign('published_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('payment_id')->references('id')->on('payments')->onDelete('set null');
                $table->unique(['class_fee_structure_id', 'instalment_number'], 'fee_struct_inst_unique');
            });
        }

        // 5. Extend student_records with father and mother contacts
        Schema::table('student_records', function (Blueprint $table) {
            if (!Schema::hasColumn('student_records', 'father_name')) {
                $table->string('father_name')->nullable()->after('roll_number');
            }
            if (!Schema::hasColumn('student_records', 'father_phone')) {
                $table->string('father_phone', 30)->nullable()->index()->after('father_name');
            }
            if (!Schema::hasColumn('student_records', 'mother_name')) {
                $table->string('mother_name')->nullable()->after('father_phone');
            }
            if (!Schema::hasColumn('student_records', 'mother_phone')) {
                $table->string('mother_phone', 30)->nullable()->index()->after('mother_name');
            }
        });

        // 6. Extend payment_records with instalment tracking and father-first contact routing
        Schema::table('payment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_records', 'fee_structure_instalment_id')) {
                $table->unsignedBigInteger('fee_structure_instalment_id')->nullable()->index()->after('payment_id');
                $table->foreign('fee_structure_instalment_id')->references('id')->on('fee_structure_instalments')->onDelete('set null');
            }
            if (!Schema::hasColumn('payment_records', 'contact_routed_to')) {
                $table->string('contact_routed_to', 20)->nullable()->after('status'); // father, mother, none
            }
            if (!Schema::hasColumn('payment_records', 'contact_recipient_phone')) {
                $table->string('contact_recipient_phone', 30)->nullable()->after('contact_routed_to');
            }
            if (!Schema::hasColumn('payment_records', 'notification_status')) {
                $table->string('notification_status', 30)->nullable()->after('contact_recipient_phone'); // pending, sent, failed, skipped_no_contact
            }
            if (!Schema::hasColumn('payment_records', 'notification_sent_at')) {
                $table->timestamp('notification_sent_at')->nullable()->after('notification_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_records', function (Blueprint $table) {
            if (Schema::hasColumn('payment_records', 'fee_structure_instalment_id')) {
                $table->dropForeign(['fee_structure_instalment_id']);
                $table->dropColumn('fee_structure_instalment_id');
            }
            $table->dropColumn([
                'contact_routed_to',
                'contact_recipient_phone',
                'notification_status',
                'notification_sent_at'
            ]);
        });

        Schema::table('student_records', function (Blueprint $table) {
            $table->dropColumn(['father_name', 'father_phone', 'mother_name', 'mother_phone']);
        });

        Schema::dropIfExists('fee_structure_instalments');
        Schema::dropIfExists('class_fee_structure_items');
        Schema::dropIfExists('class_fee_structures');
        Schema::dropIfExists('fee_components');
    }
};
