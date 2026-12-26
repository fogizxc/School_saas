<?php

namespace App\Repositories;


use App\Models\Setting;
use App\Services\TenantContext;

class SettingRepo
{
    public function update($type, $desc)
    {
        return Setting::updateOrCreate(
            ['type' => $type, 'school_id' => TenantContext::getSchoolId()],
            ['description' => $desc]
        );
    }

    public function getSetting($type)
    {
        return Setting::where('type', $type)->get();
    }

    public function all()
    {
        return Setting::all();
    }
}
