<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class FeeAuditLog extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $table = 'fee_audit_logs';

    protected $fillable = [
        'school_id',
        'user_id',
        'payment_record_id',
        'receipt_id',
        'action',
        'amount',
        'reference',
        'details',
        'ip_address'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payment_record()
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id');
    }

    public function receipt()
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }

    public static function logAction($action, $userId, $studentId = null, $paymentRecordId = null, $receiptId = null, $amount = 0, $metadata = [])
    {
        $ref = is_array($metadata) && isset($metadata['receipt_no']) 
            ? $metadata['receipt_no'] 
            : (is_array($metadata) && isset($metadata['class']) ? $metadata['class'] : 'AUDIT-' . strtoupper(substr(md5(uniqid()), 0, 8)));

        $details = is_array($metadata) 
            ? 'Action: ' . $action . ' | ' . json_encode($metadata) 
            : (string) $metadata;

        return self::create([
            'school_id' => \App\Services\TenantContext::getSchoolId() ?: 1,
            'user_id' => $userId,
            'payment_record_id' => $paymentRecordId,
            'receipt_id' => $receiptId,
            'action' => $action,
            'amount' => $amount,
            'reference' => $ref,
            'details' => $details,
            'ip_address' => request()->ip() ?: '127.0.0.1',
        ]);
    }
}
