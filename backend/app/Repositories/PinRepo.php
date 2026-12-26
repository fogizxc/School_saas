<?php

namespace App\Repositories;

use App\Models\Pin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PinRepo
{
    protected function getSchoolId()
    {
        return \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
    }

    public function create($data)
    {
        $schoolId = $this->getSchoolId();
        foreach ($data as &$row) {
            if (!isset($row['school_id'])) {
                $row['school_id'] = $schoolId;
            }
        }
        unset($row);

        return DB::table('pins')->insert($data);
    }

    public function countValid()
    {
        return $this->getPin(['used' => 0])->count();
    }

    public function update($id, $data)
    {
        return Pin::find($id)->update($data);
    }

    public function getUserPin($code, $user_id, $st_id)
    {
        return $this->getPin(['code' => $code, 'user_id' => $user_id, 'student_id' => $st_id])->get();
    }

    public function findValidCode($code)
    {
        return $this->getPin(['code' => $code, 'used' => 0])->get();
    }

    public function deleteUsed()
    {
        return $this->getPin(['used' => 1])->delete();
    }

    public function getPin($data)
    {
        $q = Pin::where($data);
        if (Auth::check() && Auth::user()->user_type !== 'super_admin') {
            $q->where('school_id', $this->getSchoolId());
        }
        return $q;
    }

    public function getValid()
    {
        return $this->getPin(['used' => 0])->get();
    }

    public function getInValid()
    {
        return $this->getPin(['used' => 1])->with(['user', 'student'])->get();
    }
}
