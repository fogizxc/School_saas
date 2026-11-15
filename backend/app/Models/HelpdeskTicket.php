<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class HelpdeskTicket extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'school_id',
        'user_id',
        'user_type',
        'ticket_no',
        'category',
        'subject',
        'message',
        'priority',
        'status',
        'reply',
        'replied_by',
        'replied_at',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
