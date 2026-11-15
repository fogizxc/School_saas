<?php

namespace App\Models;

use App\User;
use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class WhatsAppNotification extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $table = 'whatsapp_notifications';

    protected $fillable = [
        'school_id',
        'receipt_id',
        'user_id',
        'recipient_phone',
        'recipient_name',
        'template_name',
        'message_body',
        'status',
        'attempts',
        'error_message',
        'sent_at'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function receipt()
    {
        return $this->belongsTo(Receipt::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
