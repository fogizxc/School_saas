<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Dorm extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'description', 'school_id'];
}
