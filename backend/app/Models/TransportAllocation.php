<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class TransportAllocation extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_record_id',
        'transport_route_id',
        'pickup_stop',
        'status',
    ];

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }
}
