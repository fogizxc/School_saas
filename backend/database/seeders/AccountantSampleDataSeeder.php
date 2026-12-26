<?php

namespace Database\Seeders;

use App\Helpers\Qs;
use App\Models\FeeAuditLog;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Database\Seeder;

class AccountantSampleDataSeeder extends Seeder
{
    public function run()
    {
        $year = Qs::getCurrentSession();
        $accountantId = User::where('user_type', 'accountant')->value('id') ?? 1;
        $schoolId = 1;

        $feeDefinitions = [
            ['First Term Tuition Fee', 3500, 'tuition'],
            ['Annual Examination & Evaluation Fee', 500, 'examination'],
            ['Science & STEM Robotics Lab Fee', 450, 'lab'],
            ['Digital Learning & IT Lab Fee', 300, 'technology'],
            ['Sports & Co-Curricular Fee', 250, 'sports'],
        ];

        $paymentModels = [];
        foreach ($feeDefinitions as [$title, $amount, $feeHead]) {
            $paymentModels[] = Payment::firstOrCreate(
                ['title' => $title, 'year' => $year],
                [
                    'amount' => $amount,
                    'fee_head' => $feeHead,
                    'school_id' => $schoolId,
                    'my_class_id' => 1,
                    'ref_no' => 'FEE-' . mt_rand(10000, 99999),
                ]
            );
        }

        $students = StudentRecord::with('user')->take(10)->get();
        if ($students->count() < 5) {
            return;
        }

        $tuitionFee = $paymentModels[0];
        $examFee = $paymentModels[1];
        $labFee = $paymentModels[2] ?? $paymentModels[0];
        $techFee = $paymentModels[3] ?? $paymentModels[1];

        $recordTemplates = [
            [$students[1]->user_id, $tuitionFee, 'pending', 0,    3500, 0],
            [$students[2]->user_id, $tuitionFee, 'partial', 2000, 1150, 350],
            [$students[4]->user_id, $tuitionFee, 'pending', 0,    3500, 0],
            [$students[5]->user_id, $labFee,     'pending', 0,    450,  0],
            [$students[6]->user_id, $techFee,    'pending', 0,    300,  0],
            [$students[7]->user_id, $tuitionFee, 'pending', 0,    3500, 0],
            [$students[8]->user_id, $examFee,    'pending', 0,    500,  0],
        ];

        $createdPRs = [];
        foreach ($recordTemplates as [$studentId, $payment, $status, $amtPaid, $balance, $concession]) {
            $createdPRs[] = PaymentRecord::firstOrCreate(
                ['student_id' => $studentId, 'payment_id' => $payment->id, 'year' => $year],
                [
                    'school_id' => $schoolId,
                    'amt_paid' => $amtPaid,
                    'balance' => $balance,
                    'paid' => 0,
                    'concession_amount' => $concession,
                    'status' => $status,
                    'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
                ]
            );
        }

        $pendingItems = [
            [$createdPRs[5]->id, 3500, 'bank_transfer', 'NEFT-HDFC-99482104',   'Full tuition fee paid via NEFT from Guardian Axis Bank acc. UTR: AXIS0049182390.', 'assets/images/sample-slip-1.png', now()->subHours(2)],
            [$createdPRs[3]->id, 450,  'upi',           'UPI-GPAY-7819203811', 'Google Pay UPI QR payment for Science & Robotics lab kit.',                           'assets/images/sample-slip-2.png', now()->subHours(4)],
            [$createdPRs[2]->id, 3500, 'bank_transfer', 'IMPS-ICICI-66109283', 'IMPS fast transfer from guardian account.',                                           'assets/images/sample-slip-3.png', now()->subDay()],
            [$createdPRs[4]->id, 300,  'cash',          'CSH-DEP-44910',       'Cash deposited at school cashier counter, counter receipt voucher #44910.',           null,                              now()->subHours(5)],
            [$createdPRs[6]->id, 500,  'upi',           'UPI-PAYTM-9920194827','Paytm UPI QR transaction for term examination entry fee.',                           'assets/images/sample-slip-4.png', now()->subHours(6)],
        ];

        foreach ($pendingItems as [$prId, $amtPaid, $method, $ref, $notes, $evidenceFile, $timestamp]) {
            if (Receipt::where('transaction_reference', $ref)->exists()) {
                continue;
            }

            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $prId,
                'year' => $year,
                'balance' => 0,
                'amt_paid' => $amtPaid,
                'status' => 'pending_verification',
                'payment_method' => $method,
                'transaction_reference' => $ref,
                'evidence_file' => $evidenceFile,
                'notes' => $notes,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            FeeAuditLog::create([
                'school_id' => $schoolId,
                'user_id' => $prId ? PaymentRecord::find($prId)->student_id : $accountantId,
                'payment_record_id' => $prId,
                'receipt_id' => $rc->id,
                'action' => 'offline_submitted',
                'amount' => $amtPaid,
                'reference' => $ref,
                'details' => 'Guardian/Student submitted offline payment of $' . number_format($amtPaid, 2) . ' via ' . strtoupper($method) . ' for accountant verification.',
                'ip_address' => '127.0.0.1',
                'created_at' => $timestamp,
            ]);
        }

        // Rejected item for verification queue
        $rejectedRef = 'UPI-INVALID-0000';
        if (!Receipt::where('transaction_reference', $rejectedRef)->exists()) {
            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $createdPRs[1]->id,
                'year' => $year,
                'balance' => 1150,
                'amt_paid' => 1500,
                'status' => 'rejected',
                'payment_method' => 'upi',
                'transaction_reference' => $rejectedRef,
                'notes' => 'UPI transaction claimed by parent.',
                'rejection_reason' => 'Transaction UTR not reflected on school bank credit statement after 48h audit check.',
                'verified_by' => $accountantId,
                'verified_at' => now()->subDay(),
                'created_at' => now()->subDays(2),
            ]);

            FeeAuditLog::create([
                'school_id' => $schoolId,
                'user_id' => $accountantId,
                'payment_record_id' => $createdPRs[1]->id,
                'receipt_id' => $rc->id,
                'action' => 'payment_rejected',
                'amount' => 1500,
                'reference' => $rejectedRef,
                'details' => 'Payment rejected: Transaction UTR not reflected on school bank credit statement after 48h audit check.',
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subDay(),
            ]);
        }

        // Reversed item for verification queue
        $reversedRef = 'CHQ-BOUNCE-3391';
        if (!Receipt::where('transaction_reference', $reversedRef)->exists()) {
            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $createdPRs[0]->id,
                'receipt_no' => 'LUM-2026-REC-00088',
                'year' => $year,
                'balance' => 3500,
                'amt_paid' => 500,
                'status' => 'reversed',
                'payment_method' => 'cheque',
                'transaction_reference' => $reversedRef,
                'notes' => 'Reversed: Cheque returned unpaid by drawer bank due to signature mismatch.',
                'verified_by' => $accountantId,
                'verified_at' => now()->subDays(3),
                'created_at' => now()->subDays(5),
            ]);

            FeeAuditLog::create([
                'school_id' => $schoolId,
                'user_id' => $accountantId,
                'payment_record_id' => $createdPRs[0]->id,
                'receipt_id' => $rc->id,
                'action' => 'payment_reversed',
                'amount' => -500,
                'reference' => 'LUM-2026-REC-00088',
                'details' => 'Transaction reversal executed. Reason: Cheque returned unpaid by drawer bank due to signature mismatch.',
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subDays(3),
            ]);
        }
    }
}
