<?php

namespace App\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use App\Services\TenantContext;

trait BelongsToSchool
{
    /**
     * Boot the trait and apply the global school scope and auto-fill on create.
     */
    protected static function bootBelongsToSchool()
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model) {
            if (empty($model->school_id) && TenantContext::hasActiveTenant()) {
                $model->school_id = TenantContext::getSchoolId();
            }
        });
    }

    /**
     * School relationship.
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
