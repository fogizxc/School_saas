<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class Receipt extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'receipt_no',
        'pr_id',
        'year',
        'balance',
        'amt_paid',
        'school_id',
        'status',
        'payment_method',
        'transaction_reference',
        'canonical_reference',
        'evidence_file',
        'notes',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'whatsapp_dispatched',
        'whatsapp_sent_at',
        'is_locked',
        'locked_reason',
        'reversal_requested',
        'reversal_request_reason',
        'reversal_requested_by'
    ];

    /**
     * Canonicalize bank / gateway transaction reference against actual banking and provider standards:
     * - Strips leading/trailing whitespace
     * - Strips common prefix noise (e.g., "UTR:", "TXN:", "REF:", "UPI:")
     * - Normalizes Unicode Form C
     * - Strips formatting delimiters (hyphens, spaces, dots, colons)
     * - Uppercases all alphanumeric characters
     */
    public static function canonicalizeReference(?string $ref): ?string
    {
        if ($ref === null) {
            return null;
        }
        $clean = trim($ref);
        if ($clean === '') {
            return null;
        }
        if (class_exists(\Normalizer::class)) {
            $clean = \Normalizer::normalize($clean, \Normalizer::FORM_C) ?: $clean;
        }
        // Strip common prefix noise if entered by user (e.g., "UTR: 12345", "TXN-12345")
        $clean = preg_replace('/^(UTR|TXN|REF|UPI|IMPS|NEFT|RTGS)[\s:\-_.]+/i', '', $clean);
        // Strip all remaining spaces, hyphens, underscores, dots, and colons
        $clean = preg_replace('/[\s\-_.:]+/', '', $clean);
        return $clean !== '' ? mb_strtoupper($clean) : null;
    }

    protected static function booted()
    {
        static::saving(function ($receipt) {
            if (!empty($receipt->transaction_reference)) {
                $receipt->canonical_reference = static::canonicalizeReference($receipt->transaction_reference);
            }
        });

        static::created(function ($receipt) {
            if (
                \App\Services\Fees\OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)
                && (empty($receipt->status) || in_array($receipt->status, ['verified', 'issued'], true))
            ) {
                app(\App\Services\Fees\OfflineFeeBillingService::class)->recordOfflineCommission($receipt);
            }
        });
    }

    public function offline_commission()
    {
        return $this->hasOne(OfflineFeeCommission::class, 'receipt_id');
    }

    protected $casts = [
        'verified_at' => 'datetime',
        'is_locked' => 'boolean',
        'whatsapp_dispatched' => 'boolean',
        'reversal_requested' => 'boolean',
    ];

    public function pr()
    {
        return $this->belongsTo(PaymentRecord::class, 'pr_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getEvidenceUrlAttribute(): ?string
    {
        if (empty($this->evidence_file)) {
            return null;
        }
        if (str_starts_with($this->evidence_file, 'http://') || str_starts_with($this->evidence_file, 'https://')) {
            return $this->evidence_file;
        }
        if (str_starts_with($this->evidence_file, 'private/')) {
            if (\Illuminate\Support\Facades\Route::has('receipt.evidence') && $this->id) {
                return route('receipt.evidence', $this->id);
            }
            return null;
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($this->evidence_file)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($this->evidence_file);
        }
        return asset($this->evidence_file);
    }

    public function audit_logs()
    {
        return $this->hasMany(FeeAuditLog::class, 'receipt_id')->latest();
    }

    public function reversals()
    {
        return $this->hasMany(ReceiptReversal::class, 'receipt_id');
    }

}
