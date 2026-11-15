<?php

namespace App\Models;

use App\User;
use Eloquent;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FeeStructureInstalment extends Eloquent
{
    use HasFactory;

    protected $fillable = [
        'class_fee_structure_id',
        'instalment_number',
        'title',
        'recurring_amount',
        'annual_amount',
        'total_amount',
        'status',
        'due_date',
        'grace_period_days',
        'late_fee_daily_amount',
        'published_by',
        'published_at',
        'payment_id',
    ];

    protected $casts = [
        'instalment_number' => 'integer',
        'recurring_amount' => 'decimal:2',
        'annual_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'late_fee_daily_amount' => 'decimal:2',
        'grace_period_days' => 'integer',
        'due_date' => 'date',
        'published_at' => 'datetime',
    ];

    public function structure()
    {
        return $this->belongsTo(ClassFeeStructure::class, 'class_fee_structure_id');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function payment_records()
    {
        return $this->hasMany(PaymentRecord::class, 'fee_structure_instalment_id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
