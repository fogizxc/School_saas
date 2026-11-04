<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class PrincipalHonor extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'student_name',
        'class_name',
        'awarded_by',
        'title',
        'category',
        'term',
        'session',
        'citation',
        'badge_color',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function awarder()
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }
}
