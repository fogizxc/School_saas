<?php

namespace App\Models;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($school) {
            if (empty($school->slug) && !empty($school->name)) {
                $school->slug = \Illuminate\Support\Str::slug($school->name) . '-' . \Illuminate\Support\Str::random(6);
            }
        });
    }

    protected $fillable = [
        'name',
        'motto',
        'slug',
        'code',
        'affiliation_code',
        'email',
        'website',
        'phone',
        'address',
        'city',
        'state',
        'postal_code',
        'logo',
        'theme_color',
        'favicon',
        'principal_signature',
        'bursar_signature',
        'seal_stamp',
        'watermark_opacity',
        'watermark_text',
        'status',
        'subscription_plan',
        'subscription_status',
        'subscription_expires_at',
        'current_session',
        'razorpay_account_id',
        'bank_name',
        'bank_account_number',
        'bank_ifsc_code',
        'bank_account_name',
        'payment_payout_enabled',
        'whatsapp_enabled',
        'whatsapp_phone_number_id',
        'whatsapp_waba_id',
        'whatsapp_access_token',
        'whatsapp_sender_phone',
        'daily_late_fine',
        'late_fine_enabled',
        'max_late_fine_cap',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'subscription_expires_at' => 'datetime',
        'watermark_opacity' => 'integer',
        'payment_payout_enabled' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'late_fine_enabled' => 'boolean',
        'daily_late_fine' => 'decimal:2',
        'max_late_fine_cap' => 'decimal:2',
    ];

    /**
     * Mutator to automatically encrypt Meta WhatsApp permanent access token at rest.
     */
    public function setWhatsappAccessTokenAttribute($value): void
    {
        $this->attributes['whatsapp_access_token'] = !empty($value) 
            ? \Illuminate\Support\Facades\Crypt::encryptString($value) 
            : null;
    }

    /**
     * Accessor to securely decrypt Meta WhatsApp permanent access token on demand.
     */
    public function getWhatsappAccessTokenAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return $value; // Fallback in case a raw token was directly seeded
        }
    }

    /**
     * Determine if this school has fully configured active Meta WhatsApp Cloud credentials.
     */
    public function isMetaWhatsAppConfigured(): bool
    {
        return (bool) ($this->whatsapp_enabled && !empty($this->whatsapp_phone_number_id) && !empty($this->whatsapp_access_token));
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function my_classes()
    {
        return $this->hasMany(MyClass::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    public function student_records()
    {
        return $this->hasMany(StudentRecord::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function settings()
    {
        return $this->hasMany(Setting::class);
    }

    /**
     * Check if the school is currently active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if the school subscription is valid.
     */
    public function isSubscriptionActive(): bool
    {
        if ($this->subscription_status !== 'active' && $this->subscription_status !== 'trial') {
            return false;
        }

        if ($this->subscription_expires_at && Carbon::now()->greaterThan($this->subscription_expires_at)) {
            return false;
        }

        return true;
    }

    /**
     * Check if the school subscription has lapsed or expired.
     */
    public function isSubscriptionExpired(): bool
    {
        return !$this->isSubscriptionActive();
    }

    /**
     * Get remaining days in subscription.
     */
    public function daysLeftInSubscription(): int
    {
        if (!$this->subscription_expires_at) {
            return 0;
        }

        return (int) Carbon::now()->diffInDays($this->subscription_expires_at, false);
    }

    /**
     * Get formatted plan title.
     */
    public function getPlanNameAttribute(): string
    {
        return ucfirst($this->subscription_plan ?? 'Standard');
    }
}
