<?php

namespace App;

use App\Models\BloodGroup;
use App\Models\Lga;
use App\Models\Nationality;
use App\Models\StaffRecord;
use App\Models\State;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;

use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use App\Models\School;

class User extends Authenticatable
{
    use HasFactory, Notifiable, BelongsToSchool, SuperAdminDeleteOnly;

    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->code)) {
                $user->code = strtoupper(\Illuminate\Support\Str::random(10));
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'first_name', 'middle_name', 'last_name', 'username', 'email', 'phone', 'phone2', 'dob', 'gender', 'photo', 'address', 'city', 'postal_code', 'bg_id', 'password', 'must_change_password', 'nal_id', 'state_id', 'lga_id', 'code', 'user_type', 'email_verified_at', 'school_id',
        'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_enforced', 'api_token', 'whatsapp_opt_out'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    public function hasTwoFactorEnabled(): bool
    {
        return !is_null($this->two_factor_confirmed_at) && !empty($this->two_factor_secret);
    }

    public function isStaff(): bool
    {
        return in_array($this->user_type, \App\Helpers\Qs::getStaff());
    }

    public function student_record()
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function lga()
    {
        return $this->belongsTo(Lga::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class, 'nal_id');
    }

    public function blood_group()
    {
        return $this->belongsTo(BloodGroup::class, 'bg_id');
    }

    public function staff()
    {
        return $this->hasMany(StaffRecord::class);
    }

    public function staff_record()
    {
        return $this->hasOne(StaffRecord::class);
    }

    public function staff_rec()
    {
        return $this->hasOne(StaffRecord::class);
    }
}
