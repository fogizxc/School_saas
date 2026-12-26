<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class Payment extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['title', 'amount', 'my_class_id', 'description', 'year', 'ref_no', 'school_id', 'fee_head', 'due_date', 'late_fee', 'concession_allowed', 'source_type', 'source_id'];

    protected $casts = [
        'concession_allowed' => 'boolean',
        'amount' => 'decimal:2',
        'late_fee' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($payment) {
            if (empty($payment->ref_no)) {
                $payment->ref_no = 'PAY-' . strtoupper(\Illuminate\Support\Str::random(10));
            }
        });
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }
}
