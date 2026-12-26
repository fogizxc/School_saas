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
        'provider_message_id',
        'recipient_phone',
        'recipient_name',
        'template_name',
        'message_body',
        'status',
        'delivery_status',
        'attempts',
        'error_message',
        'error_code',
        'is_dlq',
        'dlq_reason',
        'sent_at',
        'accepted_at',
        'delivered_at',
        'read_at',
        'failed_at',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'accepted_at'  => 'datetime',
        'delivered_at' => 'datetime',
        'read_at'      => 'datetime',
        'failed_at'    => 'datetime',
        'is_dlq'       => 'boolean',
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
