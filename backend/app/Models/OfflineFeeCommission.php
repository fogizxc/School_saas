<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OfflineFeeCommission extends Eloquent
{
    use HasFactory, BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'school_id',
        'receipt_id',
        'payment_record_id',
        'receipt_no',
        'offline_amount',
        'commission_rate',
        'commission_amount',
        'billing_month',
        'subscription_invoice_id',
        'status',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'offline_amount'    => 'decimal:2',
        'commission_rate'   => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'paid_at'           => 'datetime',
    ];

    public function receipt()
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }

    public function paymentRecord()
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id');
    }

    public function subscriptionInvoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isAccrued(): bool
    {
        return $this->status === 'accrued';
    }
}
