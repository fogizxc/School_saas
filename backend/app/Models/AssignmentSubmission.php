<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'assignment_id',
        'student_id',
        'school_id',
        'notes',
        'file_path',
        'submitted_at',
        'score',
        'grade',
        'feedback',
        'status',
        'graded_by',
        'graded_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
