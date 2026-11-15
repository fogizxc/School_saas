<?php

namespace App\Models;

use Eloquent;
use App\Traits\BelongsToSchool;
use App\Traits\SuperAdminDeleteOnly;

class Setting extends Eloquent
{
    use BelongsToSchool, SuperAdminDeleteOnly;

    protected $fillable = ['type', 'description', 'school_id'];
    
    protected static function booted()
    {
        static::saved(function () {
            \App\Helpers\Qs::clearSettingsCache();
        });
        static::deleted(function () {
            \App\Helpers\Qs::clearSettingsCache();
        });
    }
}
