<?php

namespace App\Services\Fees;

use App\Models\ClassFeeStructure;
use App\Models\FeeStructureInstalment;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Services\WhatsAppNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BursarFeePublishingService
{
    public function __construct(protected ParentContactResolutionService $contactResolver)
    {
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
                throw new InvalidArgumentException('Cannot publish an instalment for an unpublished or draft fee structure.');
            }

            $schoolId = $structure->school_id;
            $classId = $structure->my_class_id;
            $dueDate = (string) ($params['due_date'] ?? $instalment->due_date?->toDateString() ?? now()->addDays(14)->toDateString());
            $graceDays = isset($params['grace_period_days']) ? (int) $params['grace_period_days'] : $instalment->grace_period_days;
            $lateFeeDaily = isset($params['late_fee_daily_amount']) ? (float) $params['late_fee_daily_amount'] : ($instalment->late_fee_daily_amount ?: 100.00);

            $instalment->forceFill([
                'status' => 'published',
                'due_date' => $dueDate,
                'grace_period_days' => $graceDays,
                'late_fee_daily_amount' => $lateFeeDaily,
                'published_by' => $bursarUserId,
                'published_at' => now(),
            ]);

            $payment = $this->syncClassPayment($structure, $instalment, $dueDate, $lateFeeDaily);
            $instalment->payment_id = $payment->id;
            $instalment->save();

            $structureItems = $structure->items()->with('component')->get();
            $transportItem = $structureItems->first(fn ($i) => $i->component && ($i->component->category === 'transport' || $i->applicable_condition === 'transport_required'));
            $hostelItem = $structureItems->first(fn ($i) => $i->component && ($i->component->category === 'hostel' || $i->applicable_condition === 'hostel_required'));
            $admissionItem = $structureItems->first(fn ($i) => $i->component && ($i->billing_type === 'admission_only' || $i->applicable_condition === 'new_admission'));

            $students = StudentRecord::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('my_class_id', $classId)
                ->where('grad', 0)
                ->where(function ($q) {
                    $q->whereNull('student_status')
                        ->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
                })
                ->with(['user', 'my_parent'])
                ->get();

            $existingRecords = $students->isNotEmpty()
                ? PaymentRecord::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('payment_id', $payment->id)
                    ->whereIn('student_id', $students->pluck('user_id')->filter()->unique())
                    ->get()
                    ->keyBy('student_id')
                : collect();

            $billedCount = 0;
            $totalBilledAmount = 0.00;
            $sentCount = 0;
            $skippedCount = 0;
            $exceptions = [];

            foreach ($students as $student) {
                $studentPayable = $this->computeStudentPayable($instalment, $student, $transportItem, $hostelItem, $admissionItem);
                $pr = $existingRecords->get($student->user_id);
                $concession = $pr ? (float) $pr->concession_amount : 0.00;
                $finalPayable = max(0.00, $studentPayable - $concession);
                $contact = $this->contactResolver->resolveContact($student);

                $pr = $this->upsertStudentPaymentRecord($pr, $structure, $payment, $instalment, $student, $dueDate, $finalPayable, $concession, $contact);
                if ($student->user_id) {
                    $existingRecords->put($student->user_id, $pr);
                }

                $billedCount++;
                $totalBilledAmount += $finalPayable;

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

    private function syncClassPayment(ClassFeeStructure $structure, FeeStructureInstalment $instalment, string $dueDate, float $lateFeeDaily): Payment
    {
        $schoolId = $structure->school_id;
        $classId = $structure->my_class_id;

        $payment = Payment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('my_class_id', $classId)
            ->where('year', $structure->year)
            ->where('fee_head', $instalment->title)
            ->first();

        $amount = (int) round((float) $instalment->total_amount);

        if (!$payment) {
            return Payment::create([
                'school_id' => $schoolId,
                'title' => "{$instalment->title} Fee - " . ($structure->my_class->name ?? "Class {$classId}"),
                'amount' => $amount,
                'my_class_id' => $classId,
                'description' => "Official {$instalment->title} fee payable for academic session {$structure->year}",
                'year' => $structure->year,
                'ref_no' => 'PAY-' . strtoupper(Str::random(10)),
                'fee_head' => $instalment->title,
                'due_date' => $dueDate,
                'late_fee' => $lateFeeDaily,
                'concession_allowed' => 1,
            ]);
        }

        $payment->update([
            'amount' => $amount,
            'due_date' => $dueDate,
            'late_fee' => $lateFeeDaily,
        ]);

        return $payment;
    }

    private function computeStudentPayable(
        FeeStructureInstalment $instalment,
        StudentRecord $student,
        mixed $transportItem,
        mixed $hostelItem,
        mixed $admissionItem
    ): float {
        $payable = (float) $instalment->total_amount;

        if ($student->transport_required && $transportItem && $transportItem->is_included) {
            $payable += (float) $transportItem->term_1_amount;
        }

        if ($student->hostel_required && $hostelItem && $hostelItem->is_included) {
            $payable += (float) $hostelItem->term_1_amount;
        }

        if ($instalment->instalment_number === 1 && $student->student_status === 'new_admission' && $admissionItem && $admissionItem->is_included) {
            $payable += (float) $admissionItem->term_1_amount;
        }

        return $payable;
    }

    private function upsertStudentPaymentRecord(
        ?PaymentRecord $pr,
        ClassFeeStructure $structure,
        Payment $payment,
        FeeStructureInstalment $instalment,
        StudentRecord $student,
        string $dueDate,
        float $finalPayable,
        float $concession,
        array $contact
    ): PaymentRecord {
        $notificationStatus = ($contact['status'] === 'valid') ? 'pending' : 'skipped_no_contact';

        if (!$pr) {
            return PaymentRecord::create([
                'school_id' => $structure->school_id,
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
                'notification_status' => $notificationStatus,
            ]);
        }

        $updatedBalance = max(0.00, $finalPayable - (float) $pr->amt_paid);
        $isPaidNow = $updatedBalance <= 0.009;
        $pr->update([
            'fee_structure_instalment_id' => $instalment->id,
            'balance' => $updatedBalance,
            'paid' => $isPaidNow ? 1 : 0,
            'status' => $isPaidNow ? 'paid' : ((float) $pr->amt_paid > 0 ? 'partial' : 'unpaid'),
            'due_date' => $dueDate,
            'contact_routed_to' => $contact['routed_to'],
            'contact_recipient_phone' => $contact['phone'],
            'notification_status' => $notificationStatus,
        ]);

        return $pr;
    }
}
