<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class Payment extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['title', 'amount', 'my_class_id', 'description', 'year', 'ref_no', 'school_id', 'fee_head', 'due_date', 'late_fee', 'concession_allowed'];

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }
}
