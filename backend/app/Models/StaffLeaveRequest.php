<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class StaffLeaveRequest extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'teacher_id',
        'teacher_name',
        'leave_type',
        'start_date',
        'end_date',
        'reason',
        'substitute_teacher_id',
        'substitute_teacher_name',
        'status',
        'approved_by',
        'remarks',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function substitute()
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
