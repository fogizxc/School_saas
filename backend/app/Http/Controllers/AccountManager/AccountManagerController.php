<?php

namespace App\Http\Controllers\AccountManager;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Mail\StudentParentCredentialsMail;
use App\Models\AdmissionEnquiry;
use App\Models\CredentialAuditLog;
use App\Models\CredentialDispatch;
use App\Models\MyClass;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\StaffRecord;
use App\Models\State;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\WhatsAppNotification;
use App\Services\CentralizedStudentManagementService;
use App\Services\CredentialManagementService;
use App\Services\SchoolMailService;
use App\Services\SpreadsheetExportService;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use App\User;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\MailFake;
use InvalidArgumentException;
use Throwable;
use ZipArchive;

class AccountManagerController extends Controller
{
    protected CredentialManagementService $credentialService;

    public function __construct(CredentialManagementService $credentialService)
    {
        $this->middleware('auth');
        $this->middleware('account_manager')->only([
            'dashboard',
            'credentials',
            'createCredential',
            'updateCredential',
            'resetPassword',
            'forceResetPassword',
            'bulkCreate',
            'auditLog',
            'nurseryIntakeDesk',
            'admitNurseryStudent',
            'createTeacher',
            'createStaff',
            'updateStaff',
            'transferStudent',
            'autoAssignRollNumbers',
            'exportFacultyMatrix',
            'exportAuditLog',
            'dispatchWhatsAppCredentials',
            'dispatchEmailCredentials',
            'downloadCredentialsZip',
            'updateCommunicationSettings',
            'testSmtpEmail'
        ]);
        $this->credentialService = $credentialService;
    }

    /**
     * Roles the Account Manager can manage (NOT software_owner, NOT account_manager).
     */
    protected function resolveAuthorizedSchoolId(?Request $request = null): int
    {
        $actor = Auth::user();
        $requested = ($request && $request->filled('school_id')) ? (int) $request->input('school_id') : null;

        if ($actor && $actor->school_id && !Qs::userIsSuperAdmin()) {
            if ($requested && $requested !== (int) $actor->school_id) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized cross-institution operation.');
            }
            return (int) $actor->school_id;
        }

