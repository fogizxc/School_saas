<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeneficiaryTransfer extends Model
{
    protected $fillable = [
        'subscription_invoice_id',
        'receipt_id',
        'gateway_order_id',
        'beneficiary_type',
        'amount',
        'currency',
        'status',
        'gateway_transfer_id',
        'destination_account_id',
        'failure_reason',
        'settled_at',
        'reversed_at',
    ];

    protected $casts = [
        'amount'      => 'float',
        'settled_at'  => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function subscriptionInvoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class);
    }

    public function receipt()
    {
        return $this->belongsTo(Receipt::class);
    }
}
