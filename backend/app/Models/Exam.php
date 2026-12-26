<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Exam extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'name', 'category', 'is_final', 'assessment_weight', 'theory_weight',
        'pass_percentage', 'term', 'year', 'school_id'
    ];

    protected $casts = [
        'is_final' => 'boolean',
    ];
}
