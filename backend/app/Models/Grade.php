<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Grade extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'class_type_id', 'mark_from', 'mark_to', 'remark', 'school_id'];
}
