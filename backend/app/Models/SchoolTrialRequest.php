<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolTrialRequest extends Model
{
    protected $fillable = [
        'school_name',
        'city',
        'state',
        'contact_name',
        'email',
        'phone',
        'student_strength',
        'board',
        'status',
        'notes',
        'reviewed_by',
    ];

    protected $casts = [
        'student_strength' => 'integer',
    ];
}
