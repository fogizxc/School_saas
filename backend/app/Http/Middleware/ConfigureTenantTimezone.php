<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\TenantContext;

class ConfigureTenantTimezone
{
    /**
     * Synchronize institutional wall-clock timezone per school tenant.
     * Prevents midnight cutoff desynchronizations for Indian/International campuses.
     */
    public function handle(Request $request, Closure $next)
    {
        $school = TenantContext::getSchool();
        if ($school) {
            TenantContext::syncSchoolTimezone($school);
        }

        return $next($request);
    }
}