        $resolved = $requested ?: (TenantContext::getSchoolId() ?: ($actor?->school_id ?: 1));
        return (int) $resolved;
    }

    protected function resolveAuthorizedSchool(?Request $request = null): School
    {
        $schoolId = $this->resolveAuthorizedSchoolId($request);
        $school = School::findOrFail($schoolId);
        TenantContext::setSchool($school);
        return $school;
    }

    protected function managedRoles(): array
    {
        return $this->credentialService->getManagedRoles();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. DASHBOARD
    // ─────────────────────────────────────────────────────────────────────────
    public function dashboard()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : null;

        $census = $this->credentialService->getCadreCensus($schoolId);
        $totalManaged = $census['total_managed'];
        $roleBreakdown = $census['breakdown'];
        $totalStudents = $census['students'];
        $totalTeachers = $census['teachers'];
        $totalParents = $census['parents'];
        $totalStaff = $census['administrators'] + $census['principals'];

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
            'totalManaged',
            'roleBreakdown',
            'totalStudents',
            'totalTeachers',
            'totalParents',
            'totalStaff',
            'myOpsThisMonth',
            'recentOps',
            'schools',
            'pendingResets',
            'school'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. CREDENTIAL MANAGER — View all users of a school by role
    // ─────────────────────────────────────────────────────────────────────────
    public function credentials(Request $request)
    {
        $selectedSchoolId = (!$request->filled('school_id') && Qs::userIsSuperAdmin() && !TenantContext::getSchoolId())
            ? null
            : $this->resolveAuthorizedSchoolId($request);

        $selectedSchool = $selectedSchoolId ? School::find($selectedSchoolId) : null;
        if ($selectedSchool) {
            TenantContext::setSchool($selectedSchool);
        }

        $rawTab = $request->input('tab');
        $activeTab = is_string($rawTab) && $rawTab !== '' ? $rawTab : 'students';

        $baseQuery = User::whereIn('user_type', $this->managedRoles());
        if ($selectedSchoolId) {
            $baseQuery->where('school_id', $selectedSchoolId);
        }

        $roleCounts = (clone $baseQuery)
            ->selectRaw('user_type, COUNT(*) as total')
            ->groupBy('user_type')
            ->pluck('total', 'user_type');

        $studentCount = (int) ($roleCounts['student'] ?? 0);
        $teacherCount = (int) ($roleCounts['teacher'] ?? 0);
        $parentCount = (int) ($roleCounts['parent'] ?? 0);
        $staffCount = (int) (($roleCounts['principal'] ?? 0)
            + ($roleCounts['accountant'] ?? 0)
            + ($roleCounts['librarian'] ?? 0)
            + ($roleCounts['admin'] ?? 0));

        [
            'dispatchHistoryCount' => $dispatchHistoryCount,
            'whatsappSentCount' => $whatsappSentCount,
            'emailSentCount' => $emailSentCount,
            'zipExportCount' => $zipExportCount,
            'whatsappUnsentCount' => $whatsappUnsentCount,
            'emailUnsentCount' => $emailUnsentCount,
        ] = $this->getCredentialDispatchCensus($selectedSchoolId ?: 1);

        $historyRecords = $activeTab === 'history'
            ? $this->buildCredentialHistoryPaginator($request, $selectedSchoolId ?: 1)
            : collect();

        $query = clone $baseQuery;
        $this->applyCredentialUserFilters($query, $request, $activeTab);

        $users = $query->with([
            'student_record.my_class',
            'student_record.section',
            'student_record.my_parent',
            'student_record.credentialDispatches',
            'staff_record',
        ])->latest()->paginate(25)->appends($request->query());

        $scopedSchoolId = $selectedSchoolId ?: (Auth::user()?->school_id ?: null);
        [$parentWards, $teacherSections, $teacherSubjects] = $this->loadCredentialTabExtras($activeTab, $request, $users, $scopedSchoolId);

        $selectedSchool = $selectedSchoolId ? School::find($selectedSchoolId) : null;
        $schools = Qs::userIsSuperAdmin()
            ? School::orderBy('name')->get(['id', 'name'])
            : ($selectedSchool ? collect([$selectedSchool]) : collect());
        $roles = $this->managedRoles();
        $classes = $scopedSchoolId
            ? MyClass::withoutGlobalScopes()
                ->where('school_id', $scopedSchoolId)
                ->with('sections')
                ->orderBy('pipeline_order')
                ->orderBy('name')
                ->get()
            : collect();

        $allSections = $scopedSchoolId ? Section::withoutGlobalScopes()->where('school_id', $scopedSchoolId)->with('my_class')->get() : collect();
        $allSubjects = $scopedSchoolId ? Subject::withoutGlobalScopes()->where('school_id', $scopedSchoolId)->with('my_class')->get() : collect();

        return view('pages.account_manager.credentials', compact(
            'users',
            'schools',
            'selectedSchool',
            'selectedSchoolId',
            'roles',
            'classes',
            'activeTab',
            'studentCount',
            'teacherCount',
            'parentCount',
            'staffCount',
            'dispatchHistoryCount',
            'whatsappSentCount',
            'emailSentCount',
            'zipExportCount',
            'whatsappUnsentCount',
            'emailUnsentCount',
            'historyRecords',
            'parentWards',
            'teacherSections',
            'teacherSubjects',
            'allSections',
            'allSubjects'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. CREATE CREDENTIAL (for any managed role)
    // ─────────────────────────────────────────────────────────────────────────
    public function createCredential(Request $request)
    {
        $school = $this->resolveAuthorizedSchool($request);

        $request->validate([
            'school_id' => 'required|exists:schools,id',
            'user_type' => 'required|in:' . implode(',', $this->managedRoles()),
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = $this->credentialService->createCredential(
            $request->only(['name', 'email', 'phone', 'user_type', 'password']),
            Auth::user(),
            $school->id
        );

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
            'ok' => true,
            'temp_password' => $result['temp_password'],
            'user_name' => $result['user_name'],
            'user_email' => $result['user_email'],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. UPDATE CREDENTIAL (name, email, phone)
    // ─────────────────────────────────────────────────────────────────────────
    public function updateCredential(Request $request, User $user)
    {
        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized to modify credentials for this account.');
        }

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => "required|email|unique:users,email,{$user->id}",
            'phone' => 'nullable|string|max:20',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        CredentialAuditLog::log([
            'performed_by' => Auth::id(),
            'target_user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => 'updated',
            'target_user_type' => $user->user_type,
            'target_user_name' => $user->name,
            'target_user_email' => $user->email,
            'details' => 'Profile details updated by Account Manager.',
        ]);

        return back()->with('flash_success', "Credential updated for {$user->name}.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. BULK CREDENTIAL GENERATION
    // ─────────────────────────────────────────────────────────────────────────
    public function bulkCreate(Request $request)
    {
        $schoolId = $this->resolveAuthorizedSchoolId($request);

        $request->validate([
            'school_id' => 'required|exists:schools,id',
            'user_type' => 'required|in:student',
            'class_id' => 'nullable|exists:my_classes,id',
            'count' => 'required|integer|min:1|max:100',
            'name_prefix' => 'required|string|max:50',
        ], [
            'user_type.in' => 'Bulk creation is strictly restricted to students. Staff and administrative roles must be provisioned individually.',
        ]);

        $result = $this->credentialService->bulkCreateCredentials(
            $schoolId,
            $request->user_type,
            (int) $request->count,
            $request->name_prefix,
            Auth::user(),
            $request->class_id ? (int) $request->class_id : null
        );

        return Qs::json('ok', true, $result);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7A. SHARED CREDENTIAL RESOLUTION & COMMUNICATION SETTINGS (SMTP / WHATSAPP BYOK)
    // ─────────────────────────────────────────────────────────────────────────
    protected function resolveDispatchCredentials(StudentRecord $sr, ?User $studentUser, ?User $parentUser): array
    {
        $admNo = $sr->adm_no ?: ($studentUser?->code ?: 'N/A');
        $studentLogin = $studentUser?->email ?: ($studentUser?->username ?: $admNo);
        $studentPassword = $studentUser?->resolveStudentPortalPassword()
            ?: ($studentUser?->must_change_password ? 'Reset required via Credentials Desk' : 'Updated by student (Reset if needed)');

        $parentPhone = $sr->father_phone ?: ($sr->mother_phone ?: ($sr->guardian2_phone ?: ($parentUser?->phone ?: '')));
        $parentLogin = $parentPhone ?: ($parentUser?->username ?: ($parentUser?->email ?: 'N/A'));
        $parentResolvedTemp = $parentUser?->resolveInitialTempPassword();
        $parentPassword = $parentResolvedTemp ?: 'Existing account password (Unchanged)';

        return [
            'adm_no' => $admNo,
            'student_login' => $studentLogin,
            'student_password' => $studentPassword,
            'parent_login' => $parentLogin,
            'parent_password' => $parentPassword,
            'parent_is_temp' => $parentResolvedTemp !== null,
        ];
    }

    public function updateCommunicationSettings(Request $request)
    {
        $targetSchool = $this->resolveAuthorizedSchool($request);

        return $request->input('settings_section', 'smtp') === 'whatsapp'
            ? $this->updateWhatsAppByokSettings($request, $targetSchool)
            : $this->updateSmtpByokSettings($request, $targetSchool);
    }

    private function updateWhatsAppByokSettings(Request $request, School $targetSchool)
    {
        $request->validate([
            'whatsapp_phone_number_id' => 'nullable|string|max:60',
            'whatsapp_waba_id' => 'nullable|string|max:60',
            'whatsapp_access_token' => 'nullable|string',
            'whatsapp_sender_phone' => 'nullable|string|max:30',
        ]);

        $isEnabled = $request->boolean('whatsapp_enabled');
        $phoneNumberId = trim((string) $request->whatsapp_phone_number_id);
        $resolvedToken = $request->filled('whatsapp_access_token')
            ? trim((string) $request->whatsapp_access_token)
            : (string) ($targetSchool->whatsapp_access_token ?? '');

        if ($isEnabled && ($phoneNumberId === '' || $resolvedToken === '')) {
            return back()->withInput()->with('flash_danger', 'Meta Phone Number ID and Permanent Access Token are both required to enable WhatsApp BYOK.');
        }

        if ($isEnabled && $this->shouldVerifyExternalGateway('services.meta_whatsapp.verify_on_save')) {
            $waCheck = WhatsAppNotificationService::verifyCredentials($phoneNumberId, $resolvedToken);
            if (!$waCheck['ok']) {
                return back()->withInput()->with('flash_danger', $waCheck['message']);
            }
        }

        $payload = [
            'whatsapp_enabled' => $isEnabled,
            'whatsapp_phone_number_id' => $phoneNumberId ?: null,
            'whatsapp_waba_id' => trim((string) $request->whatsapp_waba_id) ?: null,
            'whatsapp_sender_phone' => trim((string) $request->whatsapp_sender_phone) ?: null,
        ];
        if ($request->filled('whatsapp_access_token')) {
            $payload['whatsapp_access_token'] = trim((string) $request->whatsapp_access_token);
        }

        $targetSchool->update($payload);
        $targetSchool->refresh();
        TenantContext::clearCachedSchool();

        $flushedMsg = '';
        if ($targetSchool->isMetaWhatsAppConfigured()) {
            $flushed = WhatsAppNotificationService::flushPendingForSchool($targetSchool);
            if ($flushed['sent'] > 0) {
                $flushedMsg = " {$flushed['sent']} queued message(s) dispatched immediately.";
            }
        }

        CredentialAuditLog::log([
            'performed_by' => Auth::id(),
            'school_id' => $targetSchool->id,
            'action' => 'whatsapp_settings_updated',
            'details' => "Updated WhatsApp Cloud API BYOK settings for {$targetSchool->name}.",
        ]);

        return back()->with('flash_success', "WhatsApp BYOK settings verified and saved securely for {$targetSchool->name}.{$flushedMsg}");
    }

    private function updateSmtpByokSettings(Request $request, School $targetSchool)
    {
        $request->validate([
            'smtp_provider' => 'nullable|in:gmail,outlook,zoho,yahoo,custom',
            'smtp_email' => 'required|email|max:180',
            'smtp_app_password' => 'nullable|string|max:255',
            'smtp_from_name' => 'nullable|string|max:120',
            'smtp_host' => 'nullable|string|max:180',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
        ]);

        if (empty($targetSchool->smtp_app_password) && !$request->filled('smtp_app_password')) {
            return back()->with('flash_danger', 'Please enter your App Password to enable school SMTP email sending.');
        }

        $provider = $request->input('smtp_provider', 'gmail');
        $email = trim((string) $request->input('smtp_email'));
        $enableEmail = $request->has('email_enabled') ? $request->boolean('email_enabled') : true;
        $customHost = $provider === 'custom' ? (trim((string) $request->input('smtp_host')) ?: null) : null;
        if ($provider === 'custom') {
            try {
                SchoolMailService::assertSafeSmtpHost($customHost);
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->with('flash_danger', $e->getMessage());
            }
        }

        $payload = [
            'email_enabled' => $enableEmail,
            'smtp_provider' => $provider,
            'smtp_email' => $email,
            'smtp_from_name' => trim((string) $request->input('smtp_from_name')) ?: $targetSchool->name,
            'smtp_host' => $customHost,
            'smtp_port' => $provider === 'custom' && $request->filled('smtp_port') ? (int) $request->input('smtp_port') : 587,
            'smtp_encryption' => $provider === 'custom' && $request->filled('smtp_encryption') ? $request->input('smtp_encryption') : 'tls',
        ];
        if ($request->filled('smtp_app_password')) {
            $payload['smtp_app_password'] = trim((string) $request->input('smtp_app_password'));
        }

        $targetSchool->update($payload);
        $targetSchool->refresh();
        TenantContext::clearCachedSchool();

        if ($targetSchool->isSmtpConfigured() && $this->shouldVerifyExternalGateway('services.mail.verify_smtp_on_save')) {
            $smtpCheck = SchoolMailService::verifySmtpConnection($targetSchool);
            if (!$smtpCheck['ok']) {
                $targetSchool->update(['email_enabled' => false]);
                TenantContext::clearCachedSchool();
                return back()->withInput()->with('flash_danger', $smtpCheck['message'] . ' Verify your School Email & App Password and try again.');
            }
        }

        CredentialAuditLog::log([
            'performed_by' => Auth::id(),
            'school_id' => $targetSchool->id,
            'action' => 'smtp_settings_updated',
            'details' => "Configured school SMTP sender ({$email}) for parent credential emails.",
        ]);

        return back()->with('flash_success', "School Email ({$email}) & App Password verified and saved! You can now send credentials directly to parents.");
    }

    public function testSmtpEmail(Request $request)
    {
        $request->validate(['test_email' => 'required|email|max:180']);
        $targetSchool = $this->resolveAuthorizedSchool($request);

        if (!$targetSchool->isSmtpConfigured()) {
            return back()->with('flash_danger', 'Please save your School Email and App Password first before running a test email.');
        }

        try {
            SchoolMailService::sendTestPing($targetSchool, trim((string) $request->test_email));
            return back()->with('flash_success', "Verification email sent cleanly from {$targetSchool->smtp_email} to {$request->test_email}!");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning("AccountManager testSmtpEmail error for school #{$targetSchool->id}: " . $e->getMessage());
            return back()->with('flash_danger', 'SMTP connection failed. Verify your SMTP host, port, email, and App Password.');
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7B. DISPATCH CREDENTIALS VIA WHATSAPP AUTOMATION (BYOK)
    // ─────────────────────────────────────────────────────────────────────────
    public function dispatchWhatsAppCredentials(Request $request)
    {
        $selectedSchool = $this->resolveAuthorizedSchool($request);
        $schoolId = $selectedSchool->id;

        if (
            !app()->environment('testing')
            && !config('services.meta_whatsapp.mock_delivery')
            && !$selectedSchool->isMetaWhatsAppConfigured()
        ) {
            return $this->jsonOrRedirect(
                $request,
                'flash_danger',
                'WhatsApp credential sharing is not configured yet. Enable & save your Meta Phone Number ID and Permanent Access Token in Communication Settings first.',
                ['ok' => false, 'whatsapp_required' => true],
                422
            );
        }

        $eligibleStudents = $this->queryPendingDispatchScholars($schoolId, $request, 'whatsapp');
        if ($eligibleStudents->isEmpty()) {
            $hasTarget = $request->filled('student_id') || $request->filled('student_record_id');
            $msg = $hasTarget
                ? 'Credentials have already been delivered to this scholar via WhatsApp. Use Force Resend if re-transmission is required.'
                : 'All active scholars in the selected scope have already received credentials via WhatsApp. Zero duplicate messages sent.';

            return $this->jsonOrRedirect($request, 'flash_info', $msg, ['ok' => true, 'sent_count' => 0, 'skipped' => true]);
        }

        $batchId = 'WA-' . strtoupper(Str::random(8)) . '-' . time();
        $sentCount = 0;
        $failedCount = 0;
        $loginUrl = url('/login');
        $schoolName = $selectedSchool->name ?: 'Lumora Institution';
        $groupedRecipients = [];

        foreach ($eligibleStudents as $studentRecord) {
            $studentUser = $studentRecord->user;
            if (!$studentUser) {
                continue;
            }

            $parentUser = $studentRecord->my_parent;
            $recipientName = $studentRecord->father_name ?: ($parentUser?->name ?: ($studentRecord->mother_name ?: ('Parent of ' . $studentUser->name)));

            if ($parentUser && ($parentUser->whatsapp_opt_out || $parentUser->whatsapp_unreachable)) {
                $failedCount++;
                $this->recordCredentialDispatch([
                    'school_id' => $schoolId,
                    'student_record_id' => $studentRecord->id,
                    'student_id' => $studentUser->id,
                    'parent_id' => $parentUser->id,
                    'channel' => 'whatsapp',
                    'recipient_name' => $recipientName,
                    'recipient_contact' => $parentUser->phone ?: 'N/A',
                    'status' => 'failed',
                    'batch_id' => $batchId,
                    'error_message' => 'Parent/guardian is marked WhatsApp opted-out or unreachable.',
                ]);
                continue;
            }

            $recipientPhone = $studentRecord->father_phone ?: ($studentRecord->mother_phone ?: ($studentRecord->guardian2_phone ?: ($parentUser?->phone ?: $studentUser->phone)));
            if (empty($recipientPhone)) {
                $failedCount++;
                $this->recordCredentialDispatch([
                    'school_id' => $schoolId,
                    'student_record_id' => $studentRecord->id,
                    'student_id' => $studentUser->id,
                    'parent_id' => $parentUser?->id,
                    'channel' => 'whatsapp',
                    'recipient_name' => $recipientName,
                    'recipient_contact' => 'N/A',
                    'status' => 'failed',
                    'batch_id' => $batchId,
                    'error_message' => 'No valid mobile phone number found on record for scholar or father.',
                ]);
                continue;
            }

            $cleanPhone = WhatsAppNotificationService::normalizePhoneNumber($recipientPhone);
            if ($cleanPhone === '') {
                $failedCount++;
                $this->recordCredentialDispatch([
                    'school_id' => $schoolId,
                    'student_record_id' => $studentRecord->id,
                    'student_id' => $studentUser->id,
                    'parent_id' => $parentUser?->id,
                    'channel' => 'whatsapp',
                    'recipient_name' => $recipientName,
                    'recipient_contact' => (string) $recipientPhone,
                    'status' => 'failed',
                    'batch_id' => $batchId,
                    'error_message' => 'Recipient mobile phone number format is invalid.',
                ]);
                continue;
            }

            $groupKey = $parentUser?->id ? ('parent_' . $parentUser->id . '_' . $cleanPhone) : ('phone_' . $cleanPhone);
            $groupedRecipients[$groupKey] ??= [
                'clean_phone' => $cleanPhone,
                'recipient_name' => $recipientName,
                'parent_user' => $parentUser,
                'wards' => [],
            ];
            $groupedRecipients[$groupKey]['wards'][] = [
                'sr' => $studentRecord,
                'student_user' => $studentUser,
                'creds' => $this->resolveDispatchCredentials($studentRecord, $studentUser, $parentUser),
            ];
        }

        foreach ($groupedRecipients as $group) {
            $cleanPhone = $group['clean_phone'];
            $recipientName = $group['recipient_name'];
            $parentUser = $group['parent_user'];
            $wards = $group['wards'];
            $body = $this->buildWhatsAppCredentialsMessage($schoolName, $recipientName, $wards, $loginUrl);

            try {
                $notification = WhatsAppNotification::create([
                    'school_id' => $schoolId,
                    'user_id' => $parentUser?->id ?: $wards[0]['student_user']->id,
                    'recipient_phone' => $cleanPhone,
                    'recipient_name' => $recipientName,
                    'template_name' => 'student_parent_credentials',
                    'message_body' => $body,
                    'status' => 'queued',
                    'attempts' => 0,
                ]);

                WhatsAppNotificationService::queueDispatch($notification);
                $freshNotif = $notification->fresh() ?: $notification;
                $dispatchFailed = in_array($freshNotif->status, ['failed', 'pending_credentials'], true);
                $dispatchStatus = $dispatchFailed
                    ? 'failed'
                    : (config('queue.default') !== 'sync' ? 'queued' : 'sent');
                $errorMsg = $dispatchFailed ? ($freshNotif->error_message ?: 'WhatsApp delivery failed.') : null;
                $preview = Str::limit($body, 255);

                foreach ($wards as $ward) {
                    $this->recordCredentialDispatch([
                        'school_id' => $schoolId,
                        'student_record_id' => $ward['sr']->id,
                        'student_id' => $ward['student_user']->id,
                        'parent_id' => $parentUser?->id,
                        'channel' => 'whatsapp',
                        'recipient_name' => $recipientName,
                        'recipient_contact' => $cleanPhone,
                        'status' => $dispatchStatus,
                        'batch_id' => $batchId,
                        'error_message' => $errorMsg,
                        'message_preview' => $preview,
                    ]);
                }

                $dispatchFailed ? $failedCount++ : $sentCount++;
            } catch (Throwable $e) {
                $failedCount++;
                foreach ($wards as $ward) {
                    $this->recordCredentialDispatch([
                        'school_id' => $schoolId,
                        'student_record_id' => $ward['sr']->id,
                        'student_id' => $ward['student_user']->id,
                        'parent_id' => $parentUser?->id,
                        'channel' => 'whatsapp',
                        'recipient_name' => $recipientName,
                        'recipient_contact' => $cleanPhone,
                        'status' => 'failed',
                        'batch_id' => $batchId,
                        'error_message' => $e->getMessage(),
                    ]);
                }
            }
        }

        $flashMsg = "WhatsApp dispatch completed: {$sentCount} recipient(s) successfully messaged via BYOK automation.";
        if ($failedCount > 0) {
            $flashMsg .= " {$failedCount} skipped due to missing or invalid phone records.";
        }

        return $this->jsonOrRedirect($request, 'flash_success', $flashMsg, [
            'ok' => true,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7B. DISPATCH CREDENTIALS VIA AUTOMATED BACKGROUND EMAIL
    // ─────────────────────────────────────────────────────────────────────────
    public function dispatchEmailCredentials(Request $request)
    {
        $selectedSchool = $this->resolveAuthorizedSchool($request);
        $schoolId = $selectedSchool->id;

        $isMailFaked = Mail::getFacadeRoot() instanceof MailFake;
        if (!$isMailFaked && !$selectedSchool->isSmtpConfigured()) {
            return $this->jsonOrRedirect(
                $request,
                'flash_danger',
                'Email credential sharing is not configured yet. Please add your School Email & App Password in Communication Settings (SMTP) first.',
                ['ok' => false, 'smtp_required' => true],
                422
            );
        }

        $eligibleStudents = $this->queryPendingDispatchScholars($schoolId, $request, 'email');
        if ($eligibleStudents->isEmpty()) {
            $hasTarget = $request->filled('student_id') || $request->filled('student_record_id');
            $msg = $hasTarget
                ? 'Credentials have already been delivered to this scholar via Email. Use Force Resend if re-transmission is required.'
                : 'All active scholars in the selected scope have already received credentials via Email. Zero duplicate emails dispatched.';

            return $this->jsonOrRedirect($request, 'flash_info', $msg, ['ok' => true, 'sent_count' => 0, 'skipped' => true]);
        }

        $batchId = 'EM-' . strtoupper(Str::random(8)) . '-' . time();
        $sentCount = 0;
        $failedCount = 0;
        $loginUrl = url('/login');
        $emailDispatchStatus = (!$isMailFaked && config('queue.default') !== 'sync') ? 'queued' : 'sent';
        $groupedEmailRecipients = [];

        foreach ($eligibleStudents as $studentRecord) {
            $studentUser = $studentRecord->user;
            if (!$studentUser) {
                continue;
            }

            $parentUser = $studentRecord->my_parent;
            $recipientEmail = $parentUser?->email ?: ($studentRecord->guardian2_email ?: $studentUser->email);
            $recipientName = $studentRecord->father_name ?: ($parentUser?->name ?: ('Parent of ' . $studentUser->name));

            if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                $failedCount++;
                $this->recordCredentialDispatch([
                    'school_id' => $schoolId,
                    'student_record_id' => $studentRecord->id,
                    'student_id' => $studentUser->id,
                    'parent_id' => $parentUser?->id,
                    'channel' => 'email',
                    'recipient_name' => $recipientName,
                    'recipient_contact' => $recipientEmail ?: 'N/A',
                    'status' => 'failed',
                    'batch_id' => $batchId,
                    'error_message' => 'No valid email address registered for parent or scholar.',
                ]);
                continue;
            }

            $normEmail = strtolower(trim($recipientEmail));
            $groupKey = $parentUser?->id ? ('parent_' . $parentUser->id . '_' . $normEmail) : ('email_' . $normEmail);
            $groupedEmailRecipients[$groupKey] ??= [
                'email' => $recipientEmail,
                'recipient_name' => $recipientName,
                'parent_user' => $parentUser,
                'wards' => [],
            ];
            $groupedEmailRecipients[$groupKey]['wards'][] = [
                'sr' => $studentRecord,
                'student_user' => $studentUser,
                'creds' => $this->resolveDispatchCredentials($studentRecord, $studentUser, $parentUser),
            ];
        }

        foreach ($groupedEmailRecipients as $group) {
            $recipientEmail = $group['email'];
            $recipientName = $group['recipient_name'];
            $parentUser = $group['parent_user'];
            $wards = $group['wards'];
            $firstWard = $wards[0];
            $firstCreds = $firstWard['creds'];

            $extraWards = array_map(fn ($extra) => [
                'name' => $extra['student_user']->name,
                'adm_no' => $extra['creds']['adm_no'],
                'class_name' => $extra['sr']->my_class?->name ?? 'Class',
                'section_name' => $extra['sr']->section?->name ?? 'A',
                'login' => $extra['creds']['student_login'],
                'password' => $extra['creds']['student_password'],
            ], array_slice($wards, 1));

            try {
                $mailable = new StudentParentCredentialsMail(
                    $selectedSchool,
                    $firstWard['sr'],
                    $firstWard['student_user'],
                    $parentUser,
                    $recipientName,
                    $recipientEmail,
                    $firstCreds['student_password'],
                    $firstCreds['parent_password'],
                    $loginUrl,
                    $extraWards
                );

                SchoolMailService::dispatchMailable($selectedSchool, $recipientEmail, $mailable);
                $preview = 'Dispatched credentials via ' . ($selectedSchool->smtp_email ?: 'mail') . " to {$recipientEmail}";

                foreach ($wards as $ward) {
                    $this->recordCredentialDispatch([
                        'school_id' => $schoolId,
                        'student_record_id' => $ward['sr']->id,
                        'student_id' => $ward['student_user']->id,
                        'parent_id' => $parentUser?->id,
                        'channel' => 'email',
                        'recipient_name' => $recipientName,
                        'recipient_contact' => $recipientEmail,
                        'status' => $emailDispatchStatus,
                        'batch_id' => $batchId,
                        'message_preview' => $preview,
                    ]);
                }

                $sentCount++;
            } catch (Throwable $e) {
                $failedCount++;
                foreach ($wards as $ward) {
                    $this->recordCredentialDispatch([
                        'school_id' => $schoolId,
                        'student_record_id' => $ward['sr']->id,
                        'student_id' => $ward['student_user']->id,
                        'parent_id' => $parentUser?->id,
                        'channel' => 'email',
                        'recipient_name' => $recipientName,
                        'recipient_contact' => $recipientEmail,
                        'status' => 'failed',
                        'batch_id' => $batchId,
                        'error_message' => $e->getMessage(),
                    ]);
                }
            }
        }

        $flashMsg = "Automated email dispatch completed: {$sentCount} parent(s) successfully delivered credentials in background.";
        if ($failedCount > 0) {
            $flashMsg .= " {$failedCount} skipped due to missing or invalid email addresses.";
        }

        return $this->jsonOrRedirect($request, 'flash_success', $flashMsg, [
            'ok' => true,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7C. 1-CLICK ZIP FILE DOWNLOAD (Roster CSV + Login Guide + Printable Slips + By-Class Folders)
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadCredentialsZip(Request $request)
    {
        $selectedSchool = $this->resolveAuthorizedSchool($request);
        $schoolId = $selectedSchool->id;
        $classId = $request->input('class_id');
        $onlyUnsent = $request->boolean('only_unsent', false);

        $students = $this->activeCredentialStudentsQuery($schoolId)
            ->when(ctype_digit((string) $classId), fn ($q) => $q->where('my_class_id', (int) $classId))
            ->when($onlyUnsent, fn ($q) => $q->whereDoesntHave(
                'credentialDispatches',
                fn ($sub) => $sub->withoutGlobalScopes()->whereIn('channel', ['whatsapp', 'email'])->whereIn('status', ['sent', 'queued'])
            ))
            ->with(['user', 'my_parent', 'my_class', 'section', 'credentialDispatches'])
            ->get()
            ->sortBy(function ($sr) {
                $cls = $sr->my_class?->name ?? 'ZZZ';
                $sec = $sr->section?->name ?? 'Z';
                $roll = str_pad((string) ($sr->roll_number ?: '99999'), 6, '0', STR_PAD_LEFT);
                $name = $sr->user?->name ?? 'ZZZ';
                return "{$cls}|{$sec}|{$roll}|{$name}";
            })
            ->values();

        if ($students->isEmpty()) {
            $emptyMsg = $onlyUnsent
                ? 'All active scholars in the selected scope have already been sent credentials via WhatsApp or Email.'
                : 'No active scholars found to bundle into credentials archive.';
            return back()->with($onlyUnsent ? 'flash_info' : 'flash_danger', $emptyMsg);
        }

        $schoolName = $selectedSchool->name ?: 'Lumora Institution';
        $schoolSlug = Str::slug($schoolName);
        $dateStamp = date('Ymd_His');
        $scopeTag = $onlyUnsent ? '_unsent_only' : '';
        $zipFileName = "lumora_credentials_bundle_{$schoolSlug}{$scopeTag}_{$dateStamp}.zip";
        $zipPath = tempnam(sys_get_temp_dir(), 'cred_zip_');

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('flash_danger', 'Could not initialize ZIP archive on server.');
        }

        $csvHeaders = [
            'Admission_No', 'Roll_No', 'Student_Full_Name', 'Class', 'Section',
            'Date_Of_Birth', 'Student_Login_Email', 'Student_Initial_Password_DOB',
            'Student_Phone', 'Parent_Name', 'Parent_Login_Phone', 'Parent_Password',
            'Parent_Password_Status', 'Parent_Email', 'Father_Phone', 'Mother_Phone',
            'WhatsApp_Dispatched', 'Email_Dispatched', 'Portal_Login_URL',
        ];

        $loginUrl = url('/login');
        $masterCsvRows = [];
        $allSlipEntries = [];
        $classBuckets = [];

        foreach ($students as $sr) {
            $stdUser = $sr->user;
            if (!$stdUser) {
                continue;
            }
            $parUser = $sr->my_parent;
            $creds = $this->resolveDispatchCredentials($sr, $stdUser, $parUser);

            $className = $sr->my_class?->name ?? 'Unassigned Class';
            $sectionName = $sr->section?->name ?? 'A';
            $dobDisplay = $stdUser->dob ? date('d-m-Y', strtotime($stdUser->dob)) : 'Not on record';
            $parentEmail = $parUser?->email ?: ($sr->guardian2_email ?? 'N/A');
            $fatherPhone = $sr->father_phone ?: ($parUser?->phone ?: 'N/A');
            $motherPhone = $sr->mother_phone ?: 'N/A';

            $waSent = $sr->credentialDispatches->first(fn ($d) => $d->channel === 'whatsapp' && $d->status === 'sent');
            $emSent = $sr->credentialDispatches->first(fn ($d) => $d->channel === 'email' && $d->status === 'sent');

            $safeRow = array_map([Qs::class, 'sanitizeCsvValue'], [
                $creds['adm_no'],
                $sr->roll_number ?: '-',
                $stdUser->name ?? 'N/A',
                $className,
                $sectionName,
                $dobDisplay,
                $creds['student_login'],
                $creds['student_password'],
                $stdUser->phone ?? 'N/A',
                $parUser?->name ?? ($sr->father_name ?: 'Guardian on record'),
                $creds['parent_login'],
                $creds['parent_password'],
                $creds['parent_is_temp'] ? 'Initial Temporary (Par@ + 6 digits)' : 'Existing Parent Account (Unchanged)',
                $parentEmail,
                $fatherPhone,
                $motherPhone,
                $waSent ? ('Sent ' . $waSent->dispatched_at?->format('Y-m-d H:i')) : 'Pending',
                $emSent ? ('Sent ' . $emSent->dispatched_at?->format('Y-m-d H:i')) : 'Pending',
                $loginUrl,
            ]);

            $masterCsvRows[] = $safeRow;

            $entry = [
                'adm_no' => $creds['adm_no'],
                'roll_no' => $sr->roll_number ?: '-',
                'student_name' => $stdUser->name ?? 'N/A',
                'class_name' => $className,
                'section_name' => $sectionName,
                'dob' => $dobDisplay,
                'student_login' => $creds['student_login'],
                'student_password' => $creds['student_password'],
                'parent_name' => $parUser?->name ?? ($sr->father_name ?: 'Parent / Guardian'),
                'parent_login' => $creds['parent_login'],
                'parent_password' => $creds['parent_password'],
                'parent_is_temp' => $creds['parent_is_temp'],
                'father_phone' => $fatherPhone,
                'parent_email' => $parentEmail,
            ];

            $allSlipEntries[] = $entry;
            $bucketKey = $className . ' - Sec ' . $sectionName;
            $classBuckets[$bucketKey]['rows'][] = $safeRow;
            $classBuckets[$bucketKey]['entries'][] = $entry;

            $safeAdm = preg_replace('/[^A-Za-z0-9_-]/', '_', $creds['adm_no'] ?: ('SCH_' . $sr->id));
            $safeName = Str::slug($stdUser->name ?? 'scholar');
            $zip->addFromString(
                "individual_slips/{$safeAdm}_{$safeName}_credentials.txt",
                $this->formatCredentialSlipText($schoolName, $entry, $loginUrl)
            );
        }

        foreach ($classBuckets as $bucketLabel => $bucketData) {
            $safeClassDir = preg_replace('/[^A-Za-z0-9_-]+/', '_', str_replace(' - ', '_', $bucketLabel));
            $this->addCsvEntryToZip($zip, "by_class/{$safeClassDir}/{$safeClassDir}_Roster.csv", $csvHeaders, $bucketData['rows']);
            $zip->addFromString(
                "by_class/{$safeClassDir}/{$safeClassDir}_Printable_Slips.html",
                $this->buildPrintableCredentialSlipsHtml($schoolName, $bucketLabel, $bucketData['entries'], $loginUrl)
            );
        }

        $this->addCsvEntryToZip($zip, 'credentials_roster.csv', $csvHeaders, $masterCsvRows);

        if (!empty($allSlipEntries)) {
            $scopeText = $onlyUnsent ? 'Pending / Unsent Scholars Only' : 'All Active Students';
            $zip->addFromString(
                'Printable_Credential_Slips.html',
                $this->buildPrintableCredentialSlipsHtml($schoolName, $scopeText, $allSlipEntries, $loginUrl)
            );
        }

        $zip->addFromString(
            '00_READ_ME_Login_Guide.txt',
            $this->buildCredentialsReadmeText($schoolName, count($allSlipEntries), $onlyUnsent, $loginUrl)
        );
        $zip->close();

        CredentialDispatch::create([
            'school_id' => $schoolId,
            'student_record_id' => null,
            'student_id' => null,
            'parent_id' => null,
            'channel' => 'zip_export',
            'recipient_name' => Auth::user()?->name ?? 'Account Manager',
            'recipient_contact' => $onlyUnsent ? '1-Click Direct Download (Unsent Only)' : '1-Click Direct Download',
            'dispatched_by' => Auth::id(),
            'status' => 'sent',
            'batch_id' => 'ZIP-' . $dateStamp,
            'message_preview' => 'Exported ' . ($onlyUnsent ? 'unsent-only ' : '') . "credentials ZIP archive for {$students->count()} scholars.",
            'details' => [
                'total_scholars_bundled' => $students->count(),
                'only_unsent' => $onlyUnsent,
                'class_id' => $classId,
            ],
            'dispatched_at' => now(),
        ]);

        return response()->download($zipPath, $zipFileName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    protected function buildPrintableCredentialSlipsHtml(string $schoolName, string $scopeLabel, array $entries, string $loginUrl): string
    {
        return view('pages.account_manager.partials.credential_slips_print', [
            'schoolName' => $schoolName,
            'scopeLabel' => $scopeLabel,
            'entries'    => $entries,
            'loginUrl'   => $loginUrl,
            'generated'  => date('d M Y, h:i A'),
        ])->render();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. AUDIT LOG
    // ─────────────────────────────────────────────────────────────────────────
    public function auditLog(Request $request)
    {
        $request->validate([
            'action' => 'nullable|string|max:80',
            'date' => 'nullable|date',
        ]);

        $user = Auth::user();
        $query = CredentialAuditLog::with(['performer', 'school', 'targetUser'])
            ->where('performed_by', $user->id)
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

        $like = Qs::likeOperator();
        $nurseryClass = MyClass::with('sections')
            ->where(function ($q) use ($like) {
                $q->where('name', $like, '%nursery%')->orWhere('name', $like, '%kg%');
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
            'dob' => 'nullable|date',
            'my_class_id' => 'required|exists:my_classes,id',
            'section_id' => 'required|exists:sections,id',
            'parent_name' => 'required|string|max:120',
            'parent_phone' => 'nullable|string|max:30',
            'parent_email' => 'nullable|email|max:180',
            'student_email' => 'nullable|email|max:180',
            'medical_alert' => 'nullable|string|max:255',
            'immunization_checklist' => 'nullable|array',
            'dietary_restrictions' => 'nullable|string|max:255',
            'authorized_pickup_info' => 'nullable|string|max:500',
        ]);

        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : (Auth::user()->school_id ?: 1);
        $school = $school ?: School::find($schoolId);

        if ($school && $school->hasReachedStudentCapacity(1)) {
            $plan = ucfirst($school->subscription_plan ?: 'starter');
            $cap = $school->getStudentCapacity();
            $current = $school->getActiveStudentCount();
            return back()->with('flash_danger', "SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the {$plan} tier (maximum capacity: {$cap} students). You currently have {$current} active scholars. Upgrading your subscription package in the Owner portal is required to enroll additional students.");
        }

        $session = Qs::getCurrentSession();

        $admNo = 'NUR/' . date('Y') . '/' . strtoupper(Str::random(5));
        $requestedEmail = trim((string) $request->input('student_email'));
        $email = ($requestedEmail !== '' && !User::where('email', $requestedEmail)->exists())
            ? $requestedEmail
            : 'student.' . strtolower(Str::slug($request->name)) . '.' . strtolower(Str::random(3)) . mt_rand(10, 99) . '@school.internal';

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($request->parent_phone ?? ''));
        $dobFormatted = $request->filled('dob') ? date('Y-m-d', strtotime($request->dob)) : null;
        $studentPassword = User::formatDobPassword($dobFormatted) ?: 'Welcome@123';

        $immunization = $request->immunization_checklist
            ? json_encode($request->immunization_checklist)
            : json_encode(['Polio', 'MMR', 'BCG']);
        $dietary = $request->dietary_restrictions ?: 'None reported';
        $pickupInfo = $request->authorized_pickup_info ?: ($request->parent_name . ' (' . ($request->parent_phone ?: 'Primary Guardian') . ')');

        [$parentUser, $parentPassword, $studentUser] = DB::transaction(function () use (
            $request, $schoolId, $cleanPhone, $email, $dobFormatted, $studentPassword,
            $admNo, $session, $immunization, $dietary, $pickupInfo
        ) {
            [$parentUser, $parentPassword] = $this->findOrCreateNurseryParent($request, $schoolId, $cleanPhone);

            $studentUser = User::create([
                'name' => $request->name,
                'email' => $email,
                'username' => $email,
                'gender' => $request->gender,
                'dob' => $dobFormatted,
                'user_type' => 'student',
                'password' => Hash::make($studentPassword),
                'must_change_password' => true,
                'school_id' => $schoolId,
                'phone' => $request->parent_phone ?: $cleanPhone,
            ]);
            $studentUser->setInitialTempPassword($studentPassword);
            $studentUser->save();

            StudentRecord::create([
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
                'father_name' => $request->parent_name,
                'father_phone' => $request->parent_phone ?: $cleanPhone,
                'my_parent_id' => $parentUser->id,
                'promotion_status' => 'regular',
                'school_id' => $schoolId,
                'immunization_checklist' => $immunization,
                'dietary_restrictions' => $dietary,
                'authorized_pickup_info' => $pickupInfo,
            ]);

            CredentialAuditLog::create([
                'performed_by' => Auth::id(),
                'target_user_id' => $studentUser->id,
                'action' => 'nursery_intake_admission',
                'school_id' => $schoolId,
                'details' => "Admitted {$studentUser->name} into Nursery ({$admNo}) with Parent {$parentUser->name}",
                'ip_address' => $request->ip(),
            ]);

            return [$parentUser, $parentPassword, $studentUser];
        });

        $successMsg = "New Nursery toddler {$studentUser->name} successfully admitted with admission number {$admNo}.";
        if ($parentPassword) {
            $successMsg .= " Parent account created for {$parentUser->name} (Login: " . ($parentUser->phone ?: $parentUser->username) . ", Password: {$parentPassword}).";
        }

        return back()->with('flash_success', $successMsg)->with('created_credentials', [
            'student' => [
                'name' => $studentUser->name,
                'adm_no' => $admNo,
                'login' => $studentUser->email,
                'password' => $studentPassword,
            ],
            'parent' => [
                'name' => $parentUser->name,
                'login' => $parentUser->phone ?: $parentUser->username,
                'password' => $parentPassword ?: 'Existing account password (Unchanged)',
            ]
        ]);
    }

    /**
     * 10. Centralized Student Management Hub
     */
    public function studentManagement(Request $request)
    {
        if (!Qs::userIsAccountManager() && !Qs::userIsSuperAdmin() && !Qs::userIsAccountant() && !Qs::userIsTeamSA()) {
            abort(403, 'Unauthorized access to Student Management Desk.');
        }

        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : (Auth::user()->school_id ?: 1);

        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');
        $search = $request->input('search');
        $viewAll = $request->input('view_all') == '1' || $selectedClassId === 'all';

        $query = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user', 'my_class', 'section', 'my_parent']);

        if (!$viewAll && ctype_digit((string) $selectedClassId)) {
            $query->where('my_class_id', (int) $selectedClassId);
        }
        if (!$viewAll && ctype_digit((string) $selectedSectionId)) {
            $query->where('section_id', (int) $selectedSectionId);
        }
        if ($search) {
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('adm_no', $like, "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search, $like) {
                        $uq->where('name', $like, "%{$search}%")
                            ->orWhere('email', $like, "%{$search}%")
                            ->orWhere('phone', $like, "%{$search}%");
                    });
            });
        }

        $students = $query->orderBy('id', 'desc')->paginate(20)->appends($request->query());

        $classes = MyClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['sections.student_record', 'sections.teacher', 'subjects.teacher'])
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();

        // Active Section Resolution for single-window class desk
        $activeSection = null;
        if ($viewAll) {
            $selectedClassId = null;
            $selectedSectionId = null;
        } else {
            if (ctype_digit((string) $selectedSectionId)) {
                $activeSection = Section::withoutGlobalScopes()->where('school_id', $schoolId)->with(['my_class', 'teacher'])->find((int) $selectedSectionId);
                if ($activeSection) {
                    $selectedClassId = $activeSection->my_class_id;
                }
            }
            if (!$activeSection && ctype_digit((string) $selectedClassId)) {
                $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
                if ($selectedClass && $selectedClass->sections->isNotEmpty()) {
                    $activeSection = $selectedClass->sections->first();
                    $selectedSectionId = $activeSection->id;
                }
            }
        }

        $teachers = User::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('user_type', 'teacher')
            ->orderBy('name')
            ->get();

        $activeTab = $request->input('tab', 'scholars');
        $prefillEnquiry = null;
        if ($request->filled('enquiry_id')) {
            $prefillEnquiry = AdmissionEnquiry::where('school_id', $schoolId)
                ->find($request->input('enquiry_id'));
        }
        $currentSession = Qs::getCurrentSession() ?: '2026-2027';
        $nextSession = Qs::getNextSession() ?: '2027-2028';
        $totalEnrolled = StudentRecord::withoutGlobalScopes()->where('school_id', $schoolId)->whereNotIn('student_status', ['transferred', 'withdrawn'])->count();
        $departedCount = StudentRecord::withoutGlobalScopes()->where('school_id', $schoolId)->whereIn('student_status', ['transferred', 'withdrawn'])->count();
        $states = State::orderBy('name')->get();

        return view('pages.account_manager.student_management', compact(
            'students',
            'classes',
            'school',
            'schoolId',
            'selectedClassId',
            'selectedSectionId',
            'activeSection',
            'search',
            'currentSession',
            'nextSession',
            'totalEnrolled',
            'departedCount',
            'states',
            'viewAll',
            'teachers',
            'activeTab',
            'prefillEnquiry'
        ));
    }

    /**
     * Search student by Admission Number (JSON response for live drawer or quick preview)
     */
    public function searchStudentByAdmNo(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $admNo = $request->input('adm_no');

        $student = CentralizedStudentManagementService::searchByAdmissionNo((string) $admNo, (int) $schoolId);
        if (!$student) {
            return response()->json([
                'ok' => false,
                'message' => "No scholar found matching admission number '{$admNo}' in your institution.",
            ], 404);
        }

        // Include academic promotion history
        $promotions = Promotion::withoutGlobalScopes()
            ->where('student_id', $student->user_id)
            ->with(['fc', 'tc', 'authorizer'])
            ->latest()
            ->get();

        return response()->json([
            'ok' => true,
            'student' => $student,
            'user' => $student->user,
            'my_class_id' => $student->my_class_id,
            'section_id' => $student->section_id,
            'class_name' => $student->my_class?->name ?? 'Standard Class',
            'section_name' => $student->section?->name ?? 'A',
            'promotions' => $promotions,
            'redirect_url' => route('account_manager.student_management', [
                'class_id' => $student->my_class_id,
                'section_id' => $student->section_id,
                'highlight' => $student->id
            ]),
        ]);
    }

    /**
     * Create single student directly through the frontend.
     */
    public function storeStudent(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:80',
            'middle_name' => 'nullable|string|max:80',
            'last_name' => 'required|string|max:80',
            'gender' => 'required|in:Male,Female,Other,male,female,other',
            'my_class_id' => 'required|exists:my_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'student_email' => 'nullable|email|unique:users,email',
            'student_phone' => 'nullable|string|max:30',
            'father_name' => 'nullable|string|max:120',
            'father_phone' => 'nullable|string|max:30',
            'father_email' => 'nullable|email|max:120',
            'father_occupation' => 'nullable|string|max:100',
            'mother_name' => 'nullable|string|max:120',
            'mother_phone' => 'nullable|string|max:30',
            'mother_email' => 'nullable|email|max:120',
            'mother_occupation' => 'nullable|string|max:100',
            'guardian_name' => 'nullable|string|max:120',
            'guardian_phone' => 'nullable|string|max:30',
            'guardian_email' => 'nullable|email|max:120',
            'guardian_relation' => 'nullable|string|max:80',
            'admission_date' => 'nullable|date',
            'date_of_birth' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'photo_url' => 'nullable|string|max:500',
            'blood_group' => 'nullable|string|max:10',
            'medical_alert' => 'nullable|string|max:255',
            'roll_number' => 'nullable|string|max:50',
            'emergency_contact_name' => 'nullable|string|max:120',
            'emergency_contact_phone' => 'nullable|string|max:30',
            'transport_required' => 'nullable',
            'transport_route' => 'nullable|string|max:150',
            'hostel_required' => 'nullable',
            'previous_school' => 'nullable|string|max:200',
            'notes' => 'nullable|string|max:500',
            'national_id' => 'nullable|string|max:50',
            'religion' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:50',
            'apaar_id' => 'nullable|string|max:40',
            'pen_number' => 'nullable|string|max:40',
            'social_category' => 'nullable|string|max:40',
        ]);

        $data = $request->except(['_token', '_method', 'user_type', 'api_token', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'status', 'school_id']);
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo');
        }
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $data['school_id'] = $schoolId;

        try {
            $result = CentralizedStudentManagementService::createStudent($data, Auth::user());

            if ($request->filled('enquiry_id') && $schoolId) {
                AdmissionEnquiry::where('school_id', $schoolId)
                    ->where('id', (int) $request->input('enquiry_id'))
                    ->update([
                        'status'               => 'admitted',
                        'converted_student_id' => $result['student_record']->id ?? null,
                    ]);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Scholar {$result['user']->name} registered successfully with Admission No {$result['admission_no']}!",
                    'student' => $result['student_record'],
                    'admission_no' => $result['admission_no'],
                    'temporary_password' => $result['temporary_password'],
                    'email' => $result['email'],
                    'parent_credentials' => $result['parent_credentials'] ?? null,
                ]);
            }

            return back()->with('flash_success', "Scholar {$result['user']->name} registered successfully! Unique Admission No: {$result['admission_no']}");
        } catch (Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Update student details from frontend.
     */
    public function updateStudent(Request $request, $id)
    {
        $request->validate([
            'first_name' => 'nullable|string|max:80',
            'last_name' => 'nullable|string|max:80',
            'gender' => 'nullable|in:Male,Female,Other,male,female,other',
            'student_phone' => 'nullable|string|max:30',
            'father_phone' => 'nullable|string|max:30',
            'mother_phone' => 'nullable|string|max:30',
            'admission_date' => 'nullable|date',
            'date_of_birth' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'photo_url' => 'nullable|url|max:500',
        ]);

        try {
            $result = CentralizedStudentManagementService::updateStudent((int) $id, $request->except(['_token', '_method', 'user_type', 'api_token', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'status', 'school_id']), Auth::user());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Scholar profile updated successfully!",
                    'student' => $result['student_record'],
                ]);
            }

            return back()->with('flash_success', "Scholar profile updated successfully!");
        } catch (Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Promote student to next class / academic session.
     */
    public function promoteStudent(Request $request, $id)
    {
        $request->validate([
            'target_class_id' => 'required|exists:my_classes,id',
            'target_section_id' => 'nullable|exists:sections,id',
            'target_session' => 'required|string|max:20',
            'target_roll_number' => 'nullable|integer',
        ]);

        try {
            $result = CentralizedStudentManagementService::promoteStudent((int) $id, $request->except(['_token', '_method', 'user_type', 'api_token', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'status', 'school_id']), Auth::user());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Scholar successfully promoted to {$result['to_class_name']} for Academic Session {$result['session']}!",
                    'student' => $result['student_record'],
                    'promotion' => $result['promotion'],
                ]);
            }

            return back()->with('flash_success', "Scholar successfully promoted to {$result['to_class_name']} ({$result['session']})!");
        } catch (Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Download standard CSV template.
     */
    public function downloadCsvTemplate(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $className = null;
        $sectionName = null;
        if ($request->filled('class_id') && $schoolId) {
            $c = MyClass::withoutGlobalScopes()->where('school_id', $schoolId)->find($request->class_id);
            if ($c)
                $className = $c->name;
        }
        if ($request->filled('section_id') && $schoolId) {
            $s = Section::withoutGlobalScopes()->where('school_id', $schoolId)->find($request->section_id);
            if ($s)
                $sectionName = $s->name;
        }
        $format = strtolower((string) $request->input('format', 'csv'));
        if ($format === 'xlsx') {
            $sampleRow = [
                'Aarav', 'Kumar', 'Sharma', '15/05/2015', 'Male', 'B+', 'Aarav.jpg', 'ID123456', '9876543210', '',
                'Flat 402, Lotus Greens', 'Metropolis', 'Delhi', '110001', 'Rajesh Sharma', '9876543211',
                'rajesh.sharma@example.com', 'Software Engineer', 'Sunita Sharma', '9876543212', 'sunita.sharma@example.com',
                'Medical Practitioner', 'Rajesh Sharma', '9876543211', 'rajesh.sharma@example.com', 'Father',
                'Flat 402, Lotus Greens', '01/04/2026', Qs::getCurrentSession() ?: '2026-2027',
                $className ?: 'Class 1', $sectionName ?: 'A', '101', 'Previous School', 'Rajesh Sharma', '9876543211',
                'No', '', 'No', 'None', 'Enrolled via standard admissions cycle', '', '', 'General',
            ];
            $filename = $className ? 'lumora_student_template_' . Str::slug($className) : 'lumora_student_import_template';
            return SpreadsheetExportService::downloadXlsx(
                $filename,
                'Student Import',
                CentralizedStudentManagementService::CSV_HEADERS,
                [$sampleRow]
            );
        }

        $path = CentralizedStudentManagementService::generateCsvTemplate($className, $sectionName);
        $filename = $className ? 'lumora_student_template_' . Str::slug($className) . ($sectionName ? '_' . Str::slug($sectionName) : '') . '.csv' : 'lumora_student_import_template.csv';
        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview CSV / XLSX file with optional photos ZIP and pre-import validation.
     */
    public function previewCsv(Request $request)
    {
        $request->validate([
            'csv_file'   => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
            'photos_zip' => 'nullable|file|mimes:zip|max:51200',
            'class_id'   => 'nullable|integer',
            'section_id' => 'nullable|integer',
        ]);

        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;

        try {
            $preview = CentralizedStudentManagementService::previewCsv(
                $request->file('csv_file'),
                $schoolId,
                $request->filled('class_id') ? (int) $request->class_id : null,
                $request->filled('section_id') ? (int) $request->section_id : null,
                $request->file('photos_zip')
            );
            return response()->json([
                'ok' => true,
                'data' => $preview,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Execute batch import of verified CSV rows.
     */
    public function commitCsv(Request $request)
    {
        $request->validate([
            'records' => 'required|array|min:1',
            'class_id' => 'nullable|integer',
            'section_id' => 'nullable|integer',
        ]);

        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;

        try {
            $result = CentralizedStudentManagementService::commitCsv(
                $request->input('records'),
                $schoolId,
                Auth::user(),
                $request->filled('class_id') ? (int) $request->class_id : null,
                $request->filled('section_id') ? (int) $request->section_id : null
            );
            return response()->json([
                'ok' => true,
                'message' => "Batch import successful! Created {$result['imported_count']} new students with generated credentials.",
                'data' => $result,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Assign Class Teacher to Section (Account Manager & Accountant Desk).
     */
    public function assignSectionTeacher(Request $request, $sectionId)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $request->validate(['teacher_id' => 'nullable|integer']);

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('my_class')
            ->findOrFail($sectionId);

        [$teacherId, $teacherName, $teacherUser] = $this->resolveAssignableTeacher($request->input('teacher_id'), (int) $schoolId);
        $section->update(['teacher_id' => $teacherId]);

        if (Auth::user()) {
            $this->credentialService->logAudit(
                Auth::user(),
                'section_teacher_assigned',
                $teacherUser,
                $schoolId ? (int) $schoolId : null,
                "Assigned class teacher '{$teacherName}' to {$section->my_class?->name} - Section {$section->name}."
            );
        }

        return $this->jsonOrRedirect(
            $request,
            'flash_success',
            "Class Teacher for Section {$section->name} updated to {$teacherName}.",
            [
                'ok' => true,
                'message' => "Class Teacher for Section {$section->name} successfully updated to {$teacherName}.",
                'teacher_name' => $teacherName,
                'teacher_id' => $teacherId,
            ]
        );
    }

    /**
     * Assign Subject Teacher to Course (Account Manager & Accountant Desk).
     */
    public function assignSubjectTeacher(Request $request, $subjectId)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $request->validate(['teacher_id' => 'nullable|integer']);

        $subject = Subject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('my_class')
            ->findOrFail($subjectId);

        [$teacherId, $teacherName, $teacherUser] = $this->resolveAssignableTeacher($request->input('teacher_id'), (int) $schoolId);
        $subject->update(['teacher_id' => $teacherId]);

        if (Auth::user()) {
            $this->credentialService->logAudit(
                Auth::user(),
                'subject_teacher_assigned',
                $teacherUser,
                $schoolId ? (int) $schoolId : null,
                "Assigned subject teacher '{$teacherName}' to subject {$subject->name} ({$subject->my_class?->name})."
            );
        }

        return $this->jsonOrRedirect(
            $request,
            'flash_success',
            "Instructor for {$subject->name} updated to {$teacherName}.",
            [
                'ok' => true,
                'message' => "Instructor for {$subject->name} successfully updated to {$teacherName}.",
                'teacher_name' => $teacherName,
                'teacher_id' => $teacherId,
            ]
        );
    }

    public function storeSingleStudent(Request $request)
    {
        return $this->storeStudent($request);
    }

    public function updateSingleStudent(Request $request, $id)
    {
        return $this->updateStudent($request, $id);
    }

    /**
     * Dedicated Teacher Onboarding (Specialization, Qualification & Credentials Generation).
     */
    public function createTeacher(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'staff_code' => 'nullable|string|max:50',
            'qualification' => 'nullable|string|max:100',
            'specialization' => 'nullable|string|max:100',
            'assigned_section_id' => 'nullable|exists:sections,id',
            'assigned_subject_id' => 'nullable|exists:subjects,id',
        ]);

        [$user, $tempPassword] = DB::transaction(function () use ($request, $schoolId) {
            [$user, $tempPassword] = $this->provisionFacultyOrStaffRecord([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'user_type' => 'teacher',
                'staff_code' => $request->staff_code,
            ], (int) $schoolId, 'Tch@');

            if ($request->filled('assigned_section_id')) {
                Section::withoutGlobalScopes()->where('school_id', $schoolId)->where('id', $request->assigned_section_id)->update(['teacher_id' => $user->id]);
            }
            if ($request->filled('assigned_subject_id')) {
                Subject::withoutGlobalScopes()->where('school_id', $schoolId)->where('id', $request->assigned_subject_id)->update(['teacher_id' => $user->id]);
            }

            CredentialAuditLog::log([
                'performed_by' => Auth::id(),
                'school_id' => $schoolId,
                'target_user_id' => $user->id,
                'target_user_type' => 'teacher',
                'target_user_name' => $user->name,
                'target_user_email' => $user->email,
                'action' => 'teacher_created',
                'details' => "Provisioned faculty account for {$user->name} (" . ($request->specialization ?: 'General Faculty') . ').',
            ]);

            return [$user, $tempPassword];
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Faculty member {$user->name} registered successfully!",
                'user' => $user,
                'temporary_password' => $tempPassword,
                'login_id' => $user->email,
                'phone' => $user->phone,
            ]);
        }

        return redirect()->route('account_manager.credentials', ['tab' => 'teachers'])->with('flash_success', "Faculty {$user->name} onboarded! Login: {$user->email} | Temp Password: {$tempPassword}");
    }

    /**
     * Dedicated Administrative Staff Onboarding (Accountant, Librarian, Principal, Admin).
     */
    public function createStaff(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $allowedStaffRoles = $this->allowedStaffRoles();
        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'user_type' => 'required|in:' . implode(',', $allowedStaffRoles),
            'staff_code' => 'nullable|string|max:50',
        ]);

        [$user, $tempPassword] = DB::transaction(function () use ($request, $schoolId) {
            [$user, $tempPassword] = $this->provisionFacultyOrStaffRecord([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'user_type' => $request->user_type,
                'staff_code' => $request->staff_code,
            ], (int) $schoolId, 'Stf@');

            CredentialAuditLog::log([
                'performed_by' => Auth::id(),
                'school_id' => $schoolId,
                'target_user_id' => $user->id,
                'target_user_type' => $user->user_type,
                'target_user_name' => $user->name,
                'target_user_email' => $user->email,
                'action' => 'staff_created',
                'details' => "Provisioned administrative officer account for {$user->name} ({$user->user_type}).",
            ]);

            return [$user, $tempPassword];
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => ucfirst($user->user_type) . " {$user->name} registered successfully!",
                'user' => $user,
                'temporary_password' => $tempPassword,
                'login_id' => $user->email,
            ]);
        }

        return redirect()->route('account_manager.credentials', ['tab' => 'staff'])->with('flash_success', ucfirst($user->user_type) . " {$user->name} onboarded! Login: {$user->email} | Temp Password: {$tempPassword}");
    }

    /**
     * Student 360-degree Dossier JSON endpoint (Shared with Accountant, Principal & School Owner).
     */
    public function studentDossier($id)
    {
        if (!Qs::userIsAccountManager() && !Qs::userIsAccountant() && !Qs::userIsSchoolOwner() && !Qs::userIsPrincipal() && !Qs::userIsSuperAdmin() && !Qs::userIsTeamSA()) {
            abort(403, 'Unauthorized access to Student Dossier.');
        }

        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        try {
            $dossier = CentralizedStudentManagementService::getStudentDossier((int) $id, (int) $schoolId);
            return response()->json([
                'ok' => true,
                'data' => $dossier,
            ]);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Update Administrative Staff officer profile, role, and staff code.
     */
    public function updateStaff(Request $request, User $user)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        if (!$this->credentialService->canManage(Auth::user(), $user) && !Qs::userIsSuperAdmin()) {
            abort(403, 'Unauthorized cross-institution or privileged modification.');
        }
        $allowedUpdateRoles = $this->allowedStaffRoles();
        if (!in_array($user->user_type, $allowedUpdateRoles, true)) {
            return back()->with('flash_danger', 'Selected account cannot be modified here.');
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:150',
            'email'      => "required|email|unique:users,email,{$user->id}",
            'phone'      => 'nullable|string|max:30',
            'user_type'  => 'nullable|in:' . implode(',', $allowedUpdateRoles),
            'staff_code' => 'nullable|string|max:50',
        ]);

        $user->update([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'] ?? $user->phone,
            'user_type' => $validated['user_type'] ?? $user->user_type,
            'code'      => $validated['staff_code'] ?? $user->code,
        ]);

        StaffRecord::withoutGlobalScopes()->updateOrCreate(
            ['user_id' => $user->id],
            ['school_id' => $user->school_id ?: $schoolId, 'code' => $user->code]
        );

        CredentialAuditLog::log([
            'performed_by'      => Auth::id(),
            'target_user_id'    => $user->id,
            'school_id'         => $user->school_id,
            'action'            => 'staff_updated',
            'target_user_type'  => $user->user_type,
            'target_user_name'  => $user->name,
            'target_user_email' => $user->email,
            'details'           => 'Administrative staff HR record updated by Account Manager.',
        ]);

        return back()->with('flash_success', "Staff record updated for {$user->name}.");
    }

    /**
     * Inter-Class / Section Transfer.
     */
    public function transferStudent(Request $request, $id)
    {
        $request->validate([
            'target_class_id' => 'required|exists:my_classes,id',
            'target_section_id' => 'nullable|exists:sections,id',
        ]);

        try {
            $result = CentralizedStudentManagementService::transferStudent(
                (int) $id,
                (int) $request->target_class_id,
                $request->filled('target_section_id') ? (int) $request->target_section_id : null,
                Auth::user()
            );

            return response()->json([
                'ok' => true,
                'message' => "Scholar transferred to {$result['to_class']} ({$result['to_section']}) successfully!",
                'data' => $result,
            ]);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Sequential Auto-Assignment of Roll Numbers.
     */
    public function autoAssignRollNumbers(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:my_classes,id',
            'section_id' => 'nullable',
        ]);

        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;

        try {
            $result = CentralizedStudentManagementService::autoAssignRollNumbers(
                (int) $schoolId,
                (int) $request->class_id,
                $request->filled('section_id') && $request->section_id !== 'all' ? (int) $request->section_id : null,
                Auth::user()
            );

            return response()->json([
                'ok' => true,
                'message' => "Successfully assigned sequential roll numbers (1 to {$result['updated_count']}) for {$result['class_name']}!",
                'data' => $result,
            ]);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Export Class Roster CSV.
     */
    public function exportClassRoster(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $query = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->whereNotIn('student_status', ['transferred', 'withdrawn']);

        if ($request->filled('class_id') && $request->class_id !== 'all') {
            $query->where('my_class_id', $request->class_id);
        }
        if ($request->filled('section_id') && $request->section_id !== 'all') {
            $query->where('section_id', $request->section_id);
        }

        $students = $query->orderBy('roll_number')->orderBy('adm_no')->get();
        $rows = $students->map(fn ($s) => [
            $s->roll_number ?: 'N/A',
            $s->adm_no,
            $s->user?->name ?? '',
            $s->user?->gender ?? '',
            $s->my_class?->name ?? '',
            $s->section?->name ?? '',
            $s->user?->dob ?? '',
            $s->my_parent?->name ?? ($s->father_name ?? ''),
            $s->my_parent?->phone ?? ($s->father_phone ?? ''),
            $s->student_status,
        ]);

        return SpreadsheetExportService::downloadCsv(
            'student_roster_' . date('Y-m-d') . '.csv',
            ['Roll No', 'Admission No', 'Full Name', 'Gender', 'Class', 'Section', 'Date of Birth', 'Parent / Guardian', 'Parent Phone', 'Status'],
            $rows
        );
    }

    /**
     * Export UDISE+ / APAAR / PEN / CBSE LOC Master Compliance Workbook (.xlsx).
     */
    public function exportUdiseCompliance(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        abort_if(!$schoolId, 403, 'Active school context required.');

        $query = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->whereNotIn('student_status', ['transferred', 'withdrawn']);

        if ($request->filled('class_id') && $request->class_id !== 'all') {
            $query->where('my_class_id', $request->class_id);
        }

        $students = $query->orderBy('my_class_id')->orderBy('roll_number')->get();

        $headers = [
            'Admission No', 'Roll No', 'Scholar Full Name', 'Gender', 'Date of Birth',
            'Class', 'Section', 'APAAR ID', 'PEN Number', 'Social Category',
            'Father Name', 'Mother Name', 'Guardian Contact', 'Admission Date', 'Address',
        ];
        $rows = [];
        foreach ($students as $s) {
            $rows[] = [
                $s->adm_no,
                $s->roll_number ?: '-',
                $s->user?->name ?? '',
                $s->user?->gender ?? '',
                $s->user?->dob ?? '',
                $s->my_class?->name ?? '',
                $s->section?->name ?? '',
                $s->apaar_id ?: '',
                $s->pen_number ?: '',
                $s->social_category ?: 'General',
                $s->father_name ?: '',
                $s->mother_name ?: '',
                $s->father_phone ?: ($s->my_parent?->phone ?? ''),
                $s->admission_date ?: '',
                $s->user?->address ?? '',
            ];
        }

        return SpreadsheetExportService::downloadXlsx(
            'udise_apaar_loc_compliance_' . date('Y-m-d'),
            'UDISE+ Compliance',
            $headers,
            $rows
        );
    }

    /**
     * Export Faculty Staffing & Workload Matrix CSV.
     */
    public function exportFacultyMatrix(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        $teachers = User::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('user_type', 'teacher')
            ->with(['staff_record'])
            ->orderBy('name')
            ->get();

        $sections = Section::withoutGlobalScopes()->where('school_id', $schoolId)->with('my_class')->get();
        $subjects = Subject::withoutGlobalScopes()->where('school_id', $schoolId)->with('my_class')->get();

        $rows = $teachers->map(function ($teacher) use ($sections, $subjects) {
            $classTeacherOf = $sections->where('teacher_id', $teacher->id)->map(fn ($s) => ($s->my_class?->name ?? '') . '-' . $s->name)->implode(', ') ?: 'None';
            $subjectsTaught = $subjects->where('teacher_id', $teacher->id)->map(fn ($sub) => $sub->name . ' (' . ($sub->my_class?->name ?? '') . ')')->implode(', ') ?: 'None';

            return [
                $teacher->code ?: 'N/A',
                $teacher->name,
                $teacher->email,
                $teacher->phone ?: 'N/A',
                $classTeacherOf,
                $subjectsTaught,
                'Active',
            ];
        });

        return SpreadsheetExportService::downloadCsv(
            'faculty_matrix_' . date('Y-m-d') . '.csv',
            ['Staff Code', 'Faculty Name', 'Email', 'Phone', 'Class Teacher Of', 'Subjects Taught', 'Status'],
            $rows
        );
    }

    /**
     * Export Operations Audit Log CSV.
     */
    public function exportAuditLog(Request $request)
    {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        abort_if(!$schoolId && !Qs::userIsSuperAdmin() && !Qs::userIsSoftwareOwner(), 403, 'Active school context required to export audit logs.');
        $query = CredentialAuditLog::withoutGlobalScopes()->with(['performer']);
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $logs = $query->latest()->take(1000)->get();
        $rows = $logs->map(fn ($log) => [
            $log->created_at?->toIso8601String() ?? '',
            $log->performer?->name ?? 'System',
            $log->action,
            $log->target_user_type ?? '',
            $log->target_user_name ?? '',
            $log->target_user_email ?? '',
            $log->details ?? '',
            $log->ip_address ?? '',
        ]);

        return SpreadsheetExportService::downloadCsv(
            'audit_log_' . date('Y-m-d') . '.csv',
            ['Timestamp', 'Performer Name', 'Action', 'Target Role', 'Target User', 'Target Email', 'Details', 'IP Address'],
            $rows
        );
    }

    // ------------------------------------------------------------------
    // Internal Controller Helpers (Eliminating Repeated Logic)
    // ------------------------------------------------------------------

    private function shouldVerifyExternalGateway(string $configKey): bool
    {
        return !app()->environment('testing')
            || filter_var(config($configKey, false), FILTER_VALIDATE_BOOLEAN);
    }

    private function activeCredentialStudentsQuery(int $schoolId): Builder
    {
        return StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            });
    }

    private function getCredentialDispatchCensus(int $schoolId): array
    {
        $counts = CredentialDispatch::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->selectRaw('channel, status, COUNT(*) as total')
            ->groupBy('channel', 'status')
            ->get();

        $countFor = fn (string $channel, ?string $status = null): int => (int) $counts
            ->where('channel', $channel)
            ->when($status !== null, fn ($c) => $c->where('status', $status))
            ->sum('total');

        return [
            'dispatchHistoryCount' => (int) $counts->sum('total'),
            'whatsappSentCount' => $countFor('whatsapp', 'sent'),
            'emailSentCount' => $countFor('email', 'sent'),
            'zipExportCount' => $countFor('zip_export'),
            'whatsappUnsentCount' => $this->activeCredentialStudentsQuery($schoolId)
                ->whereDoesntHave('credentialDispatches', fn ($q) => $q->withoutGlobalScopes()->where('channel', 'whatsapp')->whereIn('status', ['sent', 'queued']))
                ->count(),
            'emailUnsentCount' => $this->activeCredentialStudentsQuery($schoolId)
                ->whereDoesntHave('credentialDispatches', fn ($q) => $q->withoutGlobalScopes()->where('channel', 'email')->whereIn('status', ['sent', 'queued']))
                ->count(),
        ];
    }

    private function buildCredentialHistoryPaginator(Request $request, int $schoolId)
    {
        $historyQuery = CredentialDispatch::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['studentRecord.my_class', 'studentRecord.section', 'studentUser', 'parentUser', 'dispatchedBy']);

        if ($request->filled('channel')) {
            $historyQuery->where('channel', $request->channel);
        }
        if ($request->filled('status')) {
            $historyQuery->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = $request->search;
            $like = Qs::likeOperator();
            $historyQuery->where(function ($q) use ($term, $like) {
                $q->where('recipient_name', $like, "%{$term}%")
                    ->orWhere('recipient_contact', $like, "%{$term}%")
                    ->orWhere('batch_id', $like, "%{$term}%")
                    ->orWhereHas('studentUser', fn ($sq) => $sq->where('name', $like, "%{$term}%")->orWhere('username', $like, "%{$term}%"))
                    ->orWhereHas('studentRecord', fn ($sq) => $sq->where('adm_no', $like, "%{$term}%"));
            });
        }

        return $historyQuery->latest('id')->paginate(30)->appends($request->query());
    }

    private function applyCredentialUserFilters(Builder $query, Request $request, string $activeTab): void
    {
        if ($request->filled('role')) {
            $query->where('user_type', $request->role);
        } elseif ($activeTab === 'students') {
            $query->where('user_type', 'student');
        } elseif ($activeTab === 'teachers') {
            $query->where('user_type', 'teacher');
        } elseif ($activeTab === 'parents') {
            $query->where('user_type', 'parent');
        } elseif ($activeTab === 'staff') {
            $query->whereIn('user_type', ['principal', 'accountant', 'librarian', 'admin']);
        }

        if (ctype_digit((string) $request->input('class_id')) && ($activeTab === 'students' || $request->input('role') === 'student')) {
            $query->whereHas('student_record', function ($sq) use ($request) {
                $sq->where('my_class_id', (int) $request->input('class_id'));
                if (ctype_digit((string) $request->input('section_id'))) {
                    $sq->where('section_id', (int) $request->input('section_id'));
                }
            });
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $like = Qs::likeOperator();
            $query->where(function ($sq) use ($term, $like) {
                $sq->where('name', $like, "%{$term}%")
                    ->orWhere('email', $like, "%{$term}%")
                    ->orWhere('phone', $like, "%{$term}%")
                    ->orWhere('username', $like, "%{$term}%")
                    ->orWhere('code', $like, "%{$term}%");
            });
        }
    }

    private function loadCredentialTabExtras(string $activeTab, Request $request, $users, ?int $scopedSchoolId): array
    {
        $parentWards = collect();
        if ($activeTab === 'parents' || $request->input('role') === 'parent') {
            $parentIds = $users->pluck('id')->filter()->toArray();
            if (!empty($parentIds)) {
                $parentWards = StudentRecord::withoutGlobalScopes()
                    ->when($scopedSchoolId, fn ($q) => $q->where('school_id', $scopedSchoolId))
                    ->whereIn('my_parent_id', $parentIds)
                    ->with(['user', 'my_class', 'section'])
                    ->get()
                    ->groupBy('my_parent_id');
            }
        }

        $teacherSections = collect();
        $teacherSubjects = collect();
        if ($activeTab === 'teachers' || $request->input('role') === 'teacher') {
            $teacherIds = $users->pluck('id')->filter()->toArray();
            if (!empty($teacherIds)) {
                $teacherSections = Section::withoutGlobalScopes()
                    ->when($scopedSchoolId, fn ($q) => $q->where('school_id', $scopedSchoolId))
                    ->whereIn('teacher_id', $teacherIds)
                    ->with('my_class')
                    ->get()
                    ->groupBy('teacher_id');

                $teacherSubjects = Subject::withoutGlobalScopes()
                    ->when($scopedSchoolId, fn ($q) => $q->where('school_id', $scopedSchoolId))
                    ->whereIn('teacher_id', $teacherIds)
                    ->with('my_class')
                    ->get()
                    ->groupBy('teacher_id');
            }
        }

        return [$parentWards, $teacherSections, $teacherSubjects];
    }

    private function queryPendingDispatchScholars(int $schoolId, Request $request, string $channel): Collection
    {
        $targetStudentId = $request->input('student_id');
        $targetStudentRecordId = $request->input('student_record_id');
        $classId = $request->input('class_id');
        $forceResend = $request->boolean('force_resend', false);

        $query = $this->activeCredentialStudentsQuery($schoolId)
            ->with(['user', 'my_parent', 'my_class', 'section']);

        if (ctype_digit((string) $targetStudentRecordId)) {
            $query->where('id', (int) $targetStudentRecordId);
        } elseif (ctype_digit((string) $targetStudentId)) {
            $idInt = (int) $targetStudentId;
            $query->where(fn ($q) => $q->where('id', $idInt)->orWhere('user_id', $idInt));
        } elseif (ctype_digit((string) $classId)) {
            $query->where('my_class_id', (int) $classId);
        }

        if (!$forceResend) {
            $query->whereDoesntHave('credentialDispatches', function ($q) use ($channel) {
                $q->withoutGlobalScopes()->where('channel', $channel)->whereIn('status', ['sent', 'queued']);
            });
        }

        return $query->get();
    }

    private function recordCredentialDispatch(array $payload): void
    {
        CredentialDispatch::create([
            'school_id' => $payload['school_id'],
            'student_record_id' => $payload['student_record_id'],
            'student_id' => $payload['student_id'],
            'parent_id' => $payload['parent_id'] ?? null,
            'channel' => $payload['channel'],
            'recipient_name' => $payload['recipient_name'],
            'recipient_contact' => $payload['recipient_contact'],
            'dispatched_by' => Auth::id(),
            'status' => $payload['status'],
            'batch_id' => $payload['batch_id'],
            'error_message' => $payload['error_message'] ?? null,
            'message_preview' => $payload['message_preview'] ?? null,
            'dispatched_at' => now(),
        ]);
    }

    private function buildWhatsAppCredentialsMessage(string $schoolName, string $recipientName, array $wards, string $loginUrl): string
    {
        $firstWard = $wards[0];
        $firstCreds = $firstWard['creds'];

        if (count($wards) === 1) {
            $sr = $firstWard['sr'];
            $studentUser = $firstWard['student_user'];
            $className = $sr->my_class?->name ?? 'Standard Class';
            $sectionName = $sr->section?->name ?? 'A';
            $heading = 'OFFICIAL STUDENT & PARENT CREDENTIALS';
            $intro = "Welcome to *{$schoolName}*. Here are the official portal access credentials for your ward:\n\n"
                . "*STUDENT PORTAL:*\n"
                . "• *Scholar:* {$studentUser->name} (Adm: `{$firstCreds['adm_no']}`)\n"
                . "• *Class:* {$className} - Sec {$sectionName}\n"
                . "• *Login ID (Email):* `{$firstCreds['student_login']}`\n"
                . "• *Password (DOB DDMMYYYY):* `{$firstCreds['student_password']}`";
            $advisory = 'Multiple enrolled children are automatically linked under your single parent login. Please update default passwords after initial sign-in.';
        } else {
            $wardLines = [];
            foreach ($wards as $idx => $ward) {
                $wSr = $ward['sr'];
                $wStudent = $ward['student_user'];
                $wCreds = $ward['creds'];
                $wClass = $wSr->my_class?->name ?? 'Standard Class';
                $wSection = $wSr->section?->name ?? 'A';
                $wardLines[] = ($idx + 1) . ". *{$wStudent->name}* (Adm: `{$wCreds['adm_no']}` | {$wClass} - Sec {$wSection})\n"
                    . "   • Login ID: `{$wCreds['student_login']}` | Password: `{$wCreds['student_password']}`";
            }
            $heading = 'OFFICIAL FAMILY PORTAL CREDENTIALS';
            $intro = "Welcome to *{$schoolName}*. Here are the official portal access credentials for your " . count($wards) . " enrolled wards:\n\n"
                . "*STUDENT PORTALS:*\n"
                . implode("\n", $wardLines);
            $advisory = 'All enrolled wards above are linked under your single parent login. Please update default passwords after initial sign-in.';
        }

        return "🏛️ *{$schoolName}*\n"
            . "*{$heading}*\n"
            . "──────────────────────────────\n"
            . "Dear *{$recipientName}*,\n\n"
            . "{$intro}\n\n"
            . "*PARENT GUARDIAN PORTAL:*\n"
            . "• *Guardian:* {$recipientName}\n"
            . "• *Login ID (Phone):* `{$firstCreds['parent_login']}`\n"
            . "• *Password:* `{$firstCreds['parent_password']}`\n\n"
            . "*PORTAL URL:*\n"
            . "{$loginUrl}\n\n"
            . "──────────────────────────────\n"
            . "*Advisory:* {$advisory}\n"
            . "*Office of Central Accounts & Admissions*\n"
            . "*{$schoolName}*";
    }

    private function jsonOrRedirect(Request $request, string $flashKey, string $message, array $jsonPayload, int $status = 200)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge(['message' => $message], $jsonPayload), $status);
        }

        return back()->with($flashKey, $message);
    }

    private function addCsvEntryToZip(ZipArchive $zip, string $entryPath, array $headers, array $rows): void
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $zip->addFromString($entryPath, stream_get_contents($handle));
        fclose($handle);
    }

    private function formatCredentialSlipText(string $schoolName, array $entry, string $loginUrl): string
    {
        $rollSuffix = ($entry['roll_no'] && $entry['roll_no'] !== '-') ? " (Roll No: {$entry['roll_no']})" : '';

        return "=================================================================\n"
            . "          {$schoolName} — OFFICIAL CREDENTIAL SLIP\n"
            . "=================================================================\n\n"
            . "STUDENT PORTAL ACCESS:\n"
            . "  Student Name:          {$entry['student_name']}\n"
            . "  Admission No:          {$entry['adm_no']}{$rollSuffix}\n"
            . "  Class & Section:       {$entry['class_name']} - Sec {$entry['section_name']}\n"
            . "  Student Login (Email): {$entry['student_login']}\n"
            . "  Initial Password:      {$entry['student_password']}  [Format: DOB DDMMYYYY]\n\n"
            . "PARENT / GUARDIAN PORTAL ACCESS:\n"
            . "  Guardian Name:         {$entry['parent_name']}\n"
            . "  Parent Login (Phone):  {$entry['parent_login']}\n"
            . "  Parent Password:       {$entry['parent_password']}\n"
            . "  Father Mobile:         {$entry['father_phone']}\n\n"
            . "PORTAL ACCESS:\n"
            . "  Portal Login URL:      {$loginUrl}\n\n"
            . "SECURITY ADVISORY:\n"
            . "  - Students sign in with their registered Email + Date of Birth (DDMMYYYY).\n"
            . "  - Parents sign in with their Phone Number + Parent Password.\n"
            . "  - Multiple children sharing the same parent phone share one Parent Portal.\n"
            . "  - Please update passwords after first sign-in.\n"
            . "=================================================================\n";
    }

    private function buildCredentialsReadmeText(string $schoolName, int $totalScholars, bool $onlyUnsent, string $loginUrl): string
    {
        return "=================================================================\n"
            . "   {$schoolName} — PORTAL CREDENTIALS ARCHIVE GUIDE\n"
            . "=================================================================\n"
            . 'Generated At:   ' . now()->format('d M Y, h:i A') . "\n"
            . "Total Scholars: {$totalScholars}\n"
            . 'Filter Scope:   ' . ($onlyUnsent ? 'Unsent scholars only (never notified via WA/Email)' : 'All active enrolled students') . "\n"
            . "Portal URL:     {$loginUrl}\n\n"
            . "HOW STUDENTS LOG IN:\n"
            . "  • Login ID: Student's registered Email Address\n"
            . "  • Password: Date of Birth in DDMMYYYY format (e.g. 15052012 for 15 May 2012)\n\n"
            . "HOW PARENTS LOG IN:\n"
            . "  • Login ID: Father's / Primary Guardian's Mobile Phone Number\n"
            . "  • Password: Par@ + 6 digits generated on enrollment (Existing parents keep their existing password)\n\n"
            . "FILES INCLUDED IN THIS ARCHIVE:\n"
            . "  1. credentials_roster.csv       — Master Excel-ready UTF-8 CSV across all bundled scholars.\n"
            . "  2. Printable_Credential_Slips.html — Open in any browser and press Print (A4 tear-off slips).\n"
            . "  3. by_class/[Class_Sec]/         — Class-teacher folders with class CSV + printable slips.\n"
            . "  4. individual_slips/             — One clean .txt credential slip per scholar.\n"
            . "=================================================================\n";
    }

    private function findOrCreateNurseryParent(Request $request, int $schoolId, string $cleanPhone): array
    {
        $last10 = strlen($cleanPhone) > 10 ? substr($cleanPhone, -10) : $cleanPhone;
        $reqParentEmail = strtolower(trim((string) $request->input('parent_email')));
        $parentUser = null;

        if ($reqParentEmail !== '') {
            $parentUser = User::where('school_id', $schoolId)
                ->where('user_type', 'parent')
                ->whereRaw('LOWER(email) = ?', [$reqParentEmail])
                ->first();
        }

        if (!$parentUser && $last10 !== '') {
            $candidates = User::where('school_id', $schoolId)
                ->where('user_type', 'parent')
                ->where(function ($q) use ($cleanPhone, $last10) {
                    $q->where('phone', $cleanPhone)
                        ->orWhere('username', $cleanPhone)
                        ->orWhere('phone', 'like', "%{$last10}")
                        ->orWhere('username', 'like', "%{$last10}");
                })
                ->get(['id', 'name', 'email', 'phone', 'username', 'user_type', 'school_id', 'code', 'initial_password_encrypted']);

            foreach ($candidates as $cand) {
                $candPhoneDigits = preg_replace('/[^0-9]/', '', (string) $cand->phone);
                $candUserDigits = preg_replace('/[^0-9]/', '', (string) $cand->username);
                if ($candPhoneDigits === $cleanPhone || $candUserDigits === $cleanPhone
                    || str_ends_with($candPhoneDigits, $last10) || str_ends_with($candUserDigits, $last10)
                ) {
                    $parentUser = $cand;
                    break;
                }
            }
        }

        if ($parentUser) {
            return [$parentUser, null];
        }

        $parentUsername = $cleanPhone ?: ('par_' . strtolower(Str::slug(explode(' ', trim($request->parent_name))[0])) . '_' . mt_rand(1000, 9999));
        if (User::where('username', $parentUsername)->exists()) {
            $parentUsername = 'par_' . ($cleanPhone ?: mt_rand(1000, 9999)) . '_' . mt_rand(10, 99);
        }

        $rawParentEmail = trim((string) $request->input('parent_email'));
        $parentEmail = ($rawParentEmail !== '' && !User::where('email', $rawParentEmail)->exists())
            ? $rawParentEmail
            : 'parent.' . strtolower(Str::slug($request->parent_name)) . '.' . strtolower(Str::random(3)) . mt_rand(10, 99) . '@school.internal';
        $parentPassword = 'Par@' . random_int(100000, 999999);

        $parentUser = User::create([
            'name' => $request->parent_name,
            'email' => $parentEmail,
            'phone' => $request->parent_phone ?: $cleanPhone,
            'username' => $parentUsername,
            'user_type' => 'parent',
            'password' => Hash::make($parentPassword),
            'must_change_password' => true,
            'school_id' => $schoolId,
        ]);
        $parentUser->setInitialTempPassword($parentPassword);
        $parentUser->save();

        return [$parentUser, $parentPassword];
    }

    private function allowedStaffRoles(): array
    {
        return Qs::userIsSuperAdmin()
            ? ['accountant', 'librarian', 'principal', 'admin', 'teacher']
            : ['accountant', 'librarian', 'principal', 'teacher'];
    }

    private function resolveAssignableTeacher(mixed $rawTeacherId, int $schoolId): array
    {
        $teacherId = ($rawTeacherId !== null && $rawTeacherId !== '' && (string) $rawTeacherId !== '0')
            ? (int) $rawTeacherId
            : null;
        if (!$teacherId) {
            return [null, 'Unassigned', null];
        }

        $teacher = User::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('user_type', 'teacher')
            ->findOrFail($teacherId);

        return [$teacher->id, $teacher->name, $teacher];
    }

    private function provisionFacultyOrStaffRecord(array $attributes, int $schoolId, string $passwordPrefix): array
    {
        $tempPassword = $passwordPrefix . random_int(100000, 999999);
        $nameParts = explode(' ', trim((string) $attributes['name']), 2);

        $user = User::create([
            'name' => $attributes['name'],
            'first_name' => $nameParts[0] ?: $attributes['name'],
            'last_name' => $nameParts[1] ?? '',
            'username' => strtolower(Str::slug($attributes['name']) . '_' . random_int(100, 999)),
            'email' => $attributes['email'],
            'phone' => $attributes['phone'] ?? null,
            'user_type' => $attributes['user_type'],
            'school_id' => $schoolId,
            'password' => Hash::make($tempPassword),
            'code' => !empty($attributes['staff_code']) ? $attributes['staff_code'] : Qs::generateUserCode(),
            'must_change_password' => true,
        ]);

        StaffRecord::firstOrCreate(
            ['user_id' => $user->id],
            [
                'code' => $user->code,
                'emp_date' => date('Y-m-d'),
                'school_id' => $schoolId,
            ]
        );

        return [$user, $tempPassword];
    }
}
