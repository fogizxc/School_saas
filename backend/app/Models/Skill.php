<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Skill extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    //protected $fillable = ['name', 'skill_type', 'class_type', 'school_id'];
}
