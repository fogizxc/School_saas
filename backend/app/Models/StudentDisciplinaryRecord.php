<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class StudentDisciplinaryRecord extends Model
{
    use BelongsToSchool;

    protected $table = 'student_disciplinary_records';

    protected $fillable = [
        'school_id',
        'student_id',
        'offense_title',
        'offense_category',
        'severity',
        'description',
        'action_taken',
        'fine_amount',
        'fine_status',
        'incident_date',
        'issued_by',
        'parent_notified',
        'paid_at',
    ];

    public function student()
    {
        return $this->belongsTo(StudentRecord::class, 'student_id');
    }

    public function user()
    {
        return $this->hasOneThrough(User::class, StudentRecord::class, 'id', 'id', 'student_id', 'user_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
