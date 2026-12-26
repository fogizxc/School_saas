<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class PlatformCommissionPolicy extends Model
{
    protected $fillable = [
        'commission_rate',
        'has_cofounder_split',
        'software_owner_split_pct',
        'cofounder_split_pct',
        'cofounder_name',
        'cofounder_email',
        'cofounder_razorpay_account_id',
        'configured_by',
        'effective_from',
        'change_reason',
    ];

    protected $casts = [
        'commission_rate'          => 'float',
        'has_cofounder_split'      => 'boolean',
        'software_owner_split_pct' => 'float',
        'cofounder_split_pct'      => 'float',
        'effective_from'           => 'datetime',
    ];

    public function configurator()
    {
        return $this->belongsTo(User::class, 'configured_by');
    }

    /**
     * Get the active authoritative policy.
     */
    public static function getActivePolicy(): self
    {
        $policy = self::latest('id')->first();
        if (!$policy) {
            $policy = self::create([
                'commission_rate'          => 1.00,
                'has_cofounder_split'      => false,
                'software_owner_split_pct' => 100.00,
                'cofounder_split_pct'      => 0.00,
                'change_reason'            => 'Initial canonical platform policy baseline (1.00% Platform Fee).',
            ]);
        }
        return $policy;
    }
}
