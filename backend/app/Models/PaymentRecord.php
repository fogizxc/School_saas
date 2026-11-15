<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class PaymentRecord extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'student_id',
        'payment_id',
        'amt_paid',
        'year',
        'paid',
        'balance',
        'ref_no',
        'school_id',
        'concession_amount',
        'late_fee_amount',
        'status',
        'due_date',
        'exam_cleared',
        'exam_cleared_by',
        'concession_status',
        'concession_reason',
        'concession_approved_by',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function receipt()
    {
        return $this->hasMany(Receipt::class, 'pr_id');
    }

    public function audit_logs()
    {
        return $this->hasMany(FeeAuditLog::class, 'payment_record_id')->latest();
    }

    public function getTotalPayableAttribute()
    {
        $base = $this->payment ? (float) $this->payment->amount : 0;
        return max(0, $base - (float) $this->concession_amount + (float) $this->late_fee_amount);
    }
}
