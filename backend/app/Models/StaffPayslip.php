<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class StaffPayslip extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'user_id',
        'month_year',
        'payslip_no',
        'working_days',
        'absent_days',
        'basic_salary',
        'allowances',
        'deductions',
        'net_salary',
        'payment_status',
        'payment_mode',
        'paid_at',
        'generated_by',
        'paid_leave_days_used',
        'unpaid_absent_days',
    ];

    protected $casts = [
        'working_days'         => 'integer',
        'absent_days'          => 'integer',
        'paid_leave_days_used' => 'integer',
        'unpaid_absent_days'   => 'integer',
        'basic_salary' => 'decimal:2',
        'allowances'   => 'decimal:2',
        'deductions'   => 'decimal:2',
        'net_salary'   => 'decimal:2',
        'paid_at'      => 'datetime',
    ];

    public function staff()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
