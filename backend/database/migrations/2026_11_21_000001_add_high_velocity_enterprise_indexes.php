<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHighVelocityEnterpriseIndexes extends Migration
{
    /**
     * Run the migrations.
     * High-velocity B-tree indexes for enterprise multi-tenant performance.
     *
     * @return void
     */
    public function up()
    {
        // 1. Receipts: pr_id indexing for sub-5ms ledger balance sums
        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                if (Schema::hasColumn('receipts', 'pr_id')) {
                    $table->index('pr_id', 'idx_receipts_pr_id');
                }
            });
        }

        // 2. Payment Records: payment_id and (school_id, year)
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (Schema::hasColumn('payment_records', 'payment_id')) {
                    $table->index('payment_id', 'idx_pr_payment_id');
                }
                if (Schema::hasColumns('payment_records', ['school_id', 'year'])) {
                    $table->index(['school_id', 'year'], 'idx_pr_school_year');
                }
            });
        }

        // 3. Fee Audit Logs: fast pagination and search by school and record
        if (Schema::hasTable('fee_audit_logs')) {
            Schema::table('fee_audit_logs', function (Blueprint $table) {
                if (Schema::hasColumns('fee_audit_logs', ['school_id', 'created_at'])) {
                    $table->index(['school_id', 'created_at'], 'idx_fee_audit_school_created');
                }
                if (Schema::hasColumn('fee_audit_logs', 'payment_record_id')) {
                    $table->index('payment_record_id', 'idx_fee_audit_pr_id');
                }
                if (Schema::hasColumn('fee_audit_logs', 'receipt_id')) {
                    $table->index('receipt_id', 'idx_fee_audit_receipt_id');
                }
            });
        }

        // 4. Gateway Orders: fast gateway webhook and reconciliation lookups
        if (Schema::hasTable('gateway_orders')) {
            Schema::table('gateway_orders', function (Blueprint $table) {
                if (Schema::hasColumns('gateway_orders', ['school_id', 'payment_record_id'])) {
                    $table->index(['school_id', 'payment_record_id'], 'idx_gw_orders_school_pr');
                }
                if (Schema::hasColumn('gateway_orders', 'order_id')) {
                    $table->index('order_id', 'idx_gw_orders_order_id');
                }
            });
        }

        // 5. WhatsApp Notifications: delivery monitoring and status queries
        if (Schema::hasTable('whatsapp_notifications')) {
            Schema::table('whatsapp_notifications', function (Blueprint $table) {
                if (Schema::hasColumns('whatsapp_notifications', ['school_id', 'created_at'])) {
                    $table->index(['school_id', 'created_at'], 'idx_wa_notif_school_created');
                }
                if (Schema::hasColumn('whatsapp_notifications', 'receipt_id')) {
                    $table->index('receipt_id', 'idx_wa_notif_receipt_id');
                }
            });
        }

        // 6. Student Records: direct user_id indexing for authentication & profiles
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (Schema::hasColumn('student_records', 'user_id')) {
                    $table->index('user_id', 'idx_sr_user_id');
                }
            });
        }

        // 7. Marks: subject and grade lookups
        if (Schema::hasTable('marks')) {
            Schema::table('marks', function (Blueprint $table) {
                if (Schema::hasColumn('marks', 'subject_id')) {
                    $table->index('subject_id', 'idx_marks_subject_id');
                }
                if (Schema::hasColumn('marks', 'grade_id')) {
                    $table->index('grade_id', 'idx_marks_grade_id');
                }
            });
        }

        // 8. Exam Records: class, section and student exam lookups
        if (Schema::hasTable('exam_records')) {
            Schema::table('exam_records', function (Blueprint $table) {
                if (Schema::hasColumns('exam_records', ['exam_id', 'student_id'])) {
                    $table->index(['exam_id', 'student_id'], 'idx_exam_rec_exam_student');
                }
                if (Schema::hasColumns('exam_records', ['my_class_id', 'section_id'])) {
                    $table->index(['my_class_id', 'section_id'], 'idx_exam_rec_class_sec');
                }
            });
        }

        // 9. Offline Fee Commissions: billing and invoice aggregation
        if (Schema::hasTable('offline_fee_commissions')) {
            Schema::table('offline_fee_commissions', function (Blueprint $table) {
                if (Schema::hasColumn('offline_fee_commissions', 'receipt_id')) {
                    $table->index('receipt_id', 'idx_off_comm_receipt_id');
                }
                if (Schema::hasColumn('offline_fee_commissions', 'payment_record_id')) {
                    $table->index('payment_record_id', 'idx_off_comm_pr_id');
                }
            });
        }

        // 10. Subscription Invoices: school status lookups
        if (Schema::hasTable('subscription_invoices')) {
            Schema::table('subscription_invoices', function (Blueprint $table) {
                if (Schema::hasColumns('subscription_invoices', ['school_id', 'status'])) {
                    $table->index(['school_id', 'status'], 'idx_sub_inv_school_status');
                }
            });
        }

        // 11. Receipt Reversals: audit and safety lookups
        if (Schema::hasTable('receipt_reversals')) {
            Schema::table('receipt_reversals', function (Blueprint $table) {
                if (Schema::hasColumns('receipt_reversals', ['school_id', 'receipt_id'])) {
                    $table->index(['school_id', 'receipt_id'], 'idx_receipt_rev_school_receipt');
                }
            });
        }

        // 12. Beneficiary Transfers: split payment reconciliation
        if (Schema::hasTable('beneficiary_transfers')) {
            Schema::table('beneficiary_transfers', function (Blueprint $table) {
                if (Schema::hasColumns('beneficiary_transfers', ['subscription_invoice_id', 'destination_account_id'])) {
                    $table->index(['subscription_invoice_id', 'destination_account_id'], 'idx_ben_transfers_inv_dest');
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
        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', fn(Blueprint $table) => $table->dropIndex('idx_receipts_pr_id'));
        }
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $table->dropIndex('idx_pr_payment_id');
                $table->dropIndex('idx_pr_school_year');
            });
        }
        if (Schema::hasTable('fee_audit_logs')) {
            Schema::table('fee_audit_logs', function (Blueprint $table) {
                $table->dropIndex('idx_fee_audit_school_created');
                $table->dropIndex('idx_fee_audit_pr_id');
                $table->dropIndex('idx_fee_audit_receipt_id');
            });
        }
        if (Schema::hasTable('gateway_orders')) {
            Schema::table('gateway_orders', function (Blueprint $table) {
                $table->dropIndex('idx_gw_orders_school_pr');
                $table->dropIndex('idx_gw_orders_order_id');
            });
        }
        if (Schema::hasTable('whatsapp_notifications')) {
            Schema::table('whatsapp_notifications', function (Blueprint $table) {
                $table->dropIndex('idx_wa_notif_school_created');
                $table->dropIndex('idx_wa_notif_receipt_id');
            });
        }
        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', fn(Blueprint $table) => $table->dropIndex('idx_sr_user_id'));
        }
        if (Schema::hasTable('marks')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropIndex('idx_marks_subject_id');
                $table->dropIndex('idx_marks_grade_id');
            });
        }
        if (Schema::hasTable('exam_records')) {
            Schema::table('exam_records', function (Blueprint $table) {
                $table->dropIndex('idx_exam_rec_exam_student');
                $table->dropIndex('idx_exam_rec_class_sec');
            });
        }
        if (Schema::hasTable('offline_fee_commissions')) {
            Schema::table('offline_fee_commissions', function (Blueprint $table) {
                $table->dropIndex('idx_off_comm_receipt_id');
                $table->dropIndex('idx_off_comm_pr_id');
            });
        }
        if (Schema::hasTable('subscription_invoices')) {
            Schema::table('subscription_invoices', fn(Blueprint $table) => $table->dropIndex('idx_sub_inv_school_status'));
        }
        if (Schema::hasTable('receipt_reversals')) {
            Schema::table('receipt_reversals', fn(Blueprint $table) => $table->dropIndex('idx_receipt_rev_school_receipt'));
        }
        if (Schema::hasTable('beneficiary_transfers')) {
            Schema::table('beneficiary_transfers', fn(Blueprint $table) => $table->dropIndex('idx_ben_transfers_inv_dest'));
        }
    }
}
