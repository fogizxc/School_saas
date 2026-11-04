<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class PrincipalAppointment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'parent_id',
        'parent_name',
        'student_id',
        'student_name',
        'appointment_date',
        'appointment_time',
        'topic',
        'mode',
        'status',
        'notes',
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
