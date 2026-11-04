<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Exam extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'term', 'year', 'school_id'];
}
