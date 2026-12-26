<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;

abstract class BaseErpController extends Controller
{
    protected function schoolId(): int
    {
        $user = Auth::user();
        if ($user && !empty($user->school_id)) {
            return (int) $user->school_id;
        }

        $schoolId = (int) (TenantContext::getSchoolId() ?: 0);
        abort_if($schoolId <= 0, 403, 'Active school context is required.');

        return $schoolId;
    }

    protected function authorizeErp(bool $allowed): void
    {
        abort_unless($allowed, 403, 'You do not have permission to access this module.');
    }

    protected function assertTenant($record, int $schoolId): void
    {
        abort_if(!$record || (int) $record->school_id !== $schoolId, 404);
    }
}
