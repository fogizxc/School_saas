<?php

namespace App\Scopes;

use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model)
    {
        // Do not apply automatic global scope to User model to allow smooth Auth rehydration
        if ($model instanceof \App\User) {
            return;
        }

        // Allow CLI console commands (e.g. migrations, seeders) when not running in unit test execution
        if (app()->runningInConsole() && TenantContext::getSchoolId() === null && !app()->runningUnitTests()) {
            return;
        }

        // Platform mode allows cross-school global platform operations (Software Owner / Super Admin)
        if (TenantContext::isPlatformMode()) {
            return;
        }

        $schoolId = TenantContext::getSchoolId();

        if ($schoolId !== null) {
            $builder->where($model->getTable() . '.school_id', $schoolId);
        } else {
            // FAIL-CLOSED: Missing tenant context must NEVER expose records across schools
            $builder->whereRaw('1 = 0');
        }
    }
}
