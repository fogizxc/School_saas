<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Eloquent;

class TimeTableRecord extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['name', 'my_class_id', 'exam_id', 'year', 'school_id'];

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function tt_entries()
    {
        return $this->hasMany(TimeTable::class, 'ttr_id');
    }

    public function time_slots()
    {
        return $this->hasMany(TimeSlot::class, 'ttr_id');
    }
}
