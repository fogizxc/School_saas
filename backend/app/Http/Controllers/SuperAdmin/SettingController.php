<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingUpdate;
use App\Repositories\MyClassRepo;
use App\Repositories\SettingRepo;

class SettingController extends Controller
{
    protected $setting, $my_class;

    public function __construct(SettingRepo $setting, MyClassRepo $my_class)
    {
        $this->setting = $setting;
        $this->my_class = $my_class;
    }

    public function index()
    {
        $defaults = collect([
            'system_name' => config('app.name', 'School Management System'),
            'current_session' => Qs::getCurrentSession() ?: (date('Y') . '-' . (date('Y') + 1)),
            'system_title' => 'SMS',
            'phone' => '',
            'system_email' => '',
            'address' => '',
            'term_ends' => '',
            'term_begins' => '',
            'lock_exam' => 0,
            'logo' => '',
            'next_term_fees_j' => '',
            'next_term_fees_pn' => '',
            'next_term_fees_p' => '',
            'next_term_fees_n' => '',
            'next_term_fees_s' => '',
            'next_term_fees_c' => '',
        ]);
        $s = $this->setting->all();
        $d['class_types'] = $this->my_class->getTypes();
        $dbSettings = $s->flatMap(function($item){
            return [$item->type => $item->description];
        });
        $d['s'] = $defaults->merge($dbSettings);
        return view('pages.super_admin.settings', $d);
    }

    public function update(SettingUpdate $req)
    {
        $sets = $req->except('_token', '_method', 'logo');
        $sets['lock_exam'] = $sets['lock_exam'] == 1 ? 1 : 0;
        foreach ($sets as $key => $value) {
            $this->setting->update($key, $value);
        }

        if($req->hasFile('logo')) {
            $logo = $req->file('logo');
            $f = Qs::getFileMetaData($logo);
            $f['name'] = 'logo.' . $f['ext'];
            $f['path'] = $logo->storeAs(Qs::getPublicUploadPath(), $f['name'], 'public');
            $logo_path = asset('storage/' . $f['path']);
            $this->setting->update('logo', $logo_path);
        }

        return back()->with('flash_success', __('msg.update_ok'));

    }
}
