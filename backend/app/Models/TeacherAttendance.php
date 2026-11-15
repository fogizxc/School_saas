<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class TeacherAttendance extends Model
{
    use BelongsToSchool;

    protected $table = 'teacher_attendances';

    protected $fillable = [
        'school_id',
        'teacher_id',
        'attendance_date',
        'status',
        'arrival_time',
        'remarks',
        'marked_by',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function marker()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
