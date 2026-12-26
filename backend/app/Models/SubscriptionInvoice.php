<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\User;

class SubscriptionInvoice extends Model
{
    protected $fillable = [
        'school_id', 'invoice_number', 'invoice_type', 'plan', 'amount', 'currency',
        'offline_fee_collected', 'offline_commission_amount',
        'status', 'payment_method', 'transaction_ref', 'gateway_order_id', 'gateway_payment_id',
        'billing_period_start', 'billing_period_end',
        'paid_at', 'renewed_by', 'notes',
    ];

    protected $casts = [
        'billing_period_start' => 'date',
        'billing_period_end'   => 'date',
        'paid_at'              => 'datetime',
        'amount'               => 'decimal:2',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function renewedBy()
    {
        return $this->belongsTo(User::class, 'renewed_by');
    }

    /** Plan pricing map (INR / month) */
    public static function planPrices(): array
    {
        return [
            'starter'    => 2499,
            'standard'   => 4999,
            'growth'     => 4999,
            'premium'    => 6699,
            'mega'       => 8999,
            'ultimate'   => 16999,
            'enterprise' => 16999,
        ];
    }

    /** Student capacity per plan */
    public static function planCapacities(): array
    {
        return [
            'starter'    => 599,
            'standard'   => 999,
            'growth'     => 999,
            'premium'    => 1499,
            'mega'       => 2499,
            'ultimate'   => 4999,
            'enterprise' => 99999,
        ];
    }

    public static function planLabel(string $plan): string
    {
        $labels = [
            'starter'    => 'Starter',
            'standard'   => 'Standard',
            'growth'     => 'Growth',
            'premium'    => 'Premium',
            'mega'       => 'Mega',
            'ultimate'   => 'Ultimate',
            'enterprise' => 'Enterprise',
        ];
        return $labels[$plan] ?? ucfirst($plan);
    }
}
