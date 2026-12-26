<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class TransportRoute extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'route_name',
        'vehicle_no',
        'driver_name',
        'driver_phone',
        'helper_name',
        'stops',
        'monthly_fee',
        'capacity',
        'is_active',
    ];

    protected $casts = [
        'monthly_fee' => 'decimal:2',
        'capacity'    => 'integer',
        'is_active'   => 'boolean',
    ];

    public function allocations()
    {
        return $this->hasMany(TransportAllocation::class, 'transport_route_id');
    }

    public function activeAllocations()
    {
        return $this->allocations()->where('status', 'active');
    }
}
