<?php

namespace App\Models;

use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

class School extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($school) {
            if (empty($school->slug) && !empty($school->name)) {
                $school->slug = Str::slug($school->name) . '-' . Str::random(6);
            }
        });

        static::saved(fn () => TenantContext::clearCachedSchool());
        static::deleted(fn () => TenantContext::clearCachedSchool());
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
        'timezone',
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
        'email_enabled',
        'smtp_provider',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_email',
        'smtp_app_password',
        'smtp_from_name',
        'daily_late_fine',
        'late_fine_enabled',
        'max_late_fine_cap',
        'settings',
    ];

    protected $hidden = [
        'whatsapp_access_token',
        'smtp_app_password',
    ];

    protected $casts = [
        'settings' => 'array',
        'subscription_expires_at' => 'datetime',
        'watermark_opacity' => 'integer',
        'payment_payout_enabled' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'email_enabled' => 'boolean',
        'smtp_port' => 'integer',
        'late_fine_enabled' => 'boolean',
        'daily_late_fine' => 'decimal:2',
        'max_late_fine_cap' => 'decimal:2',
    ];

    private function encryptSecret(mixed $value): ?string
    {
        return !empty($value) ? Crypt::encryptString((string) $value) : null;
    }

    private function decryptSecret(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (Throwable) {
            // Fallback in case a plaintext token was directly seeded.
            return (string) $value;
        }
    }

    /**
     * Mutator to automatically encrypt Meta WhatsApp permanent access token at rest.
     */
    public function setWhatsappAccessTokenAttribute($value): void
    {
        $this->attributes['whatsapp_access_token'] = $this->encryptSecret($value);
    }

    /**
     * Accessor to securely decrypt Meta WhatsApp permanent access token on demand.
     */
    public function getWhatsappAccessTokenAttribute($value): ?string
    {
        return $this->decryptSecret($value);
    }

    /**
     * Determine if this school has fully configured active Meta WhatsApp Cloud credentials.
     */
    public function isMetaWhatsAppConfigured(): bool
    {
        return (bool) ($this->whatsapp_enabled && !empty($this->whatsapp_phone_number_id) && !empty($this->whatsapp_access_token));
    }

    /**
     * Mutator to automatically encrypt School SMTP App Password at rest.
     */
    public function setSmtpAppPasswordAttribute($value): void
    {
        $this->attributes['smtp_app_password'] = $this->encryptSecret($value);
    }

    /**
     * Accessor to securely decrypt School SMTP App Password on demand.
     */
    public function getSmtpAppPasswordAttribute($value): ?string
    {
        return $this->decryptSecret($value);
    }

    /**
     * Determine if this school has configured its own SMTP email + app password.
     */
    public function isSmtpConfigured(): bool
    {
        return (bool) ($this->email_enabled && !empty($this->smtp_email) && !empty($this->smtp_app_password));
    }

    /**
     * Resolve complete SMTP transport settings, inferring common providers automatically
     * so schools only have to enter their email and app password.
     */
    public function getResolvedSmtpSettings(): array
    {
        $email = trim((string) $this->smtp_email);
        $provider = strtolower(trim((string) ($this->smtp_provider ?: '')));
        $domain = str_contains($email, '@') ? strtolower(explode('@', $email)[1] ?? '') : '';

        $presets = [
            'gmail'   => ['host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls'],
            'outlook' => ['host' => 'smtp.office365.com', 'port' => 587, 'encryption' => 'tls'],
            'zoho'    => ['host' => 'smtp.zoho.in', 'port' => 587, 'encryption' => 'tls'],
            'yahoo'   => ['host' => 'smtp.mail.yahoo.com', 'port' => 465, 'encryption' => 'ssl'],
        ];

        $inferredProvider = 'gmail';
        if (str_contains($domain, 'outlook') || str_contains($domain, 'hotmail') || str_contains($domain, 'live.') || str_contains($domain, 'office365')) {
            $inferredProvider = 'outlook';
        } elseif (str_contains($domain, 'zoho')) {
            $inferredProvider = 'zoho';
        } elseif (str_contains($domain, 'yahoo')) {
            $inferredProvider = 'yahoo';
        }

        $presetKey = ($provider && $provider !== 'custom' && isset($presets[$provider])) ? $provider : $inferredProvider;
        $defaults = $presets[$presetKey] ?? $presets['gmail'];

        $host = !empty($this->smtp_host) ? trim($this->smtp_host) : $defaults['host'];
        $port = !empty($this->smtp_port) ? (int) $this->smtp_port : $defaults['port'];
        $encryption = !empty($this->smtp_encryption) ? strtolower(trim($this->smtp_encryption)) : $defaults['encryption'];
        if ($encryption === 'none') {
            $encryption = null;
        }

        $scheme = ($encryption === 'ssl' || $port === 465) ? 'smtps' : 'smtp';

        return [
            'transport'  => 'smtp',
            'scheme'     => $scheme,
            'host'       => $host,
            'port'       => $port,
            'encryption' => $encryption,
            'username'   => $email,
            'password'   => $this->smtp_app_password,
            'timeout'    => 20,
            'from'       => [
                'address' => $email,
                'name'    => trim((string) ($this->smtp_from_name ?: ($this->name ?: 'Institutional Portal'))),
            ],
        ];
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
        if (in_array($this->status, ['suspended', 'inactive'], true)) {
            return false;
        }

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
     * Get maximum student enrollment capacity for the school's active subscription tier.
     */
    public function getStudentCapacity(): int
    {
        $caps = [
            'starter'    => 599,
            'standard'   => 999,
            'growth'     => 999,
            'premium'    => 1499,
            'mega'       => 2499,
            'ultimate'   => 4999,
            'enterprise' => 999999,
        ];

        $plan = strtolower($this->subscription_plan ?: 'starter');
        return $caps[$plan] ?? 599;
    }

    /**
     * Count active, non-graduated and non-departed scholars in this institution.
     */
    public function getActiveStudentCount(): int
    {
        return StudentRecord::withoutGlobalScopes()
            ->where('school_id', $this->id)
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')
                    ->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->count();
    }

    /**
     * Check if enrolling additional scholars would breach the subscription plan capacity.
     */
    public function hasReachedStudentCapacity(int $additional = 1): bool
    {
        $current = $this->getActiveStudentCount();
        return ($current + $additional) > $this->getStudentCapacity();
    }

    /**
     * Get formatted plan title.
     */
    public function getPlanNameAttribute(): string
    {
        return ucfirst($this->subscription_plan ?? 'Standard');
    }
}
