<?php

namespace App\Services\Fees;

use App\Helpers\Qs;
use App\Models\Dorm;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\Models\TransportRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AncillaryFeeSyncService
{
    public const SOURCE_TRANSPORT = 'transport';
    public const SOURCE_HOSTEL = 'hostel';

    public static function syncStudentTransportFee(StudentRecord $student, ?TransportRoute $route, ?string $session = null): ?PaymentRecord
    {
        if (!$route || (float) $route->monthly_fee <= 0) {
            self::closeUnusedServiceRecords($student, self::SOURCE_TRANSPORT, null, $session);
            return null;
        }

        return self::syncServiceFee(
            $student,
            self::SOURCE_TRANSPORT,
            (int) $route->id,
            "Transport Fee ({$route->route_name})",
            (float) $route->monthly_fee,
            $session
        );
    }

    public static function syncStudentHostelFee(StudentRecord $student, ?Dorm $dorm, ?string $session = null): ?PaymentRecord
    {
        if (!$dorm || (float) $dorm->monthly_fee <= 0) {
            self::closeUnusedServiceRecords($student, self::SOURCE_HOSTEL, null, $session);
            return null;
        }

        return self::syncServiceFee(
            $student,
            self::SOURCE_HOSTEL,
            (int) $dorm->id,
            "Hostel Fee ({$dorm->name})",
            (float) $dorm->monthly_fee,
            $session
        );
    }

    public static function syncMasterFeeAmount(int $schoolId, string $sourceType, int $sourceId, string $title, float $monthlyFee): void
    {
        DB::transaction(function () use ($schoolId, $sourceType, $sourceId, $title, $monthlyFee) {
            $payments = Payment::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->get();

            foreach ($payments as $payment) {
                $payment->update([
                    'title'  => $title,
                    'amount' => $monthlyFee,
                ]);

                $records = PaymentRecord::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('payment_id', $payment->id)
                    ->where('paid', false)
                    ->get();

                foreach ($records as $pr) {
                    $newBalance = self::recomputedBalance($pr, $monthlyFee);
                    $pr->update([
                        'balance' => $newBalance,
                        'paid'    => $newBalance <= 0,
                    ]);
                }
            }
        });
    }

    protected static function syncServiceFee(
        StudentRecord $student,
        string $sourceType,
        int $sourceId,
        string $title,
        float $amount,
        ?string $session = null
    ): ?PaymentRecord {
        $schoolId = (int) $student->school_id;
        $studentUserId = (int) $student->user_id;
        if ($schoolId <= 0 || $studentUserId <= 0 || $amount <= 0) {
            return null;
        }

        $activeSession = trim((string) ($session ?: ($student->session ?: Qs::getCurrentSession())));
        if ($activeSession === '') {
            $activeSession = date('Y') . '-' . (date('Y') + 1);
        }

        return DB::transaction(function () use ($schoolId, $student, $studentUserId, $sourceType, $sourceId, $title, $amount, $activeSession) {
            self::closeUnusedServiceRecords($student, $sourceType, $sourceId, $activeSession);

            $payment = Payment::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('year', $activeSession)
                ->first();

            if (!$payment) {
                $payment = Payment::withoutGlobalScopes()->create([
                    'school_id'          => $schoolId,
                    'my_class_id'        => null,
                    'title'              => $title,
                    'amount'             => $amount,
                    'year'               => $activeSession,
                    'fee_head'           => $sourceType,
                    'description'        => 'Auto-generated ' . $sourceType . ' billing head',
                    'concession_allowed' => true,
                    'source_type'        => $sourceType,
                    'source_id'          => $sourceId,
                    'ref_no'             => strtoupper(substr($sourceType, 0, 3)) . '-' . $schoolId . '-' . $sourceId . '-' . Str::random(5),
                ]);
            } else {
                $payment->update([
                    'title'  => $title,
                    'amount' => $amount,
                ]);
            }

            $pr = PaymentRecord::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('student_id', $studentUserId)
                ->where('payment_id', $payment->id)
                ->where('year', $activeSession)
                ->first();

            if (!$pr) {
                $pr = PaymentRecord::withoutGlobalScopes()->create([
                    'school_id'         => $schoolId,
                    'student_id'        => $studentUserId,
                    'payment_id'        => $payment->id,
                    'amt_paid'          => 0,
                    'balance'           => $amount,
                    'paid'              => false,
                    'concession_amount' => 0,
                    'late_fee_amount'   => 0,
                    'status'            => 'pending',
                    'year'              => $activeSession,
                    'source_type'       => $sourceType,
                    'source_id'         => $sourceId,
                    'ref_no'            => 'PR-' . strtoupper(substr($sourceType, 0, 3) . '-' . Str::random(8)),
                ]);
            } else {
                $newBalance = self::recomputedBalance($pr, $amount);
                $pr->update([
                    'balance'     => $newBalance,
                    'paid'        => $newBalance <= 0,
                    'status'      => $newBalance <= 0 ? 'paid' : 'pending',
                    'source_type' => $sourceType,
                    'source_id'   => $sourceId,
                ]);
            }

            return $pr;
        });
    }

    private static function recomputedBalance(PaymentRecord $pr, float $amount): float
    {
        return max(0, round($amount - (float) $pr->amt_paid - (float) $pr->concession_amount + (float) $pr->late_fee_amount, 2));
    }

    protected static function closeUnusedServiceRecords(
        StudentRecord $student,
        string $sourceType,
        ?int $keepSourceId,
        ?string $session = null
    ): void {
        $schoolId = (int) $student->school_id;
        $studentUserId = (int) $student->user_id;
        if ($schoolId <= 0 || $studentUserId <= 0) {
            return;
        }

        $query = PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentUserId)
            ->where('source_type', $sourceType);

        if ($session) {
            $query->where('year', $session);
        }
        if ($keepSourceId !== null) {
            $query->where('source_id', '!=', $keepSourceId);
        }

        $staleRecords = $query->get();
        if ($staleRecords->isEmpty()) {
            return;
        }

        $prIdsWithReceipts = Receipt::withoutGlobalScopes()
            ->whereIn('pr_id', $staleRecords->pluck('id'))
            ->pluck('pr_id')
            ->flip();

        foreach ($staleRecords as $record) {
            $hasReceipts = $prIdsWithReceipts->has($record->id);
            $record->update([
                'balance' => 0,
                'paid'    => true,
                'status'  => ((float) $record->amt_paid <= 0 && !$hasReceipts) ? 'cancelled' : 'settled_closed',
            ]);
        }
    }
}
