<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class VisitorLog extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'visitor_name',
        'phone',
        'purpose',
        'visiting_person',
        'id_proof',
        'pass_code',
        'checked_in_at',
        'checked_out_at',
        'logged_by',
    ];

    protected $casts = [
        'checked_in_at'  => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function logger()
    {
        return $this->belongsTo(User::class, 'logged_by');
    }
}
