<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use App\User;
use Eloquent;

class StaffRecord extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['code', 'emp_date', 'user_id', 'school_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
