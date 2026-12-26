<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class GatewayOrder extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $table = 'gateway_orders';

    protected $fillable = [
        'school_id',
        'payment_record_id',
        'user_id',
        'gateway',
        'order_id',
        'payment_id',
        'signature',
        'amount',
        'currency',
        'platform_fee',
        'software_owner_fee',
        'cofounder_fee',
        'school_amount',
        'school_razorpay_account_id',
        'cofounder_razorpay_account_id',
        'gateway_fee_bearer',
        'status',
        'payload'
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function payment_record()
    {
        return $this->belongsTo(PaymentRecord::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
