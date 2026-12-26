<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyCashHandover extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'daily_cash_handovers';

    protected $fillable = [
        'school_id',
        'handover_date',
        'cash_amount',
        'upi_pos_amount',
        'cheque_amount',
        'total_amount',
        'receipts_count',
        'status',
        'handed_over_by',
        'acknowledged_by',
        'acknowledged_at',
        'notes',
    ];

    protected $casts = [
        'handover_date'   => 'date',
        'acknowledged_at' => 'datetime',
        'cash_amount'     => 'decimal:2',
        'upi_pos_amount'  => 'decimal:2',
        'cheque_amount'   => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'receipts_count'  => 'integer',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function handedOverBy()
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function acknowledgedBy()
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function isAcknowledged(): bool
    {
        return $this->status === 'acknowledged';
    }
}
