<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class ParentTeacherMessage extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'school_id',
        'parent_id',
        'teacher_id',
        'student_id',
        'recipient_name',
        'subject',
        'message',
        'reply',
        'status',
        'replied_at',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
