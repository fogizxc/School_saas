<?php

namespace App\Http\Controllers\AccountManager;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\School;
use App\Models\CredentialAuditLog;
use App\Models\StudentRecord;
use App\Models\MyClass;
use App\Models\Section;
use App\Services\CredentialManagementService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountManagerController extends Controller
{
    protected CredentialManagementService $credentialService;

    public function __construct(CredentialManagementService $credentialService)
    {
        $this->middleware(['auth', 'account_manager']);
        $this->credentialService = $credentialService;
    }

    /**
     * Roles the Account Manager can manage (NOT software_owner, NOT account_manager).
     */
    protected function managedRoles(): array
    {
        return $this->credentialService->getManagedRoles();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. DASHBOARD
    // ─────────────────────────────────────────────────────────────────────────
    public function dashboard()
    {
        $user     = Auth::user();
        $school   = TenantContext::getSchool();
        $schoolId = $school ? $school->id : null;

        $census        = $this->credentialService->getCadreCensus($schoolId);
        $totalManaged  = $census['total_managed'];
        $roleBreakdown = $census['breakdown'];
        $totalStudents = $census['students'];
        $totalTeachers = $census['teachers'];
        $totalParents  = $census['parents'];
        $totalStaff    = $census['administrators'] + $census['principals'];

        // Accounts created this month by this manager
        $myOpsThisMonth = CredentialAuditLog::where('performed_by', $user->id)
            ->whereMonth('created_at', now()->month)
            ->count();

        // Recent operations by this manager
        $recentOps = CredentialAuditLog::where('performed_by', $user->id)
            ->with('school')
            ->latest()
            ->take(10)
            ->get();

        // Schools this manager has access to
        $schools = $schoolId
            ? School::where('id', $schoolId)->get()
            : School::where('status', 'active')->orderBy('name')->get();

        $pendingResets = CredentialAuditLog::where('performed_by', $user->id)
            ->where('action', 'password_reset')
            ->whereDate('created_at', today())
            ->count();

        return view('pages.account_manager.dashboard', compact(
            'totalManaged', 'roleBreakdown', 'totalStudents', 'totalTeachers',
            'totalParents', 'totalStaff', 'myOpsThisMonth', 'recentOps',
            'schools', 'pendingResets', 'school'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. CREDENTIAL MANAGER — View all users of a school by role
    // ─────────────────────────────────────────────────────────────────────────
    public function credentials(Request $request)
    {
        $school   = TenantContext::getSchool();
        $schoolId = $school ? $school->id : null;

        // Allow manager to select a school if they are not bound
        $selectedSchoolId = $request->input('school_id', $schoolId);

        $query = User::whereIn('user_type', $this->managedRoles());

        if ($selectedSchoolId) {
            $query->where('school_id', $selectedSchoolId);
        }

        if ($request->filled('role')) {
            $query->where('user_type', $request->role);
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%$q%")
                   ->orWhere('email', 'like', "%$q%")
                   ->orWhere('phone', 'like', "%$q%");
            });
        }

        $users   = $query->latest()->paginate(25)->appends($request->query());
        $schools = School::orderBy('name')->get(['id', 'name']);
        $selectedSchool = $selectedSchoolId ? School::find($selectedSchoolId) : null;
        $roles = $this->managedRoles();

        return view('pages.account_manager.credentials', compact(
            'users', 'schools', 'selectedSchool', 'selectedSchoolId', 'roles'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. CREATE CREDENTIAL (for any managed role)
    // ─────────────────────────────────────────────────────────────────────────
    public function createCredential(Request $request)
    {
        $request->validate([
            'school_id' => 'required|exists:schools,id',
            'user_type' => 'required|in:' . implode(',', $this->managedRoles()),
            'name'      => 'required|string|max:150',
            'email'     => 'required|email|unique:users,email',
            'phone'     => 'nullable|string|max:20',
            'password'  => 'required|min:8|confirmed',
        ]);

        $user = $this->credentialService->createCredential(
            $request->only(['name', 'email', 'phone', 'user_type', 'password', 'school_id']),
            Auth::user(),
            (int) $request->school_id
        );

        $school = School::find($request->school_id);

        return back()->with('flash_success', "Credential created for {$user->name} ({$user->user_type}) at {$school->name}. Login: {$user->email}");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. RESET PASSWORD
    // ─────────────────────────────────────────────────────────────────────────
    public function resetPassword(Request $request, User $user)
    {
        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            return back()->with('flash_danger', 'You do not have permission to reset this account.');
        }

        $request->validate([
            'password' => 'required|min:8|confirmed',
        ]);

        $this->credentialService->manualResetPassword($user, $request->password, Auth::user());

        return back()->with('flash_success', "Password reset for {$user->name}. They must change it on next login.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. FORCE-RESET PASSWORD (generate random + show on screen)
    // ─────────────────────────────────────────────────────────────────────────
    public function forceResetPassword(User $user)
    {
        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            return Qs::json('Unauthorized.', false);
        }

        $result = $this->credentialService->forceResetPassword($user, Auth::user());

        return Qs::json('ok', true, [
            'ok'            => true,
            'temp_password' => $result['temp_password'],
            'user_name'     => $result['user_name'],
            'user_email'    => $result['user_email'],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. UPDATE CREDENTIAL (name, email, phone)
    // ─────────────────────────────────────────────────────────────────────────
    public function updateCredential(Request $request, User $user)
    {
        if (in_array($user->user_type, ['super_admin', 'account_manager'])) {
            return back()->with('flash_danger', 'Unauthorized.');
        }

        $request->validate([
            'name'  => 'required|string|max:150',
            'email' => "required|email|unique:users,email,{$user->id}",
            'phone' => 'nullable|string|max:20',
        ]);

        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        CredentialAuditLog::log([
            'performed_by'      => Auth::id(),
            'target_user_id'    => $user->id,
            'school_id'         => $user->school_id,
            'action'            => 'updated',
            'target_user_type'  => $user->user_type,
            'target_user_name'  => $user->name,
            'target_user_email' => $user->email,
            'details'           => 'Profile details updated by Account Manager.',
        ]);

        return back()->with('flash_success', "Credential updated for {$user->name}.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. BULK CREDENTIAL GENERATION
    // ─────────────────────────────────────────────────────────────────────────
    public function bulkCreate(Request $request)
    {
        $request->validate([
            'school_id'  => 'required|exists:schools,id',
            'user_type'  => 'required|in:' . implode(',', $this->managedRoles()),
            'count'      => 'required|integer|min:1|max:100',
            'name_prefix'=> 'required|string|max:50',
        ]);

        $result = $this->credentialService->bulkCreateCredentials(
            (int) $request->school_id,
            $request->user_type,
            (int) $request->count,
            $request->name_prefix,
            Auth::user()
        );

        return Qs::json('ok', true, $result);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. AUDIT LOG
    // ─────────────────────────────────────────────────────────────────────────
    public function auditLog(Request $request)
    {
        $user     = Auth::user();
        $school   = TenantContext::getSchool();
        $schoolId = $school ? $school->id : null;

        $query = CredentialAuditLog::with(['performer', 'school', 'targetUser'])
            ->where('performed_by', $user->id) // AM sees only their own ops
            ->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query->paginate(30)->appends($request->query());
        return view('pages.account_manager.audit_log', compact('logs'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 9. NURSERY & KINDERGARTEN INTAKE DESK
    // ─────────────────────────────────────────────────────────────────────────
    public function nurseryIntakeDesk(Request $request)
    {
        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : (Auth::user()->school_id ?: 1);

        $nurseryClass = MyClass::with('sections')
            ->where(function($q) {
                $q->where('name', 'like', '%nursery%')->orWhere('name', 'like', '%kg%');
            })
            ->first() ?? MyClass::with('sections')->first();

        $enrolledStudents = [];
        if ($nurseryClass) {
            $enrolledStudents = StudentRecord::where('my_class_id', $nurseryClass->id)
                ->where('grad', 0)
                ->with(['user', 'section'])
                ->latest()
                ->get();
        }

        $session = Qs::getCurrentSession();
        return view('pages.account_manager.nursery_intake', compact('nurseryClass', 'enrolledStudents', 'session', 'school'));
    }

    public function admitNurseryStudent(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'gender' => 'required|string',
            'my_class_id' => 'required|exists:my_classes,id',
            'section_id' => 'required|exists:sections,id',
            'parent_name' => 'required|string|max:120',
            'parent_phone' => 'nullable|string|max:30',
            'medical_alert' => 'nullable|string|max:255',
            'immunization_checklist' => 'nullable|array',
            'dietary_restrictions' => 'nullable|string|max:255',
            'authorized_pickup_info' => 'nullable|string|max:500',
        ]);

        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : (Auth::user()->school_id ?: 1);
        $session = Qs::getCurrentSession();

        $admNo = 'NUR/' . date('Y') . '/' . strtoupper(Str::random(5));
        $email = 'student.' . strtolower(Str::slug($request->name)) . '.' . mt_rand(100, 999) . '@school.internal';

        // Create student User
        $studentUser = User::create([
            'name' => $request->name,
            'email' => $email,
            'gender' => $request->gender,
            'user_type' => 'student',
            'password' => Hash::make('password123'),
            'school_id' => $schoolId,
            'phone' => $request->parent_phone,
        ]);

        $immunization = $request->immunization_checklist 
            ? json_encode($request->immunization_checklist) 
            : json_encode(['Polio', 'MMR', 'BCG']);
        $dietary = $request->dietary_restrictions ?: 'None reported';
        $pickupInfo = $request->authorized_pickup_info ?: ($request->parent_name . ' (' . ($request->parent_phone ?: 'Primary Guardian') . ')');

        // Create StudentRecord
        $sr = StudentRecord::create([
            'user_id' => $studentUser->id,
            'my_class_id' => $request->my_class_id,
            'section_id' => $request->section_id,
            'adm_no' => $admNo,
            'session' => $session,
            'admission_date' => now()->toDateString(),
            'year_admitted' => date('Y'),
            'medical_alert' => $request->medical_alert,
            'emergency_contact_name' => $request->parent_name,
            'emergency_contact_phone' => $request->parent_phone,
            'promotion_status' => 'regular',
            'school_id' => $schoolId,
            'immunization_checklist' => $immunization,
            'dietary_restrictions' => $dietary,
            'authorized_pickup_info' => $pickupInfo,
        ]);

        // Audit Log
        CredentialAuditLog::create([
            'performed_by' => Auth::id(),
            'target_user_id' => $studentUser->id,
            'action' => 'nursery_intake_admission',
            'school_id' => $schoolId,
            'details' => "Admitted {$studentUser->name} into Nursery ({$admNo})",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('flash_success', "New Nursery toddler {$studentUser->name} successfully admitted! Admission No: {$admNo}");
    }
}
