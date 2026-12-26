<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pin\PinCreate;
use App\Http\Requests\Pin\PinVerify;
use App\Repositories\PinRepo;
use App\Repositories\UserRepo;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class PinController extends Controller
{
    protected $pin, $user;

    public function __construct(PinRepo $pin, UserRepo $user)
    {
        $this->pin = $pin;
        $this->user = $user;
        $this->middleware('examIsLocked');
        $this->middleware('teamSA', ['except' => ['verify', 'enter_pin']]);
    }

    protected function redirectToMarksOrDashboard()
    {
        return Session::has('marks_url') ? redirect(Session::get('marks_url')) : redirect()->route('dashboard');
    }

    public function index()
    {
        $d['pin_count'] = $this->pin->countValid();
        $d['valid_pins'] = $this->pin->getValid();
        $d['used_pins'] = $this->pin->getInValid();
        return view('pages.support_team.pins.index', $d);
    }

    public function create()
    {
        if($this->pin->countValid() > 500){
            return redirect()->route('pins.index')->with('flash_danger', __('msg.pin_max'));
        }

        return view('pages.support_team.pins.create');
    }

    public function enter_pin($student_id)
    {
        if(Qs::userIsTeamSA()) {
            return redirect(route('dashboard'));
        }

        $student = $this->authorizeStudentPinAccess($student_id);

        if($this->checkPinVerified($student->id))
        {
            return $this->redirectToMarksOrDashboard();
        }
        $d['student'] = $student;

        return view('pages.support_team.pins.enter', $d);
    }

    public function verify(PinVerify $req, $student_id)
    {
        $student = $this->authorizeStudentPinAccess($student_id);
        $user = Auth::user();
        $code = $this->pin->findValidCode($req->pin_code);
        if($code->count() < 1){
            $code = $this->pin->getUserPin($req->pin_code, $user->id, $student->id);
        }
        if($code->count() > 0 && $code->first()->times_used < 6 ){
            $code = $code->first();
            $d['times_used'] = $code->times_used + 1;
            $d['user_id'] = $user->id;
            $d['student_id'] = $student->id;
            $d['user_type'] = $user->user_type;
            $d['used'] = true;
            $this->pin->update($code->id, $d);

            Session::put('pin_verified', $student->id);

            return $this->redirectToMarksOrDashboard();
        }

        return redirect()->route('pins.enter', Qs::hash($student->id))->with('flash_danger', __('msg.pin_fail'));
    }

    protected function authorizeStudentPinAccess($student_id)
    {
        $st_id = is_numeric($student_id) ? $student_id : Qs::decodeHash($student_id);
        $student = $this->user->find($st_id);

        if (!$student || $student->user_type !== 'student') {
            abort(404, 'Student record not found.');
        }

        $activeSchoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($student->school_id && $activeSchoolId && $student->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        if (Auth::check()) {
            $user = Auth::user();
            if ($user->user_type === 'parent' && !Qs::userIsMyChild($student->id, $user->id)) {
                abort(403, 'SECURITY VIOLATION: You can only access PIN entry for your own registered children.');
            }
            if ($user->user_type === 'student' && $user->id != $student->id) {
                abort(403, 'SECURITY VIOLATION: You can only access your own PIN entry desk.');
            }
        }

        return $student;
    }

    public function store(PinCreate $req)
    {
        $num = $req->pin_count;
        $data = [];
        for($i = 0; $i < $num; $i++){
            $code = Str::random(5).'-'.Str::random(5).'-'.Str::random(6);
            $data[] = ['code' => strtoupper($code)];
        }

         $this->pin->create($data);
        return redirect()->route('pins.index')->with('flash_success', __('msg.pin_create'));
    }

    public function destroy()
    {
        $this->pin->deleteUsed();
        return back()->with('flash_success', 'Pins Deleted Successfully');
    }

    protected function checkPinVerified($st_id)
    {
        return Session::has('pin_verified') && Session::get('pin_verified') == $st_id;
    }

}
