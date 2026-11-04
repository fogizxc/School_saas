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
use Illuminate\Support\Facades\DB;

class AccountantSampleDataSeeder extends Seeder
{
    public function run()
    {
        $year = Qs::getCurrentSession();
        $accountant = User::where('user_type', 'accountant')->first();
        $accountantId = $accountant ? $accountant->id : 1;
        $schoolId = 1;

        // Ensure key fee structures exist
        $fees = [
            [
                'title' => 'First Term Tuition Fee',
                'amount' => 3500,
                'fee_head' => 'tuition',
                'year' => $year,
                'school_id' => $schoolId,
                'my_class_id' => 1,
                'ref_no' => 'FEE-' . mt_rand(10000, 99999),
            ],
            [
                'title' => 'Annual Examination & Evaluation Fee',
                'amount' => 500,
                'fee_head' => 'examination',
                'year' => $year,
                'school_id' => $schoolId,
                'my_class_id' => 1,
                'ref_no' => 'FEE-' . mt_rand(10000, 99999),
            ],
            [
                'title' => 'Science & STEM Robotics Lab Fee',
                'amount' => 450,
                'fee_head' => 'lab',
                'year' => $year,
                'school_id' => $schoolId,
                'my_class_id' => 1,
                'ref_no' => 'FEE-' . mt_rand(10000, 99999),
            ],
            [
                'title' => 'Digital Learning & IT Lab Fee',
                'amount' => 300,
                'fee_head' => 'technology',
                'year' => $year,
                'school_id' => $schoolId,
                'my_class_id' => 1,
                'ref_no' => 'FEE-' . mt_rand(10000, 99999),
            ],
            [
                'title' => 'Sports & Co-Curricular Fee',
                'amount' => 250,
                'fee_head' => 'sports',
                'year' => $year,
                'school_id' => $schoolId,
                'my_class_id' => 1,
                'ref_no' => 'FEE-' . mt_rand(10000, 99999),
            ],
        ];

        $paymentModels = [];
        foreach ($fees as $f) {
            $existing = Payment::where('title', $f['title'])->where('year', $year)->first();
            if (!$existing) {
                $paymentModels[] = Payment::create($f);
            } else {
                $paymentModels[] = $existing;
            }
        }

        // Get key students
        $students = StudentRecord::with('user')->take(10)->get();
        if ($students->count() < 5) {
            return;
        }

        $tuitionFee = $paymentModels[0];
        $examFee = $paymentModels[1];
        $labFee = $paymentModels[2] ?? $paymentModels[0];
        $techFee = $paymentModels[3] ?? $paymentModels[1];
        $sportsFee = $paymentModels[4] ?? $paymentModels[0];

        // 1. Create or update PaymentRecords for students
        $sampleRecords = [
            // Student 1 (Student Rohan, user_id: 18) - Already paid
            // Student 2 (Ramon Labadie, user_id: 19)
            [
                'student_id' => $students[1]->user_id,
                'payment' => $tuitionFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 3500,
                'concession_amount' => 0,
            ],
            // Student 3 (Mrs. Brandyn Moore, user_id: 20)
            [
                'student_id' => $students[2]->user_id,
                'payment' => $tuitionFee,
                'status' => 'partial',
                'paid' => 0,
                'amt_paid' => 2000,
                'balance' => 1150,
                'concession_amount' => 350, // Sibling discount
            ],
            // Student 5 (Ali Lueilwitz, user_id: 22)
            [
                'student_id' => $students[4]->user_id,
                'payment' => $tuitionFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 3500,
                'concession_amount' => 0,
            ],
            // Student 6 (Karina Olson, user_id: 23)
            [
                'student_id' => $students[5]->user_id,
                'payment' => $labFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 450,
                'concession_amount' => 0,
            ],
            // Student 7 (Kennedi Runte, user_id: 24)
            [
                'student_id' => $students[6]->user_id,
                'payment' => $techFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 300,
                'concession_amount' => 0,
            ],
            // Student 8 (Lillian Crooks, user_id: 25)
            [
                'student_id' => $students[7]->user_id,
                'payment' => $tuitionFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 3500,
                'concession_amount' => 0,
            ],
            // Student 9 (Keshawn Greenholt, user_id: 26)
            [
                'student_id' => $students[8]->user_id,
                'payment' => $examFee,
                'status' => 'pending',
                'paid' => 0,
                'amt_paid' => 0,
                'balance' => 500,
                'concession_amount' => 0,
            ],
        ];

        $createdPRs = [];
        foreach ($sampleRecords as $sr) {
            $pr = PaymentRecord::firstOrCreate(
                [
                    'student_id' => $sr['student_id'],
                    'payment_id' => $sr['payment']->id,
                    'year' => $year,
                ],
                [
                    'school_id' => $schoolId,
                    'amt_paid' => $sr['amt_paid'],
                    'balance' => $sr['balance'],
                    'paid' => $sr['paid'],
                    'concession_amount' => $sr['concession_amount'],
                    'status' => $sr['status'],
                    'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
                ]
            );
            $createdPRs[] = $pr;
        }

        // 2. Pending Submissions (Ready for Accountant Review in Queue)
        $pendingItems = [
            [
                'pr_id' => $createdPRs[5]->id, // Lillian Crooks - Tuition Fee
                'amt_paid' => 3500,
                'payment_method' => 'bank_transfer',
                'transaction_reference' => 'NEFT-HDFC-99482104',
                'notes' => 'Full tuition fee paid via NEFT from Guardian Axis Bank acc. UTR: AXIS0049182390.',
                'evidence_file' => 'assets/images/sample-slip-1.png',
                'status' => 'pending_verification',
                'created_at' => now()->subHours(2),
            ],
            [
                'pr_id' => $createdPRs[3]->id, // Karina Olson - Lab Fee
                'amt_paid' => 450,
                'payment_method' => 'upi',
                'transaction_reference' => 'UPI-GPAY-7819203811',
                'notes' => 'Google Pay UPI QR payment for Science & Robotics lab kit.',
                'evidence_file' => 'assets/images/sample-slip-2.png',
                'status' => 'pending_verification',
                'created_at' => now()->subHours(4),
            ],
            [
                'pr_id' => $createdPRs[2]->id, // Ali Lueilwitz - Tuition Fee
                'amt_paid' => 3500,
                'payment_method' => 'bank_transfer',
                'transaction_reference' => 'IMPS-ICICI-66109283',
                'notes' => 'IMPS fast transfer from guardian account.',
                'evidence_file' => 'assets/images/sample-slip-3.png',
                'status' => 'pending_verification',
                'created_at' => now()->subDay(),
            ],
            [
                'pr_id' => $createdPRs[4]->id, // Kennedi Runte - Tech Fee
                'amt_paid' => 300,
                'payment_method' => 'cash',
                'transaction_reference' => 'CSH-DEP-44910',
                'notes' => 'Cash deposited at school cashier counter, counter receipt voucher #44910.',
                'evidence_file' => null,
                'status' => 'pending_verification',
                'created_at' => now()->subHours(5),
            ],
            [
                'pr_id' => $createdPRs[6]->id, // Keshawn Greenholt - Exam Fee
                'amt_paid' => 500,
                'payment_method' => 'upi',
                'transaction_reference' => 'UPI-PAYTM-9920194827',
                'notes' => 'Paytm UPI QR transaction for term examination entry fee.',
                'evidence_file' => 'assets/images/sample-slip-4.png',
                'status' => 'pending_verification',
                'created_at' => now()->subHours(6),
            ],
        ];

        foreach ($pendingItems as $item) {
            $exists = Receipt::where('transaction_reference', $item['transaction_reference'])->first();
            if (!$exists) {
                $rc = Receipt::create([
                    'school_id' => $schoolId,
                    'pr_id' => $item['pr_id'],
                    'year' => $year,
                    'balance' => 0,
                    'amt_paid' => $item['amt_paid'],
                    'status' => $item['status'],
                    'payment_method' => $item['payment_method'],
                    'transaction_reference' => $item['transaction_reference'],
                    'evidence_file' => $item['evidence_file'],
                    'notes' => $item['notes'],
                    'created_at' => $item['created_at'],
                    'updated_at' => $item['created_at'],
                ]);

                FeeAuditLog::create([
                    'school_id' => $schoolId,
                    'user_id' => $item['pr_id'] ? PaymentRecord::find($item['pr_id'])->student_id : $accountantId,
                    'payment_record_id' => $item['pr_id'],
                    'receipt_id' => $rc->id,
                    'action' => 'offline_submitted',
                    'amount' => $item['amt_paid'],
                    'reference' => $item['transaction_reference'],
                    'details' => 'Guardian/Student submitted offline payment of $' . number_format($item['amt_paid'], 2) . ' via ' . strtoupper($item['payment_method']) . ' for accountant verification.',
                    'ip_address' => '127.0.0.1',
                    'created_at' => $item['created_at'],
                ]);
            }
        }

        // 3. Rejected Item for verification queue
        $rejectedRef = 'UPI-INVALID-0000';
        if (!Receipt::where('transaction_reference', $rejectedRef)->exists()) {
            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $createdPRs[1]->id, // Mrs. Brandyn Moore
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

        // 4. Reversed Item for verification queue
        $reversedRef = 'CHQ-BOUNCE-3391';
        if (!Receipt::where('transaction_reference', $reversedRef)->exists()) {
            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $createdPRs[0]->id, // Ramon Labadie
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
