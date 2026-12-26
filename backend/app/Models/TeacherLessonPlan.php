<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class TeacherLessonPlan extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'school_id',
        'teacher_id',
        'week',
        'unit',
        'subject',
        'objectives',
        'activities',
        'materials',
        'status',
        'badge',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
