<?php

namespace App\Http\Controllers\SupportTeam;

use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\StudentOnboardingService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Throwable;

class StudentImportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('teamSAT'); // Super Admin, Admin, Teacher, Accountant
        $this->middleware(function ($request, $next) {
            if (auth()->check() && auth()->user()->user_type === 'school_owner') {
                abort(403, 'Student bulk import is exclusively managed by the Account Manager.');
            }
            return $next($request);
        });
    }

    /**
     * Show the Student Onboarding / Bulk Import screen.
     */
    public function index()
    {
        $school = TenantContext::getSchool();
        $stagedImport = Session::get('lumora_staged_import_data');

        return view('pages.support_team.students.import', compact('school', 'stagedImport'));
    }

    /**
     * Download the official 39-column template workbook.
     */
    public function downloadTemplate($format = 'xlsx')
    {
        $safeFormat = in_array(strtolower((string)$format), ['xlsx', 'csv']) ? strtolower((string)$format) : 'xlsx';
        $tempPath = StudentOnboardingService::generateSampleSpreadsheet($safeFormat);

        $filename = 'lumora_student_onboarding_template.' . $safeFormat;
        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview and validate uploaded student spreadsheet.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'spreadsheet' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
            'photos_zip' => 'nullable|file|mimes:zip|max:51200',
        ]);

        $spreadsheet = $request->file('spreadsheet');
        $photosZip = $request->file('photos_zip');

        $result = StudentOnboardingService::processImport($spreadsheet, $photosZip, false);

        if (!$result['success'] && empty($result['preview'])) {
            return back()->with('flash_danger', implode('<br>', $result['errors']));
        }

        // Store validated preview data in session for confirmation
        Session::put('lumora_staged_import_data', [
            'file_name' => $spreadsheet->getClientOriginalName(),
            'preview' => $result['preview'],
            'valid_count' => $result['valid_count'],
            'error_count' => $result['error_count'],
        ]);

        return redirect()->route('students.import.index')
            ->with('import_preview', $result)
            ->with('flash_success', "Validated {$result['total_rows']} rows: {$result['valid_count']} valid, {$result['error_count']} with errors. Review below before committing.");
    }

    /**
     * Final commit of validated students.
     */
    public function commit(Request $request)
    {
        $staged = Session::get('lumora_staged_import_data');

        if (!$staged || empty($staged['preview'])) {
            return redirect()->route('students.import.index')->with('flash_danger', 'No staged import session found. Please re-upload your file.');
        }

        if ($staged['error_count'] > 0) {
            return redirect()->route('students.import.index')->with('flash_danger', 'Cannot commit import: there are unresolved validation errors. Please resolve errors in your spreadsheet and upload again.');
        }

        // Run final commit
        $school = TenantContext::getSchool();
        if (!$school) {
            return redirect()->route('students.import.index')->with('flash_danger', 'No active institutional school context found for student import.');
        }

        $recordsToImport = count(array_filter($staged['preview'], fn($r) => !empty($r['is_valid'])));

        // Anti-Fraud Sentinel: Enforce subscription capacity limits
        if ($school && $school->hasReachedStudentCapacity($recordsToImport)) {
            $plan = ucfirst($school->subscription_plan ?: 'starter');
            $cap = $school->getStudentCapacity();
            $current = $school->getActiveStudentCount();
            return redirect()->route('students.import.index')->with('flash_danger', "SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the {$plan} tier (maximum capacity: {$cap} students). You currently have {$current} active scholars. Importing {$recordsToImport} additional scholars would exceed your licensed capacity. Please upgrade your subscription package in the Owner portal.");
        }

        $importedCount = 0;

        try {
            DB::transaction(function () use ($staged, $school, $recordsToImport, &$importedCount) {
                $lockedSchool = \App\Models\School::lockForUpdate()->findOrFail($school->id);
                if ($lockedSchool->hasReachedStudentCapacity($recordsToImport)) {
                    throw new \DomainException('Subscription student capacity would be exceeded by importing these records.');
                }

                foreach ($staged['preview'] as $rec) {
                    if (!$rec['is_valid']) {
                        continue;
                    }

                    $guardianUser = $this->resolveOrCreateGuardian($rec, (int) $lockedSchool->id);
                    $studentUser = $this->createImportedStudent($rec, $guardianUser, (int) $lockedSchool->id);
                    StudentOnboardingService::syncInitialStudentFees($studentUser, $rec, $lockedSchool);
                    $importedCount++;
                }
            });

            Session::forget('lumora_staged_import_data');

            return redirect()->route('students.index')->with('flash_success', "Successfully admitted and enrolled {$importedCount} students. Student credentials generated.");
        } catch (Throwable $e) {
            Log::error('StudentImportController::commit failed: ' . $e->getMessage());
            return back()->with('flash_danger', 'Import failed: ' . $e->getMessage());
        }
    }

    protected function resolveOrCreateGuardian(array $rec, int $schoolId): User
    {
        if (!empty($rec['guardian_phone']) || !empty($rec['guardian_email'])) {
            $existing = User::where('school_id', $schoolId)
                ->where('user_type', 'parent')
                ->where(function ($q) use ($rec) {
                    if (!empty($rec['guardian_phone'])) {
                        $q->where('phone', $rec['guardian_phone']);
                    }
                    if (!empty($rec['guardian_email'])) {
                        $q->orWhere('email', $rec['guardian_email']);
                    }
                })->first();

            if ($existing) {
                return $existing;
            }
        }

        $baseUsername = preg_replace('/\D+/', '', (string) $rec['guardian_phone'])
            ?: (!empty($rec['guardian_email']) ? $rec['guardian_email'] : ('p_' . Str::slug($rec['guardian_name'] ?: 'parent') . '_' . Str::random(4)));
        $parentUsername = $baseUsername;
        $suffix = 1;
        while (User::withoutGlobalScopes()->where('username', $parentUsername)->exists()) {
            $parentUsername = $baseUsername . '_' . $suffix++;
        }
        $parentTempPassword = 'Par@' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $guardian = User::create([
            'name' => $rec['guardian_name'] ?: 'Parent of ' . $rec['full_name'],
            'username' => $parentUsername,
            'email' => $rec['guardian_email'] ?: null,
            'phone' => $rec['guardian_phone'] ?: null,
            'address' => $rec['guardian_address'] ?: $rec['address'],
            'user_type' => 'parent',
            'password' => Hash::make($parentTempPassword),
            'must_change_password' => true,
            'school_id' => $schoolId,
            'code' => strtoupper(Str::random(10)),
        ]);
        $guardian->setInitialTempPassword($parentTempPassword);
        $guardian->save();

        return $guardian;
    }

    protected function createImportedStudent(array $rec, User $guardianUser, int $schoolId): User
    {
        $dobPassword = !empty($rec['dob'])
            ? (User::formatDobPassword($rec['dob']) ?: str_replace(['/', '-'], '', $rec['dob']))
            : Str::random(12);

        $baseStuUsername = $rec['student_email'] ?: $rec['admission_no'];
        $stuUsername = $baseStuUsername;
        $suffix = 1;
        while (User::withoutGlobalScopes()->where('username', $stuUsername)->exists()) {
            $stuUsername = $baseStuUsername . '_' . $suffix++;
        }

        $studentUser = User::create([
            'name' => $rec['full_name'],
            'first_name' => $rec['first_name'],
            'middle_name' => $rec['middle_name'],
            'last_name' => $rec['last_name'],
            'username' => $stuUsername,
            'email' => $rec['student_email'] ?: null,
            'phone' => $rec['student_phone'] ?: null,
            'dob' => $rec['dob'],
            'gender' => $rec['gender'],
            'photo' => $rec['photo_url'],
            'address' => $rec['address'],
            'city' => $rec['city'],
            'postal_code' => $rec['postal_code'],
            'user_type' => 'student',
            'password' => Hash::make($dobPassword),
            'must_change_password' => true,
            'school_id' => $schoolId,
            'code' => strtoupper(Str::random(10)),
        ]);
        $studentUser->setInitialTempPassword($dobPassword);
        $studentUser->save();

        StudentRecord::create([
            'user_id' => $studentUser->id,
            'school_id' => $schoolId,
            'my_class_id' => $rec['class_id'],
            'section_id' => $rec['section_id'],
            'my_parent_id' => $guardianUser->id,
            'adm_no' => $rec['admission_no'],
            'session' => $rec['session'],
            'roll_number' => $rec['roll_number'],
            'admission_date' => $rec['admission_date'],
            'student_status' => $rec['student_status'],
            'emergency_contact_name' => $rec['emergency_name'],
            'emergency_contact_phone' => $rec['emergency_phone'],
            'guardian1_occupation' => $rec['guardian_occupation'],
            'guardian2_name' => $rec['guardian2_name'],
            'guardian2_phone' => $rec['guardian2_phone'],
            'guardian2_relation' => $rec['guardian2_relation'],
            'guardian2_email' => $rec['guardian2_email'],
            'guardian2_occupation' => $rec['guardian2_occupation'],
            'transport_required' => $rec['transport_required'],
            'transport_route' => $rec['transport_route'],
            'hostel_required' => $rec['hostel_required'],
            'medical_alert' => $rec['medical_alert'],
            'notes' => $rec['notes'],
        ]);

        return $studentUser;
    }

    /**
     * Cancel staged import.
     */
    public function cancel()
    {
        Session::forget('lumora_staged_import_data');
        return redirect()->route('students.import.index')->with('flash_info', 'Staged import cleared.');
    }
}
