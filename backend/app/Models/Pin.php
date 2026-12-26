<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use App\User;
use Eloquent;

class Pin extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['code', 'user_id', 'student_id', 'times_used', 'used', 'school_id'];

    protected $casts = [
        'used'       => 'boolean',
        'times_used' => 'integer',
    ];

    public function user($foreign = NULL)
    {
        return $this->belongsTo(User::class, $foreign);
    }

    public function student()
    {
        return $this->user('student_id');
    }

}
