<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StudentRecordCreate;
use App\Http\Requests\Student\StudentRecordUpdate;
use App\Models\Dorm;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentRecord;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\StudentRepo;
use App\Repositories\UserRepo;
use App\Services\Fees\AncillaryFeeSyncService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentRecordController extends Controller
{
    protected $loc, $my_class, $user, $student;

   public function __construct(LocationRepo $loc, MyClassRepo $my_class, UserRepo $user, StudentRepo $student)
   {
       $this->middleware('teamSA', ['only' => ['edit','update', 'reset_pass', 'create', 'store', 'graduated', 'not_graduated', 'transferred', 'reinstate'] ]);
       $this->middleware('school_owner', ['only' => ['destroy',] ]);

        $this->loc = $loc;
        $this->my_class = $my_class;
        $this->user = $user;
        $this->student = $student;
   }

    protected function resolveActiveSchoolId(): ?int
    {
        return TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
    }

    protected function assertStudentSchoolAccess($recordSchoolId, ?int $activeSchoolId): void
    {
        if ($recordSchoolId && $activeSchoolId && $recordSchoolId != $activeSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
        }
    }

    protected function studentFormReferenceData(): array
    {
        return [
            'my_classes' => $this->my_class->all(),
            'parents' => $this->user->getUserByType('parent'),
            'dorms' => $this->student->getAllDorms(),
            'states' => $this->loc->getStates(),
            'nationals' => $this->loc->getAllNationals(),
        ];
    }

    protected function storeStudentPhoto(Request $req, string $userCode): ?string
    {
        if (!$req->hasFile('photo')) {
            return null;
        }

        $photo = $req->file('photo');
        $meta = Qs::getFileMetaData($photo);

        return $photo->storeAs(Qs::getUploadPath('student').$userCode, 'photo.'.$meta['ext']);
    }

    protected function resolveAuthorizedStudentRecord($srId): StudentRecord|RedirectResponse
    {
        $decodedId = Qs::decodeHash($srId);
        if (!$decodedId) {
            return Qs::goWithDanger();
        }

        $sr = $this->student->getRecord(['id' => $decodedId])->first();
        if (!$sr) {
            return Qs::goWithDanger('students.index', __('msg.srnf'));
        }

        $this->assertStudentSchoolAccess($sr->school_id, $this->resolveActiveSchoolId());

        return $sr;
    }

    protected function resolveStudentForCapacityRestore($srId, string $actionVerb): StudentRecord|RedirectResponse
    {
        $decodedId = Qs::decodeHash($srId) ?: (is_numeric($srId) ? $srId : null);
        if (!$decodedId) {
            return Qs::goWithDanger();
        }

        $sr = StudentRecord::withoutGlobalScopes()->where('id', $decodedId)->first();
        if (!$sr) {
            return Qs::goWithDanger('students.index', __('msg.srnf'));
        }

        $activeSchoolId = $this->resolveActiveSchoolId();
        $this->assertStudentSchoolAccess($sr->school_id, $activeSchoolId);

        $school = School::find($sr->school_id ?: $activeSchoolId);
        if ($school && $school->hasReachedStudentCapacity(1)) {
            return back()->with('flash_danger', "SUBSCRIPTION CAPACITY EXCEEDED: Cannot {$actionVerb} scholar because active roster is at subscription tier capacity.");
        }

        return $sr;
    }

    public function index()
    {
        $myClasses = $this->my_class->all()->sortBy(function($c) {
            return ($c->pipeline_order ?? 99) * 1000 + $c->id;
        });

        // Automatically default to the first class with active enrolled students, or fallback to first class in pipeline
        $targetClass = $myClasses->first(function($c) {
            return $c->student_records()->whereNotIn('student_status', ['transferred', 'withdrawn'])->exists();
        }) ?: $myClasses->first();

        if ($targetClass) {
            return redirect()->route('students.list', $targetClass->id);
        }

        return view('pages.support_team.students.list', [
            'my_class' => null,
            'students' => collect(),
            'sections' => collect(),
        ]);
    }

    public function reset_pass($st_id)
    {
        $id = Qs::decodeHash($st_id) ?: (is_numeric($st_id) ? $st_id : null);
        $user = $this->user->find($id);
        if (!$user || $user->user_type !== 'student') {
            abort(404, 'Student record not found.');
        }

        $this->assertStudentSchoolAccess($user->school_id, $this->resolveActiveSchoolId());

        $tempPassword = 'Stu@' . random_int(100000, 999999);
        $data['password'] = Hash::make($tempPassword);
        $data['must_change_password'] = true;
        $this->user->update($id, $data);
        return back()->with('flash_success', __('msg.p_reset') . " Temporary Password: {$tempPassword}");
    }

    public function create()
    {
        if (Auth::check() && Auth::user()->user_type === 'school_owner') {
            return redirect()->route('owner.dashboard')->with('flash_danger', 'Student enrollment is exclusively managed by the Account Manager. The School Owner configures classes and fee structures.');
        }

        return view('pages.support_team.students.add', $this->studentFormReferenceData());
    }

    public function store(StudentRecordCreate $req)
    {
        if (Auth::check() && Auth::user()->user_type === 'school_owner') {
            return response()->json([
                'ok' => false,
                'msg' => 'Student enrollment is exclusively managed by the Account Manager. The School Owner configures classes and fee structures.',
            ], 403);
        }

        $schoolId = $this->resolveActiveSchoolId();
        $school = $schoolId ? School::find($schoolId) : null;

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
            $currentCount = StudentRecord::where('school_id', $school->id)->count();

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
        $data['password'] = Hash::make('Stu@' . random_int(100000, 999999));
        $data['must_change_password'] = true;
        $data['photo'] = Qs::getDefaultUserImage();
        $data['school_id'] = $schoolId;
        $adm_no = $req->adm_no;
        $data['username'] = strtoupper(Qs::getAppCode().'/'.$ct.'/'.$sr['year_admitted'].'/'.($adm_no ?: mt_rand(1000, 99999)));

        $uploadedPath = $this->storeStudentPhoto($req, $data['code']);
        if ($uploadedPath) {
            $data['photo'] = asset('storage/' . $uploadedPath);
        }

        try {
            DB::transaction(function () use ($data, $sr, $schoolId, $req) {
                $user = $this->user->create($data); // Create User

                $sr['adm_no'] = $data['username'];
                $sr['user_id'] = $user->id;
                $sr['school_id'] = $schoolId;
                $sr['session'] = $currentSession = Qs::getSetting('current_session');

                $createdSr = $this->student->createRecord($sr); // Create Student

                // Anti-Fraud Bursary Guard: Automatically generate mandatory tuition & fee invoices
                $payments = Payment::where('year', $currentSession)
                    ->whereNull('source_type')
                    ->where(function ($q) use ($req) {
                        $q->where('my_class_id', $req->my_class_id)
                          ->orWhereNull('my_class_id');
                    })->get();

                if ($createdSr && !empty($createdSr->dorm_id)) {
                    $dorm = Dorm::where('school_id', $schoolId)->find($createdSr->dorm_id);
                    AncillaryFeeSyncService::syncStudentHostelFee($createdSr, $dorm, $currentSession);
                }

                foreach ($payments as $p) {
                    PaymentRecord::firstOrCreate(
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
            });
        } catch (\Throwable $e) {
            if ($uploadedPath && Storage::exists($uploadedPath)) {
                Storage::delete($uploadedPath);
            }
            Log::error('Atomic Student Admission Failed: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'ok' => false,
                'msg' => 'Student admission transaction rolled back: ' . $e->getMessage()
            ], 500);
        }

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
        $sr = $this->resolveStudentForCapacityRestore($sr_id, 'un-graduate');
        if ($sr instanceof RedirectResponse) {
            return $sr;
        }

        $this->student->updateRecord($sr->id, [
            'grad' => 0,
            'grad_date' => null,
            'session' => Qs::getSetting('current_session'),
        ]);

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function transferred()
    {
        $data['my_classes'] = $this->my_class->all();
        $data['students'] = $this->student->allTransferredStudents();

        return view('pages.support_team.students.transferred', $data);
    }

    public function reinstate($sr_id)
    {
        $sr = $this->resolveStudentForCapacityRestore($sr_id, 'reinstate');
        if ($sr instanceof RedirectResponse) {
            return $sr;
        }

        $sr->update([
            'student_status' => 'active',
            'grad' => 0,
            'grad_date' => null,
            'session' => Qs::getSetting('current_session') ?: $sr->session,
        ]);

        return back()->with('flash_success', 'Scholar ' . ($sr->user->name ?? 'Student') . ' has been successfully re-admitted and restored to active class rosters.');
    }

    public function show($sr_id)
    {
        $sr = $this->resolveAuthorizedStudentRecord($sr_id);
        if ($sr instanceof RedirectResponse) {
            return $sr;
        }

        $data['sr'] = $sr;

        /* Prevent Other Students/Parents from viewing Profile of others */
        if (Auth::user()->id != $data['sr']->user_id && !Qs::userIsTeamSAT() && !Qs::userIsMyChild($data['sr']->user_id, Auth::user()->id)) {
            return redirect(route('dashboard'))->with('pop_error', __('msg.denied'));
        }

        return view('pages.support_team.students.show', $data);
    }

    public function edit($sr_id)
    {
        $sr = $this->resolveAuthorizedStudentRecord($sr_id);
        if ($sr instanceof RedirectResponse) {
            return $sr;
        }

        return view('pages.support_team.students.edit', array_merge(['sr' => $sr], $this->studentFormReferenceData()));
    }

    public function update(StudentRecordUpdate $req, $sr_id)
    {
        $sr = $this->resolveAuthorizedStudentRecord($sr_id);
        if ($sr instanceof RedirectResponse) {
            return $sr;
        }

        $d = $req->only(Qs::getUserRecord());
        $d['name'] = ucwords($req->name);

        if ($uploadedPath = $this->storeStudentPhoto($req, $sr->user->code)) {
            $d['photo'] = asset('storage/' . $uploadedPath);
        }

        $this->user->update($sr->user->id, $d); // Update User Details

        $srec = $req->only(Qs::getStudentData());

        $this->student->updateRecord($sr->id, $srec); // Update St Rec
        $freshSr = StudentRecord::withoutGlobalScopes()->find($sr->id);
        if ($freshSr) {
            $dorm = $freshSr->dorm_id ? Dorm::where('school_id', $freshSr->school_id)->find($freshSr->dorm_id) : null;
            AncillaryFeeSyncService::syncStudentHostelFee($freshSr, $dorm);
        }

        /*** If Class/Section is Changed in Same Year, Delete Marks/ExamRecord of Previous Class/Section ****/
        Mk::deleteOldRecord($sr->user->id, $srec['my_class_id']);

        return Qs::jsonUpdateOk();
    }

    public function destroy($st_id)
    {
        $st_id = Qs::decodeHash($st_id);
        if (!$st_id) {
            return Qs::goWithDanger();
        }

        $sr = $this->student->getRecord(['user_id' => $st_id])->first();
        if (!$sr) {
            return back()->with('flash_danger', __('msg.srnf'));
        }

        $this->assertStudentSchoolAccess($sr->school_id, $this->resolveActiveSchoolId());

        // Financial ledger integrity check: prohibit hard-deleting scholars who have recorded fee receipts
        $hasPaidFees = PaymentRecord::where('student_id', $sr->user->id)->where('amt_paid', '>', 0)->exists()
            || Receipt::whereHas('pr', function ($q) use ($sr) {
                $q->where('student_id', $sr->user->id);
            })->exists();

        if ($hasPaidFees) {
            return back()->with('flash_danger', 'FINANCIAL AUDIT PROTECTION: This scholar has confirmed fee receipts or financial transactions. Hard deletion is prohibited to protect tax and accounting ledger integrity. Use Student Status (Withdrawal or Transfer Certificate) instead.');
        }

        $path = Qs::getUploadPath('student').$sr->user->code;
        Storage::exists($path) ? Storage::deleteDirectory($path) : false;
        $this->user->delete($sr->user->id);

        return back()->with('flash_success', __('msg.del_ok'));
    }

}
