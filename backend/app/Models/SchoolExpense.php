<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolExpense extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'category',
        'title',
        'vendor_name',
        'amount',
        'expense_date',
        'payment_method',
        'reference_no',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function recorder()
    {
        return $this->belongsTo(\App\User::class, 'recorded_by');
    }
}
