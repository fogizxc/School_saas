<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'school_id',
        'teacher_id',
        'my_class_id',
        'section_id',
        'class_name',
        'subject_name',
        'title',
        'instructions',
        'due_date',
        'points',
        'category',
        'attachment_path',
        'status',
    ];

    protected $casts = [
        'due_date' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class, 'assignment_id');
    }

    public function submissionForStudent($studentId)
    {
        return $this->submissions()->where('student_id', $studentId)->first();
    }
}
