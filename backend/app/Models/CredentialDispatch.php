<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CredentialDispatch extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'credential_dispatches';

    protected $fillable = [
        'school_id',
        'student_record_id',
        'student_id',
        'parent_id',
        'channel',
        'recipient_name',
        'recipient_contact',
        'dispatched_by',
        'status',
        'batch_id',
        'message_preview',
        'error_message',
        'details',
        'dispatched_at',
    ];

    protected $casts = [
        'details' => 'array',
        'dispatched_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function studentUser()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function parentUser()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function dispatchedBy()
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }
}
