<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class StaffSalaryStructure extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'user_id',
        'basic_salary',
        'hra',
        'da',
        'ta',
        'pf_deduction',
        'tds_deduction',
        'bank_account_no',
        'ifsc_code',
        'is_active',
        'annual_paid_leave_quota',
        'esi_deduction',
    ];

    protected $casts = [
        'basic_salary'  => 'decimal:2',
        'hra'           => 'decimal:2',
        'da'            => 'decimal:2',
        'ta'            => 'decimal:2',
        'pf_deduction'  => 'decimal:2',
        'tds_deduction'           => 'decimal:2',
        'esi_deduction'           => 'decimal:2',
        'annual_paid_leave_quota' => 'integer',
        'is_active'               => 'boolean',
    ];

    public function staff()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function allowancesTotal(): float
    {
        return round((float) $this->hra + (float) $this->da + (float) $this->ta, 2);
    }

    public function grossSalary(): float
    {
        return round((float) $this->basic_salary + $this->allowancesTotal(), 2);
    }

    public function monthlyDeductions(): float
    {
        return round((float) $this->pf_deduction + (float) $this->tds_deduction + (float) $this->esi_deduction, 2);
    }
}
