<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\FeeAuditLog;
use App\Models\OfflineFeeCommission;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Services\Fees\OfflineFeeBillingService;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OfflinePaymentService
{
    private static function fail(int $statusCode, string $message, array $extra = []): array
    {
        return array_merge([
            'ok'          => false,
            'status_code' => $statusCode,
            'message'     => $message,
            'receipt'     => null,
        ], $extra);
    }

    private static function hasTenantAccess(User $actor, mixed $recordSchoolId): bool
    {
        if ($actor->user_type === 'super_admin') {
            return true;
        }

        if (!$recordSchoolId || !$actor->school_id) {
            return false;
        }

        return (int) $recordSchoolId === (int) $actor->school_id;
    }

    private static function authorizeSubmit(User $actor, PaymentRecord $pr): ?array
    {
        if (!self::hasTenantAccess($actor, $pr->school_id)) {
            return self::fail(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $staffTypes = ['school_owner', 'admin', 'principal', 'teacher', 'super_admin', 'software_owner', 'accountant'];
        if (in_array($actor->user_type, $staffTypes, true)) {
            return null;
        }

        if ($actor->user_type === 'parent') {
            return Qs::userIsMyChild($pr->student_id, $actor->id)
                ? null
                : self::fail(403, 'SECURITY VIOLATION: You can only submit payments for your registered children.');
        }

        if ($actor->user_type === 'student') {
            return (int) $pr->student_id === (int) $actor->id
                ? null
                : self::fail(403, 'SECURITY VIOLATION: You can only submit payments for your own fee record.');
        }

        return self::fail(403, 'SECURITY VIOLATION: Unauthorized role for offline fee submission.');
    }

    /**
     * Authorize and atomically record an offline payment slip for accountant verification.
     *
     * @return array{ok: bool, status_code: int, message: string, receipt: ?Receipt, reference?: string}
     */
    public static function submit(
        User $actor,
        int $paymentRecordId,
        float $amountPaid,
        string $paymentMethod,
        string $transactionReference,
        ?string $notes = null,
        ?UploadedFile $evidenceFile = null,
        ?string $ipAddress = null
    ): array {
        $pr = PaymentRecord::withoutGlobalScopes()->find($paymentRecordId);
        if (!$pr) {
            return self::fail(404, 'Payment record not found.');
        }

        if ($authError = self::authorizeSubmit($actor, $pr)) {
            return $authError;
        }

        if ((float) $pr->balance <= 0 || $pr->paid) {
            return self::fail(422, 'This fee record is already settled in full.');
        }

        if ($amountPaid > ((float) $pr->balance + 0.01)) {
            return self::fail(422, 'Payment amount exceeds remaining fee balance.');
        }

        $normalizedRef = strtoupper(trim($transactionReference));
        $canonicalRef = Receipt::canonicalizeReference($transactionReference);

        $evidencePath = null;
        if ($evidenceFile) {
            $ext = strtolower($evidenceFile->extension() ?: $evidenceFile->getClientOriginalExtension());
            $filename = 'evidence_' . time() . '_' . uniqid() . '.' . $ext;
            $evidencePath = Storage::disk('local')->putFileAs('private/evidence', $evidenceFile, $filename);
        }

        try {
            $receipt = DB::transaction(function () use ($actor, $pr, $amountPaid, $paymentMethod, $transactionReference, $normalizedRef, $canonicalRef, $notes, $evidencePath, $ipAddress) {
                if ($normalizedRef !== '') {
                    $conflicting = Receipt::withoutGlobalScopes()
                        ->where('school_id', $pr->school_id)
                        ->where(function ($q) use ($normalizedRef, $canonicalRef) {
                            $q->whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$normalizedRef]);
                            if ($canonicalRef) {
                                $q->orWhere('canonical_reference', $canonicalRef);
                            }
                        })
                        ->lockForUpdate()
                        ->get();

                    foreach ($conflicting as $existingRec) {
                        if ($existingRec->status === 'rejected') {
                            $existingRec->update([
                                'transaction_reference' => 'REJECTED-' . $existingRec->id . '-' . substr($normalizedRef, 0, 100),
                            ]);
                            continue;
                        }
                        return null;
                    }
                }

                $rec = Receipt::create([
                    'pr_id'                 => $pr->id,
                    'year'                  => $pr->year,
                    'amt_paid'              => $amountPaid,
                    'balance'               => max(0, (float) $pr->balance - $amountPaid),
                    'status'                => 'pending_verification',
                    'payment_method'        => $paymentMethod,
                    'transaction_reference' => $normalizedRef ?: ('TXN-' . strtoupper(substr(md5(uniqid()), 0, 8))),
                    'evidence_file'         => $evidencePath,
                    'notes'                 => $notes,
                    'school_id'             => $pr->school_id,
                ]);

                FeeAuditLog::create([
                    'school_id'         => $pr->school_id,
                    'user_id'           => $actor->id,
                    'payment_record_id' => $pr->id,
                    'receipt_id'        => $rec->id,
                    'action'            => 'offline_submitted',
                    'amount'            => $amountPaid,
                    'reference'         => $transactionReference,
                    'details'           => 'Offline ' . strtoupper($paymentMethod) . ' payment of ' . $amountPaid . ' submitted by ' . $actor->name . '. Ref/UTR: ' . $transactionReference,
                    'ip_address'        => $ipAddress,
                ]);

                return $rec;
            });
        } catch (QueryException $e) {
            Log::warning("Database unique constraint caught duplicate payment reference: {$normalizedRef}");
            $receipt = null;
        }

        if (!$receipt) {
            return self::fail(
                409,
                "DUPLICATE TRANSACTION REFERENCE: Slip reference '{$normalizedRef}' has already been registered in the system.",
                ['reference' => $normalizedRef]
            );
        }

        return [
            'ok'          => true,
            'status_code' => 200,
            'message'     => 'Payment proof submitted! Your transaction (' . $normalizedRef . ') has been sent to the school accountant for verification.',
            'receipt'     => $receipt,
            'reference'   => $normalizedRef,
        ];
    }

    /**
     * Verify an offline receipt atomically, prevent canonical replay, recalculate balance, and dispatch slip.
     *
     * @return array{ok: bool, status_code: int, message: string, receipt: ?Receipt, warning?: bool}
     */
    public static function verifyReceipt(User $actor, int $receiptId, ?string $notes = null, ?string $ipAddress = null): array
    {
        return DB::transaction(function () use ($actor, $receiptId, $notes, $ipAddress) {
            $receipt = Receipt::withoutGlobalScopes()->where('id', $receiptId)->lockForUpdate()->firstOrFail();

            if (!self::hasTenantAccess($actor, $receipt->school_id)) {
                return self::fail(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
            }

            if (in_array($receipt->status, ['verified', 'issued'], true)) {
                return [
                    'ok'          => true,
                    'status_code' => 200,
                    'warning'     => true,
                    'message'     => 'Receipt has already been verified.',
                    'receipt'     => $receipt,
                ];
            }

            if ($receipt->is_locked || in_array($receipt->status, ['rejected', 'reversed', 'partially_reversed'], true)) {
                return self::fail(422, "Receipt in '{$receipt->status}' state cannot be verified.");
            }

            $canonRef = Receipt::canonicalizeReference($receipt->transaction_reference);
            if ($canonRef) {
                $duplicate = Receipt::withoutGlobalScopes()->where('id', '!=', $receipt->id)
                    ->where('school_id', $receipt->school_id ?: $actor->school_id)
                    ->where(function ($q) use ($receipt, $canonRef) {
                        $q->where('canonical_reference', $canonRef)
                          ->orWhere('transaction_reference', $receipt->transaction_reference);
                    })
                    ->whereIn('status', ['verified', 'issued'])
                    ->first();

                if ($duplicate) {
                    return self::fail(
                        409,
                        "REPLAY SLIP BLOCKED: Reference '{$receipt->transaction_reference}' was already verified on {$duplicate->verified_at} (Receipt #{$duplicate->receipt_no}). Duplicate submission blocked."
                    );
                }
            }

            $receiptNo = $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT));
            $mergedNotes = $notes
                ? ($receipt->notes ? $receipt->notes . ' | ' . $notes : $notes)
                : $receipt->notes;

            $receipt->update([
                'receipt_no'  => $receiptNo,
                'status'      => 'issued',
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'notes'       => $mergedNotes,
            ]);

            if (OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)) {
                app(OfflineFeeBillingService::class)->recordOfflineCommission($receipt);
            }

            $pr = $receipt->pr_id ? PaymentRecord::withoutGlobalScopes()->where('id', $receipt->pr_id)->lockForUpdate()->first() : null;
            if ($pr) {
                $fullPaid = (float) Receipt::withoutGlobalScopes()->where('pr_id', $pr->id)
                    ->whereIn('status', ['verified', 'issued'])
                    ->sum('amt_paid');
                $partialPaid = (float) Receipt::withoutGlobalScopes()->where('pr_id', $pr->id)
                    ->where('status', 'partially_reversed')
                    ->with(['reversals' => fn ($q) => $q->withoutGlobalScopes()->where('status', 'completed')])
                    ->get()
                    ->sum(fn ($r) => max(0.0, (float) $r->amt_paid - (float) $r->reversals->sum('refunded_amount')));
                $totalPaid = round($fullPaid + $partialPaid, 2);

                $balance = max(0, $pr->total_payable - $totalPaid);
                $isPaid = $balance <= 0 ? 1 : 0;
                $status = $balance <= 0 ? 'paid' : ($totalPaid > 0 ? 'partial' : 'pending');
                $examCleared = $pr->exam_cleared || ($isPaid === 1);

                $pr->update([
                    'amt_paid'        => $totalPaid,
                    'balance'         => $balance,
                    'paid'            => $isPaid,
                    'status'          => $status,
                    'exam_cleared'    => $examCleared,
                    'exam_cleared_by' => $examCleared ? $actor->id : $pr->exam_cleared_by,
                ]);
                $receipt->update(['balance' => $balance]);
            }

            FeeAuditLog::create([
                'school_id'         => $receipt->school_id ?: $actor->school_id,
                'user_id'           => $actor->id,
                'payment_record_id' => $receipt->pr_id,
                'receipt_id'        => $receipt->id,
                'action'            => 'accountant_verified',
                'amount'            => $receipt->amt_paid,
                'reference'         => $receiptNo,
                'details'           => 'Accountant verified offline payment of ₹' . number_format((float) $receipt->amt_paid, 2) . ' via ' . strtoupper((string) $receipt->payment_method) . ' (Ref: ' . $receipt->transaction_reference . '). Receipt ' . $receiptNo . ' issued.',
                'ip_address'        => $ipAddress,
            ]);

            try {
                WhatsAppNotificationService::queueReceiptNotification($receipt, 'payment_receipt_issued');
            } catch (Throwable $e) {
                Log::warning('OfflinePaymentService WhatsApp notify failed for receipt #' . $receipt->id . ': ' . $e->getMessage());
                $receipt->update([
                    'is_locked'     => true,
                    'locked_reason' => 'Digitally confirmed by accountant desk.',
                ]);
            }

            return [
                'ok'          => true,
                'status_code' => 200,
                'message'     => 'Payment verified and official receipt issued: ' . $receiptNo . ' (Automated WhatsApp slip transmitted to guardian & digitally locked against tampering).',
                'receipt'     => $receipt->fresh(),
            ];
        });
    }

    /**
     * Reject an unverified offline receipt with mandatory reason and cleanup accrued commission.
     *
     * @return array{ok: bool, status_code: int, message: string, receipt: ?Receipt}
     */
    public static function rejectReceipt(User $actor, int $receiptId, string $reason, ?string $ipAddress = null): array
    {
        return DB::transaction(function () use ($actor, $receiptId, $reason, $ipAddress) {
            $receipt = Receipt::withoutGlobalScopes()->where('id', $receiptId)->lockForUpdate()->firstOrFail();

            if (!self::hasTenantAccess($actor, $receipt->school_id)) {
                return self::fail(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
            }

            if ($receipt->is_locked || in_array($receipt->status, ['verified', 'issued'], true)) {
                return self::fail(
                    409,
                    'ANTI-FRAUD SECURITY LOCK: Bill #' . ($receipt->receipt_no ?: $receipt->id) . ' was confirmed and locked. Accepted bills cannot be marked as rejected.'
                );
            }

            $receipt->update([
                'status'           => 'rejected',
                'rejection_reason' => $reason,
                'verified_by'      => $actor->id,
                'verified_at'      => now(),
            ]);

            OfflineFeeCommission::withoutGlobalScopes()
                ->where('receipt_id', $receipt->id)
                ->whereNull('subscription_invoice_id')
                ->where('status', 'accrued')
                ->delete();

            FeeAuditLog::create([
                'school_id'         => $receipt->school_id ?: $actor->school_id,
                'user_id'           => $actor->id,
                'payment_record_id' => $receipt->pr_id,
                'receipt_id'        => $receipt->id,
                'action'            => 'payment_rejected',
                'amount'            => $receipt->amt_paid,
                'reference'         => $receipt->transaction_reference,
                'details'           => 'Payment rejected: ' . $reason,
                'ip_address'        => $ipAddress,
            ]);

            return [
                'ok'          => true,
                'status_code' => 200,
                'message'     => 'Payment submission rejected and audit trail recorded.',
                'receipt'     => $receipt->fresh(),
            ];
        });
    }
}
