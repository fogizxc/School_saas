<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use App\User;
use Eloquent;

class Promotion extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = [
        'from_class', 'from_section', 'to_class', 'to_section', 'grad',
        'student_id', 'from_session', 'to_session', 'status', 'school_id',
        'promotion_type', 'grace_reason', 'authorized_by',
        'promotion_code', 'certificate_issued_at'
    ];

    public function authorizer()
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function fc()
    {
        return $this->belongsTo(MyClass::class, 'from_class');
    }

    public function fs()
    {
        return $this->belongsTo(Section::class, 'from_section');
    }

    public function ts()
    {
        return $this->belongsTo(Section::class, 'to_section');
    }

    public function tc()
    {
        return $this->belongsTo(MyClass::class, 'to_class');
    }
}
