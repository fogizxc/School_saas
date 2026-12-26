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
        'reminder_stage_0_sent_at',
        'reminder_stage_3_sent_at',
        'reminder_stage_7_sent_at',
        'reminder_stage_9_sent_at',
        'fee_structure_instalment_id',
        'contact_routed_to',
        'contact_recipient_phone',
        'notification_status',
        'notification_sent_at',
        'source_type',
        'source_id',
    ];

    protected $casts = [
        'due_date' => 'date',
        'notification_sent_at' => 'datetime',
        'reminder_stage_0_sent_at' => 'datetime',
        'reminder_stage_3_sent_at' => 'datetime',
        'reminder_stage_7_sent_at' => 'datetime',
        'reminder_stage_9_sent_at' => 'datetime',
        'amt_paid' => 'decimal:2',
        'balance' => 'decimal:2',
        'concession_amount' => 'decimal:2',
        'late_fee_amount' => 'decimal:2',
        'paid' => 'boolean',
        'exam_cleared' => 'boolean',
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

    public function getBasePayableAmount(): float
    {
        if ($this->fee_structure_instalment_id && $this->fee_structure_instalment) {
            $instalment = $this->fee_structure_instalment;
            $structure = $instalment->structure;
            $base = (float) $instalment->total_amount;
            if ($structure) {
                $sr = $this->student?->student_record;
                if ($sr) {
                    $items = $structure->items;
                    $transportItem = $items->first(fn($i) => $i->component && ($i->component->category === 'transport' || $i->applicable_condition === 'transport_required'));
                    $hostelItem = $items->first(fn($i) => $i->component && ($i->component->category === 'hostel' || $i->applicable_condition === 'hostel_required'));
                    $admissionItem = $items->first(fn($i) => $i->component && ($i->billing_type === 'admission_only' || $i->applicable_condition === 'new_admission'));

                    if ($sr->transport_required && $transportItem && $transportItem->is_included) {
                        $base += (float) $transportItem->term_1_amount;
                    }
                    if ($sr->hostel_required && $hostelItem && $hostelItem->is_included) {
                        $base += (float) $hostelItem->term_1_amount;
                    }
                    if ($instalment->instalment_number === 1 && $sr->student_status === 'new_admission' && $admissionItem && $admissionItem->is_included) {
                        $base += (float) $admissionItem->term_1_amount;
                    }
                }
            }
            return $base;
        }

        $payment = $this->payment ?: ($this->payment_id ? Payment::withoutGlobalScopes()->find($this->payment_id) : null);

        if ($payment && $payment->title === 'Outstanding Arrears (B/F)' && (float) $payment->amount <= 0) {
            return (float) ($this->amt_paid + $this->balance);
        }

        return $payment ? (float) $payment->amount : 0.0;
    }

    public function getTotalPayableAttribute()
    {
        $base = $this->getBasePayableAmount();
        $approvedConcession = (($this->concession_status ?? 'approved') === 'approved') ? (float) $this->concession_amount : 0.0;
        return max(0, $base - $approvedConcession + (float) $this->late_fee_amount);
    }

    public function fee_structure_instalment()
    {
        return $this->belongsTo(FeeStructureInstalment::class, 'fee_structure_instalment_id');
    }

    /**
     * Recalculate remaining balance and payment status dynamically based on base fee, concessions, and late fines.
     */
    public function recalculateBalance(): float
    {
        $payable = $this->total_payable;
        $this->balance = max(0, $payable - (float) $this->amt_paid);
        $this->paid = $this->balance <= 0.0001;
        $this->status = $this->paid ? 'paid' : (($this->amt_paid > 0) ? 'partial' : 'unpaid');
        return (float) $this->balance;
    }
}
