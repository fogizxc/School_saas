<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class TenantContext
{
    protected const SESSION_KEY = 'lumora_active_school_id';
    protected static $resolving = false;
    protected static $overrideSchoolId = null;
    protected static $isPlatformMode = false;

    protected static $cachedSchool = null;
    protected static $cachedSchoolId = null;

    public static function syncSchoolTimezone(?School $school = null): void
    {
        $tz = $school ? ($school->timezone ?: 'Asia/Kolkata') : config('app.timezone', 'UTC');
        if ($tz && @in_array($tz, \DateTimeZone::listIdentifiers())) {
            date_default_timezone_set($tz);
            config(['app.timezone' => $tz]);
        }
    }

    public static function clearCachedSchool(): void
    {
        self::$cachedSchool = null;
        self::$cachedSchoolId = null;
    }

    public static function getActiveUser(): ?\App\User
    {
        if (request() && request()->user()) {
            return request()->user();
        }
        return Auth::user() ?: Auth::guard('api')->user();
    }

    public static function isPlatformMode(): bool
    {
        if (self::$isPlatformMode) {
            return true;
        }

        if (self::$overrideSchoolId !== null) {
            return false;
        }

        if (request() && request()->header('X-School-ID')) {
            return false;
        }

        if (Session::isStarted() && Session::has(self::SESSION_KEY)) {
            return false;
        }

        $user = self::getActiveUser();
        return $user && in_array($user->user_type, ['super_admin', 'software_owner']);
    }

    public static function runAsPlatform(callable $callback)
    {
        $previous = self::$isPlatformMode;
        self::$isPlatformMode = true;
        try {
            return $callback();
        } finally {
            self::$isPlatformMode = $previous;
        }
    }

    /**
     * Get the active school instance.
     */
    public static function getSchool(): ?School
    {
        $id = self::getSchoolId();
        if (!$id) {
            self::$cachedSchool = null;
            self::$cachedSchoolId = null;
            return null;
        }

        if (self::$cachedSchool !== null && self::$cachedSchoolId === $id) {
            return self::$cachedSchool;
        }

        self::$cachedSchoolId = $id;
        self::$cachedSchool = School::find($id);
        if (self::$cachedSchool) {
            self::syncSchoolTimezone(self::$cachedSchool);
        }
        return self::$cachedSchool;
    }

    /**
     * Get the active school ID.
     */
    public static function getSchoolId(): ?int
    {
        if (self::isPlatformMode()) {
            return null;
        }

        if (self::$overrideSchoolId !== null) {
            return self::$overrideSchoolId;
        }

        if (self::$resolving) {
            return null;
        }

        self::$resolving = true;

        try {
            $user = self::getActiveUser();

            if (!$user) {
                return null;
            }

            // Platform Super Admin / Software Owner can switch into schools via session override or header
            if (in_array($user->user_type, ['super_admin', 'software_owner'])) {
                if (request() && request()->header('X-School-ID')) {
                    return (int) request()->header('X-School-ID');
                }
                if (Session::isStarted() && Session::has(self::SESSION_KEY)) {
                    return (int) Session::get(self::SESSION_KEY);
                }
                return null; // Global mode for Platform Admin when no switch active
            }

            // Regular school users are bound strictly to their authenticated user school_id
            return $user->school_id ? (int) $user->school_id : null;
        } finally {
            self::$resolving = false;
        }
    }

    /**
     * Set active school (used by Super Admin to impersonate/manage a school or in tests).
     */
    public static function setSchool($school): void
    {
        $id = $school instanceof \App\Models\School ? $school->id : (int) $school;
        self::setSchoolId($id);
    }

    /**
     * Set active school ID override.
     */
    public static function setSchoolId(?int $schoolId): void
    {
        self::clearCachedSchool();
        self::$overrideSchoolId = $schoolId;
        if ($schoolId !== null) {
            Session::put(self::SESSION_KEY, $schoolId);
        } else {
            Session::forget(self::SESSION_KEY);
        }
    }

    /**
     * Clear the active school override.
     */
    public static function clearOverride(): void
    {
        self::clearCachedSchool();
        self::$overrideSchoolId = null;
        Session::forget(self::SESSION_KEY);
    }

    public static function clearSchool(): void
    {
        self::clearOverride();
    }

    /**
     * Check if a tenant is currently active.
     */
    public static function hasActiveTenant(): bool
    {
        return self::getSchoolId() !== null;
    }

    /**
     * Check if current user is platform super admin.
     */
    public static function isSuperAdmin(): bool
    {
        $user = Auth::user();
        return $user && $user->user_type === 'super_admin';
    }
}
