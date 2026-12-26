<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class SyllabusTracker extends Model
{
    use BelongsToSchool;

    protected $table = 'syllabus_trackers';

    protected $fillable = [
        'school_id',
        'my_class_id',
        'subject_id',
        'teacher_id',
        'total_units',
        'completed_units',
        'completion_percent',
        'term',
        'status',
        'principal_feedback',
    ];

    public function myClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
