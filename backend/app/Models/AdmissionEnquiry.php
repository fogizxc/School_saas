<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class AdmissionEnquiry extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_name',
        'parent_name',
        'phone',
        'email',
        'class_applied',
        'previous_school',
        'source',
        'follow_up_date',
        'status',
        'notes',
        'handled_by',
        'converted_student_id',
    ];

    protected $casts = [
        'follow_up_date' => 'date',
    ];

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function convertedStudent()
    {
        return $this->belongsTo(StudentRecord::class, 'converted_student_id');
    }
}
