<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class ParentPrincipalInquiry extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'parent_id',
        'parent_name',
        'student_id',
        'student_name',
        'subject',
        'message',
        'internal_notes',
        'reply',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
