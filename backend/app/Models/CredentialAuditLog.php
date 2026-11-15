<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CredentialAuditLog extends Model
{
    use BelongsToSchool;
    protected $fillable = [
        'performed_by', 'target_user_id', 'school_id', 'action',
        'target_user_type', 'target_user_name', 'target_user_email',
        'details', 'ip_address',
    ];

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public static function log(array $data): self
    {
        return self::create(array_merge($data, [
            'ip_address' => request()->ip(),
        ]));
    }
}
