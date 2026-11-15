<?php

namespace App\Services\Fees;

use App\Models\FeeStructureInstalment;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BursarFeePublishingService
{
    protected ParentContactResolutionService $contactResolver;

    public function __construct(ParentContactResolutionService $contactResolver)
    {
        $this->contactResolver = $contactResolver;
    }

    /**
     * Publish an individual term instalment for payment by Bursar.
     *
     * @param FeeStructureInstalment $instalment
     * @param int $bursarUserId
     * @param array $params ['due_date', 'grace_period_days', 'late_fee_daily_amount']
     * @return array Summary of generated payables and father-first notifications
     */
    public function publishTerm(FeeStructureInstalment $instalment, int $bursarUserId, array $params = []): array
    {
        return DB::transaction(function () use ($instalment, $bursarUserId, $params) {
            $structure = $instalment->structure;
            if (!$structure || !$structure->isPublished()) {
                throw new \InvalidArgumentException('Cannot publish an instalment for an unpublished or draft fee structure.');
            }

            $schoolId = $structure->school_id;
            $classId = $structure->my_class_id;

            // 1. Update instalment publishing metadata
            $dueDate = $params['due_date'] ?? $instalment->due_date ?? now()->addDays(14)->toDateString();
            $graceDays = isset($params['grace_period_days']) ? (int) $params['grace_period_days'] : $instalment->grace_period_days;
            $lateFeeDaily = isset($params['late_fee_daily_amount']) ? (float) $params['late_fee_daily_amount'] : ($instalment->late_fee_daily_amount ?: 100.00);

            $instalment->status = 'published';
            $instalment->due_date = $dueDate;
            $instalment->grace_period_days = $graceDays;
            $instalment->late_fee_daily_amount = $lateFeeDaily;
            $instalment->published_by = $bursarUserId;
            $instalment->published_at = now();

            // 2. Create or sync matching core Payment record
            $paymentTitle = "{$instalment->title} Fee - " . ($structure->my_class->name ?? "Class {$classId}");
            $payment = Payment::withoutGlobalScopes()->where('school_id', $schoolId)
                ->where('my_class_id', $classId)
                ->where('year', $structure->year)
                ->where('fee_head', $instalment->title)
                ->first();

            if (!$payment) {
                $payment = Payment::create([
                    'school_id' => $schoolId,
                    'title' => $paymentTitle,
                    'amount' => (int) round((float) $instalment->total_amount),
                    'my_class_id' => $classId,
                    'description' => "Official {$instalment->title} fee payable for academic session {$structure->year}",
                    'year' => $structure->year,
                    'ref_no' => 'PAY-' . strtoupper(Str::random(10)),
                    'fee_head' => $instalment->title,
                    'due_date' => $dueDate,
                    'late_fee' => $lateFeeDaily,
                    'concession_allowed' => 1,
                ]);
            } else {
                $payment->update([
                    'amount' => (int) round((float) $instalment->total_amount),
                    'due_date' => $dueDate,
                    'late_fee' => $lateFeeDaily,
                ]);
            }

            $instalment->payment_id = $payment->id;
            $instalment->save();

            // 3. Find conditional items in the class structure
            $structureItems = $structure->items()->with('component')->get();
            $transportItem = $structureItems->first(fn($i) => $i->component && ($i->component->category === 'transport' || $i->applicable_condition === 'transport_required'));
            $hostelItem = $structureItems->first(fn($i) => $i->component && ($i->component->category === 'hostel' || $i->applicable_condition === 'hostel_required'));
            $admissionItem = $structureItems->first(fn($i) => $i->component && ($i->billing_type === 'admission_only' || $i->applicable_condition === 'new_admission'));

            // 4. Query active students in this class
            $students = StudentRecord::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('my_class_id', $classId)
                ->where('grad', 0)
                ->with(['user', 'my_parent'])
                ->get();

            $billedCount = 0;
            $totalBilledAmount = 0.00;
            $sentCount = 0;
            $skippedCount = 0;
            $exceptions = [];

            foreach ($students as $student) {
                // Calculate student-specific payable
                $studentPayable = (float) $instalment->total_amount;

                // Transport conditional fee
                if ($student->transport_required && $transportItem && $transportItem->is_included) {
                    $studentPayable += (float) $transportItem->term_1_amount;
                }

                // Hostel conditional fee
                if ($student->hostel_required && $hostelItem && $hostelItem->is_included) {
                    $studentPayable += (float) $hostelItem->term_1_amount;
                }

                // Admission fee (only Term 1 for new admissions)
                if ($instalment->instalment_number === 1 && $student->student_status === 'new_admission' && $admissionItem && $admissionItem->is_included) {
                    $studentPayable += (float) $admissionItem->term_1_amount;
                }

                // Check existing payment record for this student
                $pr = PaymentRecord::withoutGlobalScopes()->where('school_id', $schoolId)
                    ->where('payment_id', $payment->id)
                    ->where('student_id', $student->user_id)
                    ->first();

                $concession = $pr ? (float) $pr->concession_amount : 0.00;
                $finalPayable = max(0.00, $studentPayable - $concession);

                // Priority Father-First Contact Resolution
                $contact = $this->contactResolver->resolveContact($student);

                if (!$pr) {
                    $pr = PaymentRecord::create([
                        'school_id' => $schoolId,
                        'payment_id' => $payment->id,
                        'student_id' => $student->user_id,
                        'fee_structure_instalment_id' => $instalment->id,
                        'amt_paid' => 0.00,
                        'balance' => $finalPayable,
                        'paid' => 0,
                        'year' => $structure->year,
                        'ref_no' => 'PR-' . strtoupper(Str::random(10)),
                        'status' => 'unpaid',
                        'due_date' => $dueDate,
                        'concession_amount' => $concession,
                        'late_fee_amount' => 0.00,
                        'contact_routed_to' => $contact['routed_to'],
                        'contact_recipient_phone' => $contact['phone'],
                        'notification_status' => ($contact['status'] === 'valid') ? 'pending' : 'skipped_no_contact',
                    ]);
                } else {
                    $pr->update([
                        'fee_structure_instalment_id' => $instalment->id,
                        'balance' => max(0.00, $finalPayable - (float) $pr->amt_paid),
                        'due_date' => $dueDate,
                        'contact_routed_to' => $contact['routed_to'],
                        'contact_recipient_phone' => $contact['phone'],
                        'notification_status' => ($contact['status'] === 'valid') ? 'pending' : 'skipped_no_contact',
                    ]);
                }

                $billedCount++;
                $totalBilledAmount += $finalPayable;

                // Dispatch Father-First Notification
                if ($contact['status'] === 'valid') {
                    $notif = WhatsAppNotificationService::queueFeeInstalmentPublishedNotification(
                        $pr,
                        $instalment,
                        $contact,
                        $finalPayable
                    );

                    if ($notif) {
                        $pr->update([
                            'notification_status' => 'sent',
                            'notification_sent_at' => now(),
                        ]);
                        $sentCount++;
                    } else {
                        $pr->update(['notification_status' => 'failed']);
                    }
                } else {
                    $skippedCount++;
                    $exceptions[] = [
                        'student_id' => $student->user_id,
                        'adm_no' => $student->adm_no,
                        'student_name' => $student->user?->name ?? 'Student #' . $student->user_id,
                        'class_name' => $structure->my_class?->name ?? 'N/A',
                        'father_name' => $student->father_name,
                        'father_phone' => $student->father_phone,
                        'mother_name' => $student->mother_name,
                        'mother_phone' => $student->mother_phone,
                        'reason' => $contact['exception_reason'],
                    ];
                }
            }

            return [
                'ok' => true,
                'instalment_id' => $instalment->id,
                'title' => $instalment->title,
                'class_id' => $classId,
                'class_name' => $structure->my_class?->name ?? 'Class',
                'students_billed' => $billedCount,
                'total_billed_amount' => round($totalBilledAmount, 2),
                'notifications_sent' => $sentCount,
                'notifications_skipped' => $skippedCount,
                'exceptions' => $exceptions,
            ];
        });
    }
}
