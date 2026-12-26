<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class MyClass extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'class_type_id', 'pipeline_order', 'next_class_id', 'school_id'];

    public function next_class()
    {
        return $this->belongsTo(MyClass::class, 'next_class_id');
    }

    public function section()
    {
        return $this->hasMany(Section::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function class_type()
    {
        return $this->belongsTo(ClassType::class);
    }

    public function student_record()
    {
        return $this->hasMany(StudentRecord::class);
    }

    public function student_records()
    {
        return $this->hasMany(StudentRecord::class);
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }
}
