<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

trait SuperAdminDeleteOnly
{
    /**
     * Boot the trait to prevent non-super-admins from deleting records.
     */
    protected static function bootSuperAdminDeleteOnly()
    {
        static::deleting(function ($model) {
            // Allow if running in CLI seeds/migrations or tinker when Auth is not set
            if (app()->runningInConsole() && !Auth::check()) {
                return;
            }

            if (!Auth::check() || Auth::user()->user_type !== 'super_admin') {
                throw new AuthorizationException('Security policy violation: Only Platform Super Admin is authorized to delete records.');
            }
        });
    }
}
