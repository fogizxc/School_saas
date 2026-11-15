<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class ApiDeviceToken extends Model
{
    protected $fillable = [
        'user_id',
        'device_name',
        'token_hash',
        'last_used_at',
        'expires_at',
    ];

    protected $dates = [
        'last_used_at',
        'expires_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
