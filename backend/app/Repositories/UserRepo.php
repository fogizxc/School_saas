<?php

namespace App\Repositories;

use App\Models\BloodGroup;
use App\Models\StaffRecord;
use App\Models\UserType;
use App\User;


class UserRepo {


    public function update($id, $data)
    {
        return User::find($id)->update($data);
    }

    public function delete($id)
    {
        return User::destroy($id);
    }

    public function create($data)
    {
        return User::create($data);
    }

    public function getUserByType($type)
    {
        $q = User::where(['user_type' => $type]);
        if (\App\Services\TenantContext::hasActiveTenant()) {
            $q->where('school_id', \App\Services\TenantContext::getSchoolId());
        }
        return $q->orderBy('name', 'asc')->get();
    }

    public function getAllTypes()
    {
        return UserType::all();
    }

    public function findType($id)
    {
        return UserType::find($id);
    }

    public function find($id)
    {
        return User::find($id);
    }

    public function getAll()
    {
        $q = User::orderBy('name', 'asc');
        if (\App\Services\TenantContext::hasActiveTenant()) {
            $q->where('school_id', \App\Services\TenantContext::getSchoolId());
        }
        return $q->get();
    }

    public function getPTAUsers()
    {
        $q = User::where('user_type', '<>', 'student');
        if (\App\Services\TenantContext::hasActiveTenant()) {
            $q->where('school_id', \App\Services\TenantContext::getSchoolId());
        }
        return $q->orderBy('name', 'asc')->get();
    }

    /********** STAFF RECORD ********/
    public function createStaffRecord($data)
    {
        return StaffRecord::create($data);
    }

    public function updateStaffRecord($where, $data)
    {
        return StaffRecord::where($where)->update($data);
    }

    /********** BLOOD GROUPS ********/
    public function getBloodGroups()
    {
        return BloodGroup::orderBy('name')->get();
    }
}