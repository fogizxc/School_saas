<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class PtmSlot extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'teacher_id',
        'parent_id',
        'student_record_id',
        'meeting_date',
        'start_time',
        'end_time',
        'mode',
        'status',
        'meeting_link',
        'notes',
    ];

    protected $casts = [
        'meeting_date' => 'date',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }
}
