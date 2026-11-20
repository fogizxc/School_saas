<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class ReceiptReversal extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'receipt_id',
        'reversed_by',
        'reversal_type',
        'original_amount',
        'refunded_amount',
        'commission_reversed_amount',
        'gateway_refund_id',
        'status',
        'reason',
    ];

    protected $casts = [
        'original_amount'            => 'float',
        'refunded_amount'            => 'float',
        'commission_reversed_amount' => 'float',
    ];

    public function receipt()
    {
        return $this->belongsTo(Receipt::class);
    }

    public function reversedBy()
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
