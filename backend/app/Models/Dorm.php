<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class Dorm extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'description', 'capacity', 'warden_name', 'monthly_fee', 'school_id'];

    protected $casts = [
        'capacity'    => 'integer',
        'monthly_fee' => 'decimal:2',
    ];

    public function students()
    {
        return $this->hasMany(StudentRecord::class, 'dorm_id');
    }
}
