<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class TimetableSubstitution extends Model
{
    use BelongsToSchool;

    protected $table = 'timetable_substitutions';

    protected $fillable = [
        'school_id',
        'substitution_date',
        'time_slot_id',
        'slot_label',
        'my_class_id',
        'section_id',
        'subject_id',
        'absent_teacher_id',
        'substitute_teacher_id',
        'assigned_by',
        'status',
        'notes',
    ];

    public function myClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function absentTeacher()
    {
        return $this->belongsTo(User::class, 'absent_teacher_id');
    }

    public function substituteTeacher()
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
