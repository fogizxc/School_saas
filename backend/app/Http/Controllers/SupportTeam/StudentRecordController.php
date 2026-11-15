<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Helpers\Mk;
use App\Http\Requests\Student\StudentRecordCreate;
use App\Http\Requests\Student\StudentRecordUpdate;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\StudentRepo;
use App\Repositories\UserRepo;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentRecordController extends Controller
{
    protected $loc, $my_class, $user, $student;

   public function __construct(LocationRepo $loc, MyClassRepo $my_class, UserRepo $user, StudentRepo $student)
   {
       $this->middleware('teamSA', ['only' => ['edit','update', 'reset_pass', 'create', 'store', 'graduated'] ]);
       $this->middleware('school_owner', ['only' => ['destroy',] ]);

        $this->loc = $loc;
        $this->my_class = $my_class;
        $this->user = $user;
        $this->student = $student;
   }

    public function reset_pass($st_id)
    {
        $id = Qs::decodeHash($st_id) ?: (is_numeric($st_id) ? $st_id : null);
        $user = $this->user->find($id);
        if (!$user || $user->user_type !== 'student') {
            abort(404, 'Student record not found.');
        }

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($user->school_id && $activeSchoolId && $user->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $data['password'] = Hash::make('student');
        $this->user->update($st_id, $data);
        return back()->with('flash_success', __('msg.p_reset'));
    }

    public function create()
    {
        $data['my_classes'] = $this->my_class->all();
        $data['parents'] = $this->user->getUserByType('parent');
        $data['dorms'] = $this->student->getAllDorms();
        $data['states'] = $this->loc->getStates();
        $data['nationals'] = $this->loc->getAllNationals();
        return view('pages.support_team.students.add', $data);
    }

    public function store(StudentRecordCreate $req)
    {
        $schoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::user()->school_id ?: 1);
        $school = \App\Models\School::find($schoolId);

        // Anti-Fraud License Sentinel: Enforce subscription plan capacity limits from SUBS.TXT
        if ($school) {
            $planCaps = [
                'starter' => 599,
                'growth' => 999,
                'premium' => 1499,
                'mega' => 2499,
                'ultimate' => 4999,
                'enterprise' => 999999,
            ];
            $plan = strtolower($school->subscription_plan ?: 'starter');
            $capacity = $planCaps[$plan] ?? 599;
            $currentCount = \App\Models\StudentRecord::where('school_id', $school->id)->count();

            if ($currentCount >= $capacity) {
                return response()->json([
                    'ok' => false,
                    'msg' => "SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the " . ucfirst($plan) . " tier (maximum capacity: {$capacity} students). You currently have {$currentCount} active scholars. Upgrading your subscription plan is required to admit additional students.",
                ], 403);
            }
        }

       $data =  $req->only(Qs::getUserRecord());
       $sr =  $req->only(Qs::getStudentData());

        $ct = $this->my_class->findTypeByClass($req->my_class_id)->code;

        $data['user_type'] = 'student';
        $data['name'] = ucwords($req->name);
        $data['code'] = strtoupper(Str::random(10));
        $data['password'] = Hash::make('student');
        $data['photo'] = Qs::getDefaultUserImage();
        $data['school_id'] = $schoolId;
        $adm_no = $req->adm_no;
        $data['username'] = strtoupper(Qs::getAppCode().'/'.$ct.'/'.$sr['year_admitted'].'/'.($adm_no ?: mt_rand(1000, 99999)));

        if($req->hasFile('photo')) {
            $photo = $req->file('photo');
            $f = Qs::getFileMetaData($photo);
            $f['name'] = 'photo.' . $f['ext'];
            $f['path'] = $photo->storeAs(Qs::getUploadPath('student').$data['code'], $f['name']);
            $data['photo'] = asset('storage/' . $f['path']);
        }

        $user = $this->user->create($data); // Create User

        $sr['adm_no'] = $data['username'];
        $sr['user_id'] = $user->id;
        $sr['school_id'] = $schoolId;
        $sr['session'] = $currentSession = Qs::getSetting('current_session');

        $this->student->createRecord($sr); // Create Student

        // Anti-Fraud Bursary Guard: Automatically generate mandatory tuition & fee invoices
        try {
            $payments = \App\Models\Payment::where('year', $currentSession)
                ->where(function ($q) use ($req) {
                    $q->where('my_class_id', $req->my_class_id)
                      ->orWhereNull('my_class_id');
                })->get();

            foreach ($payments as $p) {
                \App\Models\PaymentRecord::firstOrCreate(
                    [
                        'student_id' => $user->id,
                        'payment_id' => $p->id,
                        'year' => $currentSession,
                    ],
                    [
                        'school_id' => $schoolId,
                        'amt_paid' => 0,
                        'balance' => $p->amount,
                        'paid' => 0,
                        'concession_amount' => 0,
                        'status' => 'pending',
                        'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
                    ]
                );
            }
        } catch (\Exception $e) {}

        return Qs::jsonStoreOk();
    }

    public function listByClass($class_id)
    {
        $data['my_class'] = $mc = $this->my_class->getMC(['id' => $class_id])->first();
        $data['students'] = $this->student->findStudentsByClass($class_id);
        $data['sections'] = $this->my_class->getClassSections($class_id);

        return is_null($mc) ? Qs::goWithDanger() : view('pages.support_team.students.list', $data);
    }

    public function graduated()
    {
        $data['my_classes'] = $this->my_class->all();
        $data['students'] = $this->student->allGradStudents();

        return view('pages.support_team.students.graduated', $data);
    }

    public function not_graduated($sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id) ?: (is_numeric($sr_id) ? $sr_id : null);
        if(!$sr_id){return Qs::goWithDanger();}

        $sr = \App\Models\StudentRecord::withoutGlobalScopes()->where('id', $sr_id)->first();
        if(!$sr){return Qs::goWithDanger('students.index', __('msg.srnf'));}

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $d['grad'] = 0;
        $d['grad_date'] = NULL;
        $d['session'] = Qs::getSetting('current_session');
        $this->student->updateRecord($sr_id, $d);

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function show($sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $sr = $this->student->getRecord(['id' => $sr_id])->first();
        if(!$sr){return Qs::goWithDanger('students.index', __('msg.srnf'));}

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $data['sr'] = $sr;

        /* Prevent Other Students/Parents from viewing Profile of others */
        if(Auth::user()->id != $data['sr']->user_id && !Qs::userIsTeamSAT() && !Qs::userIsMyChild($data['sr']->user_id, Auth::user()->id)){
            return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
        }

        return view('pages.support_team.students.show', $data);
    }

    public function edit($sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $sr = $this->student->getRecord(['id' => $sr_id])->first();
        if(!$sr){return Qs::goWithDanger('students.index', __('msg.srnf'));}

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $data['sr'] = $sr;
        $data['my_classes'] = $this->my_class->all();
        $data['parents'] = $this->user->getUserByType('parent');
        $data['dorms'] = $this->student->getAllDorms();
        $data['states'] = $this->loc->getStates();
        $data['nationals'] = $this->loc->getAllNationals();
        return view('pages.support_team.students.edit', $data);
    }

    public function update(StudentRecordUpdate $req, $sr_id)
    {
        $sr_id = Qs::decodeHash($sr_id);
        if(!$sr_id){return Qs::goWithDanger();}

        $sr = $this->student->getRecord(['id' => $sr_id])->first();
        if(!$sr){return Qs::goWithDanger('students.index', __('msg.srnf'));}

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $d =  $req->only(Qs::getUserRecord());
        $d['name'] = ucwords($req->name);

        if($req->hasFile('photo')) {
            $photo = $req->file('photo');
            $f = Qs::getFileMetaData($photo);
            $f['name'] = 'photo.' . $f['ext'];
            $f['path'] = $photo->storeAs(Qs::getUploadPath('student').$sr->user->code, $f['name']);
            $d['photo'] = asset('storage/' . $f['path']);
        }

        $this->user->update($sr->user->id, $d); // Update User Details

        $srec = $req->only(Qs::getStudentData());

        $this->student->updateRecord($sr_id, $srec); // Update St Rec

        /*** If Class/Section is Changed in Same Year, Delete Marks/ExamRecord of Previous Class/Section ****/
        Mk::deleteOldRecord($sr->user->id, $srec['my_class_id']);

        return Qs::jsonUpdateOk();
    }

    public function destroy($st_id)
    {
        $st_id = Qs::decodeHash($st_id);
        if(!$st_id){return Qs::goWithDanger();}

        $sr = $this->student->getRecord(['user_id' => $st_id])->first();
        if(!$sr){return back()->with('flash_danger', __('msg.srnf'));}

        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }

        $path = Qs::getUploadPath('student').$sr->user->code;
        Storage::exists($path) ? Storage::deleteDirectory($path) : false;
        $this->user->delete($sr->user->id);

        return back()->with('flash_success', __('msg.del_ok'));
    }

}
