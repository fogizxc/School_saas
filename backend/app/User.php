<?php

namespace App;

use App\Helpers\Qs;
use App\Mail\SchoolPasswordResetMail;
use App\Models\BloodGroup;
use App\Models\Lga;
use App\Models\Nationality;
use App\Models\School;
use App\Models\StaffRecord;
use App\Models\State;
use App\Models\StudentRecord;
use App\Services\SchoolMailService;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, BelongsToSchool, SuperAdminDeleteOnly;

    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->code)) {
                $user->code = strtoupper(Str::random(10));
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'username',
        'email',
        'phone',
        'phone2',
        'dob',
        'gender',
        'photo',
        'address',
        'city',
        'postal_code',
        'bg_id',
        'password',
        'initial_password_encrypted',
        'must_change_password',
        'nal_id',
        'state_id',
        'lga_id',
        'code',
        'user_type',
        'status',
        'email_verified_at',
        'school_id',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'two_factor_enforced',
        'api_token',
        'whatsapp_opt_out',
        'whatsapp_unreachable',
        'remember_token'
    ];


    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'initial_password_encrypted',
        'remember_token',
        'api_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Normalize a date-of-birth string into DDMMYYYY (8 digits) for default student login.
     */
    public static function formatDobPassword(?string $rawDob): ?string
    {
        if (empty($rawDob)) {
            return null;
        }

        $clean = trim((string) $rawDob);
        try {
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $clean, $m)) {
                return $m[1] . $m[2] . $m[3];
            }
            return Carbon::parse(str_replace('/', '-', $clean))->format('dmY');
        } catch (Throwable) {
            $digits = preg_replace('/\D+/', '', $clean);
            return strlen($digits) === 8 ? $digits : null;
        }
    }

    /**
     * Store encrypted initial temporary password for first-time credential distribution.
     */
    public function setInitialTempPassword(?string $plainPassword): void
    {
        $this->initial_password_encrypted = !empty($plainPassword)
            ? Crypt::encryptString($plainPassword)
            : null;
    }

    /**
     * Decrypt initial temporary password only if it still matches the active password hash.
     */
    public function resolveInitialTempPassword(): ?string
    {
        if (empty($this->initial_password_encrypted)) {
            return null;
        }

        try {
            $plain = Crypt::decryptString($this->initial_password_encrypted);
            if (!empty($plain) && Hash::check($plain, $this->password)) {
                return $plain;
            }
        } catch (Throwable $e) {
            Log::debug('Initial temp password decryption failed cleanly for user #' . $this->id . ': ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Resolve working initial password for a student (stored initial temp or DOB DDMMYYYY).
     */
    public function resolveStudentPortalPassword(): ?string
    {
        $stored = $this->resolveInitialTempPassword();
        if ($stored !== null) {
            return $stored;
        }

        $dobPass = self::formatDobPassword($this->dob);
        if ($dobPass && Hash::check($dobPass, $this->password)) {
            return $dobPass;
        }

        return null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !is_null($this->two_factor_confirmed_at) && !empty($this->two_factor_secret);
    }

    /**
     * Route password reset emails through the tenant school's BYOK SMTP when configured,
     * falling back cleanly to Laravel's default notification channel otherwise.
     */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->school_id && !empty($this->email)) {
            $school = School::find($this->school_id);
            if ($school && $school->isSmtpConfigured()) {
                SchoolMailService::dispatchMailable(
                    $school,
                    $this->email,
                    new SchoolPasswordResetMail($this, (string) $token, $school)
                );
                return;
            }
        }

        $this->notify(new ResetPassword($token));
    }

    public function isStaff(): bool
    {
        return in_array($this->user_type, Qs::getStaff());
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
