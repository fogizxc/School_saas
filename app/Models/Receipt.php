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

    protected $dates = [
        'verified_at',
    ];

    public function pr()
    {
        return $this->belongsTo(PaymentRecord::class, 'pr_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function audit_logs()
    {
        return $this->hasMany(FeeAuditLog::class, 'receipt_id')->latest();
    }

}
