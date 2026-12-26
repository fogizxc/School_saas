<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Eloquent;

class StudentDailyAttendance extends Eloquent
{
    use BelongsToSchool;

    protected $table = 'student_daily_attendances';

    protected $fillable = [
        'school_id',
        'student_id',
        'student_record_id',
        'attendance_date',
        'status',
        'time_in',
        'time_out',
        'marked_by',
        'remarks',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function student_record()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
