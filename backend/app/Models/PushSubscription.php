<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'school_id',
        'endpoint_hash',
        'endpoint',
        'p256dh',
        'auth',
        'user_agent',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
