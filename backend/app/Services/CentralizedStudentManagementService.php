<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\BloodGroup;
use App\Models\CredentialAuditLog;
use App\Models\Lga;
use App\Models\MyClass;
use App\Models\Nationality;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\State;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class CentralizedStudentManagementService
{
    /**
     * Standard CSV Headers corresponding to supported student fields.
     */
    public const CSV_HEADERS = [
        'first_name',
        'middle_name',
        'last_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'photo_url',
        'national_id',
        'student_phone',
        'student_email',
        'address',
        'city',
        'state',
        'postal_code',
        'father_name',
        'father_phone',
        'father_email',
        'father_occupation',
        'mother_name',
        'mother_phone',
        'mother_email',
        'mother_occupation',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'guardian_relation',
        'guardian_address',
        'admission_date',
        'academic_session',
        'class_name',
        'section_name',
        'roll_number',
        'previous_school',
        'emergency_contact_name',
        'emergency_contact_phone',
        'transport_required',
        'transport_route',
        'hostel_required',
        'medical_alert',
        'notes',
        'apaar_id',
        'pen_number',
        'social_category',
    ];

    /**
     * Generate an institutionally unique, concurrency-safe admission number.
     * Format: LUM-{YEAR}-{SEQUENCE} (or {CODE}-{YEAR}-{SEQUENCE})
     */
    public static function generateAdmissionNo(int $schoolId, ?string $year = null): string
    {
        $schoolCode = trim((string) (School::find($schoolId)?->code ?? ''));
        $prefix = $schoolCode !== '' ? strtoupper($schoolCode) : 'LUM';
        $yearStr = $year ?: date('Y');

        static $reservedSeq = [];
        $cacheKey = $schoolId . ':' . $yearStr;
        $dbCount = StudentRecord::withoutGlobalScopes()->where('school_id', $schoolId)->count();
        $seq = max($dbCount + 1, ($reservedSeq[$cacheKey] ?? 0) + 1);

        do {
            $admNo = $prefix . '-' . $yearStr . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $reservedSeq[$cacheKey] = $seq;
            $seq++;
        } while (StudentRecord::withoutGlobalScopes()->where('adm_no', $admNo)->exists());

        return $admNo;
    }

    /**
     * Authoritative Central Student Creation.
     * Creates User + StudentRecord + Mandatory Fee Invoice + Audit Trail in a single atomic transaction.
     */
    public static function createStudent(array $data, ?User $performer = null): array
    {
        $schoolId = (int) ($data['school_id'] ?? (TenantContext::getSchoolId() ?: ($performer?->school_id ?: 1)));
        $school = School::findOrFail($schoolId);

        if ($school->hasReachedStudentCapacity(1)) {
            $plan = ucfirst($school->subscription_plan ?: 'starter');
            $cap = $school->getStudentCapacity();
            $current = StudentRecord::where('school_id', $school->id)->count();
            throw new DomainException("SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the {$plan} tier (maximum capacity: {$cap} students). You currently have {$current} active scholars. Upgrading your subscription package in the Owner portal is required to enroll additional students.");
        }

        [$targetClass, $targetSection] = self::resolveClassAndSectionForStudent($schoolId, $data);

        $admNo = trim((string) ($data['adm_no'] ?? ($data['admission_no'] ?? '')));
        if ($admNo === '') {
            $admNo = self::generateAdmissionNo($schoolId, substr($data['session'] ?? date('Y'), 0, 4));
        } elseif (StudentRecord::withoutGlobalScopes()->where('adm_no', $admNo)->exists()) {
            throw new InvalidArgumentException("A student with admission number '{$admNo}' already exists in the system.");
        }

        $names = self::composeStudentNames($data);
        $fullName = $names['full_name'] ?: "Scholar {$admNo}";
        $firstName = $names['first_name'];
        $middleName = $names['middle_name'];
        $lastName = $names['last_name'];

        $gender = ucfirst(strtolower($data['gender'] ?? 'Male'));
        if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $gender = 'Male';
        }

        $dobRaw = $data['dob'] ?? ($data['date_of_birth'] ?? null);
        $dobPassword = User::formatDobPassword($dobRaw);
        $password = !empty($data['password']) ? $data['password'] : ($dobPassword ?: 'Welcome@123');
        $session = $data['session'] ?? ($data['academic_session'] ?? (Qs::getCurrentSession() ?: '2026-2027'));

        return DB::transaction(function () use (
            $schoolId,
            $targetClass,
            $targetSection,
            $firstName,
            $middleName,
            $lastName,
            $fullName,
            $gender,
            $password,
            $session,
            $dobRaw,
            $data,
            $performer
        ) {
            $school = School::lockForUpdate()->findOrFail($schoolId);
            if ($school->hasReachedStudentCapacity(1)) {
                $plan = ucfirst($school->subscription_plan ?: 'starter');
                $cap = $school->getStudentCapacity();
                $current = StudentRecord::where('school_id', $school->id)->count();
                throw new DomainException("SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the {$plan} tier (maximum capacity: {$cap} students). You currently have {$current} active scholars. Upgrading your subscription package in the Owner portal is required to enroll additional students.");
            }

            $admNo = trim((string) ($data['adm_no'] ?? ($data['admission_no'] ?? '')));
            if ($admNo === '') {
                $admNo = self::generateAdmissionNo($schoolId, substr($session, 0, 4));
            } elseif (StudentRecord::withoutGlobalScopes()->where('adm_no', $admNo)->exists()) {
                throw new InvalidArgumentException("A student with admission number '{$admNo}' already exists in the system.");
            }
            if ($fullName === "Scholar " || $fullName === '') {
                $fullName = "Scholar {$admNo}";
            }

            $email = self::resolveUniqueStudentEmail($data, $firstName, $lastName, $school->name);
            $username = $email;
            while (User::withoutGlobalScopes()->where('username', $username)->exists()) {
                $username = 'std_' . strtolower(Str::slug($firstName ?: 'scholar')) . '_' . random_int(1000, 99999);
            }

            $like = Qs::likeOperator();
            [$nalId, $stateId, $lgaId] = self::resolveDemographicIds($data, $like);
            $parent = self::resolveOrCreateParentUser($data, $school, $fullName, $stateId, $lgaId, $like);

            $studentUser = User::create([
                'name' => $fullName,
                'first_name' => $firstName ?: $fullName,
                'middle_name' => $middleName ?: null,
                'last_name' => $lastName ?: null,
                'username' => $username,
                'email' => $email,
                'phone' => $data['student_phone'] ?? ($data['phone'] ?? null),
                'dob' => !empty($dobRaw) ? $dobRaw : null,
                'gender' => $gender,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'state_id' => $stateId,
                'lga_id' => $lgaId,
                'nal_id' => $nalId,
                'user_type' => 'student',
                'school_id' => $schoolId,
                'password' => Hash::make($password),
                'code' => Qs::generateUserCode(),
                'must_change_password' => true,
            ]);
            $studentUser->setInitialTempPassword($password);
            $studentUser->save();

            $photoUrl = self::resolveStudentPhotoPath($data, $studentUser->id, true);
            $studentUpdates = [];
            if ($photoUrl !== null) {
                $studentUpdates['photo'] = $photoUrl;
            }
            if (!empty($data['blood_group'])) {
                try {
                    if ($bg = BloodGroup::where('name', trim($data['blood_group']))->first()) {
                        $studentUpdates['bg_id'] = $bg->id;
                    }
                } catch (Throwable $e) {
                    Log::debug('BloodGroup lookup skipped during student creation: ' . $e->getMessage());
                }
            }
            if ($studentUpdates !== []) {
                $studentUser->update($studentUpdates);
            }

            $calculatedAge = null;
            if (!empty($dobRaw)) {
                try {
                    $calculatedAge = Carbon::parse(str_replace('/', '-', $dobRaw))->age;
                } catch (Throwable $e) {
                    Log::debug('Invalid DOB format skipped during age computation: ' . $e->getMessage());
                }
            }

            $combinedNotes = (!empty($data['previous_school']) ? 'Prev School: ' . $data['previous_school'] . ' | ' : '')
                . ($data['notes'] ?? 'Enrolled via Lumora Centralized Student System.');

            $studentRecord = StudentRecord::create([
                'user_id' => $studentUser->id,
                'school_id' => $schoolId,
                'my_class_id' => $targetClass->id,
                'section_id' => $targetSection->id,
                'my_parent_id' => $parent['id'],
                'adm_no' => $admNo,
                'roll_number' => $data['roll_number'] ?? ($data['roll_no'] ?? 1),
                'session' => $session,
                'year_admitted' => $data['year_admitted'] ?? date('Y'),
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'student_status' => $data['student_status'] ?? 'active',
                'age' => $calculatedAge,
                'grad' => 0,
                'father_name' => $data['father_name'] ?? null,
                'father_phone' => $data['father_phone'] ?? null,
                'mother_name' => $data['mother_name'] ?? null,
                'mother_phone' => $data['mother_phone'] ?? null,
                'guardian1_occupation' => $data['father_occupation'] ?? ($data['guardian1_occupation'] ?? null),
                'guardian2_name' => $data['guardian_name'] ?? ($data['guardian2_name'] ?? null),
                'guardian2_phone' => $data['guardian_phone'] ?? ($data['guardian2_phone'] ?? null),
                'guardian2_relation' => $data['guardian_relation'] ?? ($data['guardian2_relation'] ?? null),
                'guardian2_email' => $data['guardian_email'] ?? ($data['guardian2_email'] ?? null),
                'guardian2_occupation' => $data['mother_occupation'] ?? ($data['guardian2_occupation'] ?? null),
                'emergency_contact_name' => $data['emergency_contact_name'] ?? ($data['father_name'] ?? null),
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? ($data['father_phone'] ?? null),
                'transport_required' => !empty($data['transport_required']),
                'transport_route' => $data['transport_route'] ?? null,
                'hostel_required' => !empty($data['hostel_required']),
                'medical_alert' => $data['medical_alert'] ?? null,
                'notes' => $combinedNotes,
                'apaar_id' => !empty($data['apaar_id']) ? strtoupper(trim((string) $data['apaar_id'])) : null,
                'pen_number' => !empty($data['pen_number']) ? strtoupper(trim((string) $data['pen_number'])) : null,
                'social_category' => $data['social_category'] ?? ($data['category'] ?? null),
            ]);

            self::generateInitialMandatoryInvoices($schoolId, $studentUser->id, $targetClass->id, $session);

            self::logStudentAudit(
                $performer,
                $schoolId,
                $studentUser->id,
                $fullName,
                $email,
                'student_created',
                "Registered student '{$fullName}' (Adm: {$admNo}) enrolled in {$targetClass->name} - Section {$targetSection->name}."
            );

            $parentUser = $parent['user'];
            $parentLogin = $parentUser ? ($parentUser->phone ?: ($parentUser->email ?: $parentUser->username)) : 'N/A';

            $existingWards = $parent['id']
                ? StudentRecord::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('my_parent_id', $parent['id'])
                    ->where('id', '!=', $studentRecord->id)
                    ->with(['user', 'my_class', 'section'])
                    ->get()
                    ->map(fn ($w) => [
                        'id' => $w->id,
                        'name' => $w->user?->name ?? 'Scholar',
                        'adm_no' => $w->adm_no,
                        'class_name' => $w->my_class?->name ?? 'Class',
                        'section_name' => $w->section?->name ?? 'A',
                    ])
                    ->toArray()
                : [];

            return [
                'success' => true,
                'student_record' => $studentRecord->fresh(['user', 'my_class', 'section', 'my_parent']),
                'user' => $studentUser,
                'admission_no' => $admNo,
                'class_name' => $targetClass->name,
                'section_name' => $targetSection->name,
                'temporary_password' => $password,
                'email' => $email,
                'username' => $username,
                'parent_credentials' => [
                    'id' => $parent['id'],
                    'name' => $parentUser?->name ?? $parent['name'],
                    'login_id' => $parentLogin,
                    'phone' => $parentUser?->phone ?? $parent['phone'],
                    'email' => $parentUser?->email ?? $parent['email'],
                    'username' => $parentUser?->username ?? '',
                    'temporary_password' => $parent['temp_password'],
                    'is_new' => $parent['is_new'],
                    'existing_wards' => $existingWards,
                ],
            ];
        });
    }

    /**
     * Authoritative Student Update.
     * Updates User & StudentRecord with strict tenant scoping and audit logging.
     */
    public static function updateStudent(int $id, array $data, ?User $performer = null): array
    {
        $studentRecord = StudentRecord::withoutGlobalScopes()->findOrFail($id);
        self::assertPerformerTenantAccess($studentRecord->school_id, $performer);

        $user = User::withoutGlobalScopes()->findOrFail($studentRecord->user_id);

        return DB::transaction(function () use ($studentRecord, $user, $data, $performer) {
            $names = self::composeStudentNames($data, $user);

            $userUpdate = [
                'name' => $names['full_name'] ?: $user->name,
                'first_name' => $names['first_name'] ?: $user->first_name,
                'middle_name' => $names['middle_name'] ?: $user->middle_name,
                'last_name' => $names['last_name'] ?: $user->last_name,
            ];

            if (isset($data['dob']) || isset($data['date_of_birth'])) {
                $userUpdate['dob'] = $data['dob'] ?? $data['date_of_birth'];
            }
            if (!empty($data['gender'])) {
                $userUpdate['gender'] = ucfirst(strtolower($data['gender']));
            }
            if (isset($data['student_phone']) || isset($data['phone'])) {
                $userUpdate['phone'] = $data['student_phone'] ?? $data['phone'];
            }

            foreach (['address', 'city', 'postal_code'] as $field) {
                if (isset($data[$field])) {
                    $userUpdate[$field] = $data[$field];
                }
            }
            foreach (['state_id', 'lga_id', 'nal_id'] as $intField) {
                if (isset($data[$intField]) && is_numeric($data[$intField]) && (int) $data[$intField] > 0) {
                    $userUpdate[$intField] = (int) $data[$intField];
                }
            }

            if (!empty($data['email']) && $data['email'] !== $user->email) {
                $conflict = User::withoutGlobalScopes()->where('email', $data['email'])->where('id', '!=', $user->id)->exists();
                if ($conflict) {
                    throw new InvalidArgumentException("Email '{$data['email']}' is already in use by another account.");
                }
                $userUpdate['email'] = $data['email'];
            }

            if ($photoUrl = self::resolveStudentPhotoPath($data, $user->id, false)) {
                $userUpdate['photo'] = $photoUrl;
            }

            $user->update($userUpdate);

            $srUpdate = [];
            if (isset($data['roll_number']) || isset($data['roll_no'])) {
                $srUpdate['roll_number'] = $data['roll_number'] ?? $data['roll_no'];
            }

            $allowedSrFields = [
                'admission_date',
                'student_status',
                'father_name',
                'father_phone',
                'mother_name',
                'mother_phone',
                'emergency_contact_name',
                'emergency_contact_phone',
                'transport_route',
                'medical_alert',
                'notes',
                'house',
                'apaar_id',
                'pen_number',
                'social_category',
            ];
            foreach ($allowedSrFields as $field) {
                if (isset($data[$field])) {
                    $srUpdate[$field] = $data[$field];
                }
            }

            foreach (['transport_required', 'hostel_required'] as $flag) {
                if (isset($data[$flag])) {
                    $srUpdate[$flag] = (bool) $data[$flag];
                }
            }

            $guardianAliases = [
                'guardian_name' => 'guardian2_name',
                'guardian_phone' => 'guardian2_phone',
                'guardian_relation' => 'guardian2_relation',
                'guardian_email' => 'guardian2_email',
                'father_occupation' => 'guardian1_occupation',
            ];
            foreach ($guardianAliases as $inputKey => $column) {
                if (isset($data[$inputKey])) {
                    $srUpdate[$column] = $data[$inputKey];
                }
            }

            if (!empty($data['my_class_id']) && $data['my_class_id'] != $studentRecord->my_class_id) {
                $newClass = MyClass::withoutGlobalScopes()
                    ->where('id', $data['my_class_id'])
                    ->where('school_id', $studentRecord->school_id)
                    ->first();
                if (!$newClass) {
                    throw new InvalidArgumentException("Invalid class ID {$data['my_class_id']} for this school.");
                }
                $srUpdate['my_class_id'] = $newClass->id;
            }
            if (!empty($data['section_id']) && $data['section_id'] != $studentRecord->section_id) {
                $targetClassId = $srUpdate['my_class_id'] ?? $studentRecord->my_class_id;
                $newSection = Section::withoutGlobalScopes()
                    ->where('id', $data['section_id'])
                    ->where('school_id', $studentRecord->school_id)
                    ->where('my_class_id', $targetClassId)
                    ->first();
                if (!$newSection) {
                    throw new InvalidArgumentException('Selected section does not belong to the student\'s class or school.');
                }
                $srUpdate['section_id'] = $newSection->id;
            } elseif (isset($srUpdate['my_class_id']) && $studentRecord->section_id) {
                $sectionValid = Section::withoutGlobalScopes()
                    ->where('id', $studentRecord->section_id)
                    ->where('school_id', $studentRecord->school_id)
                    ->where('my_class_id', $srUpdate['my_class_id'])
                    ->exists();
                if (!$sectionValid) {
                    throw new InvalidArgumentException('Please specify a valid section belonging to the selected class.');
                }
            }

            if ($srUpdate !== []) {
                $studentRecord->update($srUpdate);
            }

            self::logStudentAudit(
                $performer,
                $studentRecord->school_id,
                $user->id,
                $user->name,
                $user->email,
                'student_updated',
                "Updated scholar information for {$user->name} (Adm: {$studentRecord->adm_no})."
            );

            return [
                'success' => true,
                'student_record' => $studentRecord->fresh(['user', 'my_class', 'section', 'my_parent']),
            ];
        });
    }

    /**
     * Authoritative Academic Class Promotion.
     * Preserves historic placement in Promotion table and updates active enrollment across all modules.
     */
    public static function promoteStudent(int $id, array $data, ?User $performer = null): array
    {
        $studentRecord = StudentRecord::withoutGlobalScopes()->findOrFail($id);
        self::assertPerformerTenantAccess($studentRecord->school_id, $performer);

        $targetClassId = (int) ($data['target_class_id'] ?? 0);
        $targetClass = MyClass::withoutGlobalScopes()
            ->where('id', $targetClassId)
            ->where('school_id', $studentRecord->school_id)
            ->first();
        if (!$targetClass) {
            throw new InvalidArgumentException("Target class ID {$targetClassId} does not exist in this institution.");
        }

        $targetSectionId = (int) ($data['target_section_id'] ?? 0);
        $targetSection = $targetSectionId > 0
            ? Section::withoutGlobalScopes()
                ->where('id', $targetSectionId)
                ->where('my_class_id', $targetClass->id)
                ->where('school_id', $studentRecord->school_id)
                ->first()
            : null;
        $targetSection ??= self::findOrCreateDefaultSection($studentRecord->school_id, $targetClass->id);

        $targetSession = trim($data['target_session'] ?? Qs::getNextSession());
        $targetRollNumber = !empty($data['target_roll_number']) ? (int) $data['target_roll_number'] : $studentRecord->roll_number;

        return DB::transaction(function () use ($studentRecord, $targetClass, $targetSection, $targetSession, $targetRollNumber, $data, $performer) {
            $fromClassId = $studentRecord->my_class_id;
            $fromSectionId = $studentRecord->section_id;
            $fromSession = $studentRecord->session;

            $promotion = Promotion::create([
                'student_id' => $studentRecord->user_id,
                'from_class' => $fromClassId,
                'from_section' => $fromSectionId,
                'from_session' => $fromSession,
                'to_class' => $targetClass->id,
                'to_section' => $targetSection->id,
                'to_session' => $targetSession,
                'status' => 'promoted',
                'grad' => 0,
                'school_id' => $studentRecord->school_id,
                'authorized_by' => $performer?->id,
                'promotion_type' => 'annual_promotion',
                'promotion_code' => 'PROM-' . strtoupper(Str::random(8)),
                'certificate_issued_at' => now(),
            ]);

            $studentRecord->update([
                'my_class_id' => $targetClass->id,
                'section_id' => $targetSection->id,
                'session' => $targetSession,
                'roll_number' => $targetRollNumber,
                'promotion_status' => 'promoted',
                'grace_notes' => $data['notes'] ?? null,
            ]);

            self::logStudentAudit(
                $performer,
                $studentRecord->school_id,
                $studentRecord->user_id,
                $studentRecord->user->name ?? 'Scholar',
                $studentRecord->user->email ?? '',
                'student_promoted',
                "Promoted scholar '{$studentRecord->user->name}' from Class {$fromClassId} ({$fromSession}) to {$targetClass->name} ({$targetSession})."
            );

            return [
                'success' => true,
                'student_record' => $studentRecord->fresh(['user', 'my_class', 'section']),
                'promotion' => $promotion,
                'from_class_name' => MyClass::withoutGlobalScopes()->find($fromClassId)?->name ?? 'Previous Class',
                'to_class_name' => $targetClass->name,
                'session' => $targetSession,
            ];
        });
    }

    /**
     * Search student by Admission Number strictly scoped to school.
     */
    public static function searchByAdmissionNo(string $admNo, int $schoolId): ?StudentRecord
    {
        $cleanAdmNo = trim($admNo);
        if (empty($cleanAdmNo)) {
            return null;
        }

        $like = Qs::likeOperator();
        return StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($cleanAdmNo, $like) {
                $q->where('adm_no', $cleanAdmNo)
                    ->orWhere('adm_no', $like, "%{$cleanAdmNo}%")
                    ->orWhere('father_phone', $like, "%{$cleanAdmNo}%")
                    ->orWhere('mother_phone', $like, "%{$cleanAdmNo}%")
                    ->orWhereHas('user', function ($uq) use ($cleanAdmNo, $like) {
                        $uq->where('name', $like, "%{$cleanAdmNo}%")
                            ->orWhere('email', $like, "%{$cleanAdmNo}%")
                            ->orWhere('phone', $like, "%{$cleanAdmNo}%");
                    });
            })
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->first();
    }

    /**
     * Generate standard downloadable CSV template with field annotations and sample row.
     */
    public static function generateCsvTemplate(?string $className = null, ?string $sectionName = null): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'lumora_student_template_') . '.csv';
        $handle = fopen($tempPath, 'w');

        // Header Row
        fputcsv($handle, self::CSV_HEADERS);

        // Example Row (Practical and clean)
        $sampleRow = [
            'Aarav',
            'Kumar',
            'Sharma',
            '15/05/2012',
            'Male',
            'B+',
            'https://example.com/photos/aarav.jpg',
            'AADHAAR-8833-2211',
            '9876543210',
            'aarav.sharma@example.com',
            'Flat 402, Lotus Greens, Central Ave',
            'New Delhi',
            'Delhi',
            '110001',
            'Rajesh Sharma',
            '9876543211',
            'rajesh.sharma@example.com',
            'Software Engineer',
            'Sunita Sharma',
            '9876543212',
            'sunita.sharma@example.com',
            'Medical Practitioner',
            'Rajesh Sharma',
            '9876543211',
            'rajesh.sharma@example.com',
            'Father',
            'Flat 402, Lotus Greens, Central Ave',
            '01/04/2026',
            '2026-2027',
            $className ?: 'Class 1',
            $sectionName ?: 'A',
            '101',
            'Delhi Public School',
            'Rajesh Sharma',
            '9876543211',
            'No',
            '',
            'No',
            'None',
            'Enrolled via standard admissions cycle',
            '',
            '',
            'General',
        ];

        fputcsv($handle, $sampleRow);
        fclose($handle);

        return $tempPath;
    }

    /**
     * Determine regulatory age bracket for a given class.
     */
    public static function getExpectedAgeForClass(?string $className): ?array
    {
        if (empty($className))
            return null;
        $c = strtolower(trim($className));
        if (str_contains($c, 'nursery') || str_contains($c, 'pre-kg') || str_contains($c, 'playgroup')) {
            return ['min' => 2, 'max' => 4, 'standard' => 'Nursery'];
        }
        if (str_contains($c, 'lkg') || str_contains($c, 'ukg') || str_contains($c, 'kg') || str_contains($c, 'kindergarten')) {
            return ['min' => 4, 'max' => 6, 'standard' => 'Kindergarten'];
        }
        if (preg_match('/(\d+)/', $c, $matches)) {
            $grade = (int) $matches[1];
            if ($grade >= 1 && $grade <= 12) {
                return ['min' => $grade + 4, 'max' => $grade + 7, 'standard' => "Class {$grade}"];
            }
        }
        return null;
    }

    /**
     * Parse and pre-validate CSV rows with full duplicate protection and field verification.
     */
    public static function previewCsv(UploadedFile $file, int $schoolId, ?int $forceClassId = null, ?int $forceSectionId = null, ?UploadedFile $photosZip = null): array
    {
        $school = School::findOrFail($schoolId);
        $forcedClass = $forceClassId ? MyClass::withoutGlobalScopes()->where('school_id', $school->id)->find($forceClassId) : null;
        $forcedSection = $forceSectionId ? Section::withoutGlobalScopes()->where('school_id', $school->id)->find($forceSectionId) : null;

        $rawRows = StudentOnboardingService::parseRowsFromFile($file);
        if (count($rawRows) < 2) {
            return [
                'success' => false,
                'errors' => ['Uploaded spreadsheet file is empty or missing data rows.'],
                'preview' => [],
            ];
        }

        $zipPhotos = $photosZip ? StudentOnboardingService::extractPhotosZip($photosZip, $school->id) : [];
        $zipPhotosLower = array_change_key_case($zipPhotos, CASE_LOWER);

        $headerMap = self::buildCsvHeaderMap($rawRows[0]);
        $schoolClasses = MyClass::withoutGlobalScopes()->where('school_id', $school->id)->get()->keyBy(fn ($c) => strtolower(trim($c->name)));
        $schoolSections = Section::withoutGlobalScopes()->where('school_id', $school->id)->get();

        $dataRows = array_slice($rawRows, 1);
        $emailIdx = $headerMap['student_email'] ?? null;
        $candidateEmails = [];
        if ($emailIdx !== null) {
            foreach ($dataRows as $row) {
                $val = isset($row[$emailIdx]) ? trim((string) $row[$emailIdx]) : '';
                if ($val !== '') {
                    $candidateEmails[] = $val;
                }
            }
        }
        $existingEmails = [];
        if ($candidateEmails !== []) {
            $lowerCandidates = array_values(array_unique(array_map('strtolower', $candidateEmails)));
            $existingEmails = User::withoutGlobalScopes()
                ->whereIn(DB::raw('LOWER(email)'), $lowerCandidates)
                ->pluck('email')
                ->map(fn ($e) => strtolower((string) $e))
                ->flip()
                ->all();
        }

        $previewRecords = [];
        $validationErrors = [];
        $duplicateEmailCheck = [];
        $previewSeq = StudentRecord::withoutGlobalScopes()->count() + 1;

        foreach ($dataRows as $idx => $row) {
            $rowNum = $idx + 2;
            if (empty(array_filter($row))) {
                continue;
            }

            $getVal = fn (string $key): string => isset($row[$headerMap[$key] ?? -1]) ? trim((string) $row[$headerMap[$key]]) : '';

            $firstName = $getVal('first_name');
            $middleName = $getVal('middle_name');
            $lastName = $getVal('last_name');
            $className = $getVal('class_name');
            $sectionName = $getVal('section_name');
            $email = $getVal('student_email');
            $gender = ucfirst(strtolower($getVal('gender')));

            $rowErrors = [];
            if ($firstName === '') {
                $rowErrors[] = 'First Name is mandatory.';
            }
            if ($lastName === '') {
                $rowErrors[] = 'Last Name is mandatory.';
            }

            $class = null;
            $section = null;
            if ($forcedClass) {
                $class = $forcedClass;
                $section = $forcedSection ?: $schoolSections->firstWhere('my_class_id', $class->id);
                $className = $class->name;
                $sectionName = $section ? $section->name : 'A';
            } elseif ($className === '') {
                $rowErrors[] = 'Target Class Name is mandatory.';
            } else {
                $class = $schoolClasses->get(strtolower(trim($className)));
                if (!$class) {
                    $rowErrors[] = "Class '{$className}' does not exist in {$school->name}. Please create this class first.";
                } else {
                    $section = $schoolSections->first(
                        fn ($s) => $s->my_class_id === $class->id && strtolower(trim($s->name)) === strtolower(trim($sectionName))
                    ) ?: $schoolSections->firstWhere('my_class_id', $class->id);
                }
            }

            if ($email !== '') {
                $lowerEmail = strtolower($email);
                if (in_array($lowerEmail, $duplicateEmailCheck, true)) {
                    $rowErrors[] = "Email '{$email}' appears multiple times in this CSV file.";
                } elseif (isset($existingEmails[$lowerEmail])) {
                    $rowErrors[] = "Email '{$email}' is already registered in the system.";
                } else {
                    $duplicateEmailCheck[] = $lowerEmail;
                }
            }

            $photoUrl = self::resolvePreviewRowPhoto($getVal('photo_url') ?: $getVal('photo'), $getVal('roll_number'), $zipPhotosLower);
            $dobVal = $getVal('date_of_birth');
            $ageAdvisory = self::buildAgeAdvisory($dobVal, $class?->name ?? $className, $className);

            $record = [
                'row_number' => $rowNum,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'full_name' => trim("{$firstName} {$middleName} {$lastName}"),
                'date_of_birth' => $dobVal,
                'default_password_preview' => User::formatDobPassword($dobVal) ?: 'Welcome@123',
                'gender' => in_array($gender, ['Male', 'Female', 'Other'], true) ? $gender : 'Male',
                'blood_group' => $getVal('blood_group'),
                'photo_url' => $photoUrl,
                'national_id' => $getVal('national_id'),
                'previous_school' => $getVal('previous_school'),
                'age_advisory' => $ageAdvisory,
                'student_phone' => $getVal('student_phone'),
                'student_email' => $email,
                'address' => $getVal('address'),
                'city' => $getVal('city'),
                'state' => $getVal('state'),
                'postal_code' => $getVal('postal_code'),
                'father_name' => $getVal('father_name'),
                'father_phone' => $getVal('father_phone'),
                'father_email' => $getVal('father_email'),
                'father_occupation' => $getVal('father_occupation'),
                'mother_name' => $getVal('mother_name'),
                'mother_phone' => $getVal('mother_phone'),
                'mother_email' => $getVal('mother_email'),
                'mother_occupation' => $getVal('mother_occupation'),
                'guardian_name' => $getVal('guardian_name'),
                'guardian_phone' => $getVal('guardian_phone'),
                'guardian_email' => $getVal('guardian_email'),
                'guardian_relation' => $getVal('guardian_relation'),
                'guardian_address' => $getVal('guardian_address'),
                'admission_date' => $getVal('admission_date') ?: now()->toDateString(),
                'academic_session' => $getVal('academic_session') ?: Qs::getCurrentSession(),
                'class_name' => $class?->name ?? $className,
                'class_id' => $class?->id,
                'section_name' => $section?->name ?? ($sectionName ?: 'A'),
                'section_id' => $section?->id,
                'roll_number' => $getVal('roll_number') ?: ($idx + 1),
                'emergency_contact_name' => $getVal('emergency_contact_name'),
                'emergency_contact_phone' => $getVal('emergency_contact_phone'),
                'transport_required' => strtolower($getVal('transport_required')) === 'yes' ? 1 : 0,
                'transport_route' => $getVal('transport_route'),
                'hostel_required' => strtolower($getVal('hostel_required')) === 'yes' ? 1 : 0,
                'medical_alert' => $getVal('medical_alert'),
                'notes' => $getVal('notes'),
                'apaar_id' => $getVal('apaar_id'),
                'pen_number' => $getVal('pen_number'),
                'social_category' => $getVal('social_category'),
                'auto_adm_no' => 'LUM-' . date('Y') . '-' . str_pad((string) ($previewSeq++), 4, '0', STR_PAD_LEFT),
                'is_valid' => empty($rowErrors),
                'errors' => $rowErrors,
            ];

            if (!empty($rowErrors)) {
                $validationErrors[$rowNum] = $rowErrors;
            }

            $previewRecords[] = $record;
        }

        $validRecords = array_values(array_filter($previewRecords, fn ($r) => $r['is_valid']));

        return [
            'success' => true,
            'total_rows' => count($previewRecords),
            'valid_count' => count($validRecords),
            'error_count' => count($validationErrors),
            'preview' => $previewRecords,
            'preview_rows' => $previewRecords,
            'valid_records' => $validRecords,
            'errors' => $validationErrors,
        ];
    }

    /**
     * Commit verified CSV rows into production database with safe transaction batching.
     */
    public static function commitCsv(array $validRecords, int $schoolId, ?User $performer = null, ?int $forceClassId = null, ?int $forceSectionId = null): array
    {
        $school = School::findOrFail($schoolId);
        $created = [];
        $admNos = [];

        DB::transaction(function () use ($validRecords, $schoolId, $performer, $forceClassId, $forceSectionId, &$created, &$admNos) {
            foreach ($validRecords as $row) {
                // Ensure class_id and school_id
                $row['school_id'] = $schoolId;
                $targetClassId = (!empty($row['class_id'])) ? $row['class_id'] : ($forceClassId ?: ($row['my_class_id'] ?? null));
                $row['class_id'] = $targetClassId;
                $row['my_class_id'] = $targetClassId;
                if (!empty($row['section_id'])) {
                    // keep detected section from CSV
                } elseif ($forceSectionId) {
                    $row['section_id'] = $forceSectionId;
                }
                $row['adm_no'] = null; // Forces server-side generation

                $result = self::createStudent($row, $performer);
                $pCreds = $result['parent_credentials'] ?? [];
                $created[] = [
                    'id' => $result['student_record']->id,
                    'name' => $result['student_record']->user->name,
                    'adm_no' => $result['admission_no'],
                    'class_name' => $result['class_name'],
                    'section_name' => $result['section_name'],
                    'email' => $result['email'],
                    'temporary_password' => $result['temporary_password'],
                    'parent_name' => $pCreds['name'] ?? 'Guardian',
                    'parent_login' => $pCreds['login_id'] ?? ($pCreds['email'] ?? 'N/A'),
                    'parent_phone' => $pCreds['phone'] ?? '',
                    'parent_password' => $pCreds['temporary_password'] ?? 'Existing Parent',
                    'parent_is_new' => $pCreds['is_new'] ?? false,
                ];
                $admNos[] = $result['admission_no'];
            }
        });

        return [
            'success' => true,
            'imported_count' => count($created),
            'admission_numbers' => $admNos,
            'created_students' => $created,
        ];
    }

    /**
     * Sequential Auto-Assignment of Roll Numbers for a Class / Section.
     * Orders active students alphabetically by name and updates their roll numbers.
     */
    public static function autoAssignRollNumbers(int $schoolId, int $classId, ?int $sectionId = null, ?User $performer = null): array
    {
        $targetClass = MyClass::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($classId);

        $query = StudentRecord::withoutGlobalScopes()
            ->join('users', 'student_records.user_id', '=', 'users.id')
            ->where('student_records.school_id', $schoolId)
            ->where('student_records.my_class_id', $classId)
            ->whereNotIn('student_records.student_status', ['transferred', 'withdrawn'])
            ->select('student_records.*')
            ->orderBy('users.name', 'asc');

        if ($sectionId) {
            $query->where('student_records.section_id', $sectionId);
        }

        $students = $query->get();

        DB::transaction(function () use ($students) {
            $roll = 1;
            foreach ($students as $sr) {
                $sr->update(['roll_number' => $roll]);
                $roll++;
            }
        });

        self::logStudentAudit(
            $performer,
            $schoolId,
            null,
            "Class {$targetClass->name}",
            null,
            'roll_numbers_assigned',
            'Auto-assigned sequential roll numbers (1 to ' . count($students) . ") for {$targetClass->name}" . ($sectionId ? ' Section' : '') . '.'
        );

        return [
            'success' => true,
            'updated_count' => count($students),
            'class_name' => $targetClass->name,
        ];
    }

    /**
     * Inter-Class or Section Transfer.
     */
    public static function transferStudent(int $studentId, int $targetClassId, ?int $targetSectionId = null, ?User $performer = null): array
    {
        $studentRecord = StudentRecord::withoutGlobalScopes()->with(['user', 'my_class', 'section'])->findOrFail($studentId);
        self::assertPerformerTenantAccess($studentRecord->school_id, $performer, 'TENANT ISOLATION BREACH: Unauthorized transfer across organizations.');

        $targetClass = MyClass::withoutGlobalScopes()->where('school_id', $studentRecord->school_id)->findOrFail($targetClassId);
        $targetSection = $targetSectionId
            ? Section::withoutGlobalScopes()->where('school_id', $studentRecord->school_id)->where('my_class_id', $targetClass->id)->findOrFail($targetSectionId)
            : self::findOrCreateDefaultSection($studentRecord->school_id, $targetClass->id, true);

        $oldClass = $studentRecord->my_class?->name ?? 'Previous Class';
        $oldSection = $studentRecord->section?->name ?? 'A';

        $studentRecord->update([
            'my_class_id' => $targetClass->id,
            'section_id' => $targetSection->id,
        ]);

        self::logStudentAudit(
            $performer,
            $studentRecord->school_id,
            $studentRecord->user_id,
            $studentRecord->user?->name ?? 'Scholar',
            null,
            'student_transferred',
            "Transferred scholar from {$oldClass} ({$oldSection}) to {$targetClass->name} ({$targetSection->name})."
        );

        return [
            'success' => true,
            'student' => $studentRecord->fresh(['user', 'my_class', 'section']),
            'from_class' => $oldClass,
            'to_class' => $targetClass->name,
            'to_section' => $targetSection->name,
        ];
    }

    /**
     * Issue Official CBSE / State Board Transfer Certificate (TC) & Process Student Withdrawal.
     */
    public static function issueTransferCertificate(int $studentId, array $data, ?User $performer = null): array
    {
        $studentRecord = StudentRecord::withoutGlobalScopes()->with(['user', 'my_class', 'section'])->findOrFail($studentId);

        if ($performer && !in_array($performer->user_type, ['principal', 'super_admin'], true)) {
            throw new AuthorizationException('Institutional Access Violation: Statutory Transfer Certificate (TC) generation is strictly restricted to the Principal Panel.');
        }

        self::assertPerformerTenantAccess($studentRecord->school_id, $performer, 'TENANT ISOLATION BREACH: Unauthorized action.');

        $schoolId = $studentRecord->school_id;
        if (!empty($data['certificate_no'])) {
            $certNo = $data['certificate_no'];
        } else {
            do {
                $certNo = 'TC/' . date('Y') . '/' . $schoolId . '/' . random_int(1000, 99999);
            } while (StudentTransferCertificate::withoutGlobalScopes()->where('certificate_no', $certNo)->exists());
        }
        $verificationCode = strtoupper(Str::random(10));

        $tc = DB::transaction(function () use ($studentRecord, $schoolId, $certNo, $verificationCode, $data) {
            $certificate = StudentTransferCertificate::create([
                'school_id' => $schoolId,
                'student_id' => $studentRecord->id,
                'certificate_no' => $certNo,
                'certificate_type' => $data['certificate_type'] ?? 'transfer',
                'reason_for_leaving' => $data['reason_for_leaving'] ?? ($data['reason'] ?? 'Relocation / Higher Studies'),
                'conduct_rating' => $data['conduct_rating'] ?? 'Exemplary',
                'library_cleared' => !empty($data['library_cleared']) || !isset($data['library_cleared']),
                'fees_cleared' => !empty($data['fees_cleared']) || !isset($data['fees_cleared']),
                'issued_date' => $data['issued_date'] ?? date('Y-m-d'),
                'signed_by_principal' => true,
                'principal_remarks' => $data['principal_remarks'] ?? 'Cleared all institutional dues. Permitted to seek admission elsewhere.',
                'verification_code' => $verificationCode,
            ]);

            $studentRecord->update([
                'student_status' => 'transferred',
                'grad' => 1,
                'grad_date' => date('Y-m-d'),
                'notes' => trim(($studentRecord->notes ?? '') . " | TC #{$certNo} issued on " . date('Y-m-d')),
            ]);

            return $certificate;
        });

        self::logStudentAudit(
            $performer,
            $schoolId,
            $studentRecord->user_id,
            $studentRecord->user?->name ?? 'Scholar',
            null,
            'tc_issued',
            "Issued Transfer Certificate #{$certNo} for {$studentRecord->user?->name}. Student marked as transferred."
        );

        return [
            'success' => true,
            'tc' => $tc,
            'student' => $studentRecord->fresh(['user', 'my_class', 'section']),
        ];
    }

    /**
     * Compile 360-degree Student Dossier.
     */
    public static function getStudentDossier(int $studentId, int $schoolId): array
    {
        $sr = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->findOrFail($studentId);

        $siblings = $sr->my_parent_id
            ? StudentRecord::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('my_parent_id', $sr->my_parent_id)
                ->where('id', '!=', $sr->id)
                ->with(['user', 'my_class', 'section'])
                ->get()
                ->map(fn ($w) => [
                    'id' => $w->id,
                    'name' => $w->user?->name ?? 'Sibling',
                    'adm_no' => $w->adm_no,
                    'class_name' => $w->my_class?->name ?? '',
                    'section_name' => $w->section?->name ?? '',
                    'photo' => $w->user?->photo,
                ])
            : [];

        $promotions = Promotion::withoutGlobalScopes()
            ->where('student_id', $sr->user_id)
            ->with(['fc', 'tc'])
            ->latest()
            ->get()
            ->map(fn ($p) => [
                'session' => $p->from_session . ' → ' . $p->to_session,
                'from_class' => $p->fc?->name ?? 'N/A',
                'to_class' => $p->tc?->name ?? 'N/A',
                'status' => $p->status,
                'date' => $p->created_at?->format('d M Y') ?? '',
            ]);

        $feeTotals = PaymentRecord::withoutGlobalScopes()
            ->where('student_id', $sr->user_id)
            ->selectRaw('COALESCE(SUM(amt_paid), 0) as total_paid, COALESCE(SUM(balance), 0) as total_due')
            ->toBase()
            ->first();
        $totalPaid = (float) ($feeTotals->total_paid ?? 0);
        $totalDue = (float) ($feeTotals->total_due ?? 0);
        $totalBilled = $totalDue + $totalPaid;

        $attendanceTotals = StudentDailyAttendance::withoutGlobalScopes()
            ->where('student_record_id', $sr->id)
            ->selectRaw("COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'late', 'half_day') THEN 1 ELSE 0 END) as present_days")
            ->toBase()
            ->first();
        $totalAttendanceDays = (int) ($attendanceTotals->total_days ?? 0);
        $presentDays = (int) ($attendanceTotals->present_days ?? 0);
        $attendancePct = $totalAttendanceDays > 0 ? round(($presentDays / $totalAttendanceDays) * 100, 1) : 0.0;

        $tc = StudentTransferCertificate::withoutGlobalScopes()
            ->where('student_id', $sr->id)
            ->latest()
            ->first();

        return [
            'student' => $sr,
            'user' => $sr->user,
            'class_name' => $sr->my_class?->name ?? 'Unassigned',
            'section_name' => $sr->section?->name ?? 'A',
            'parent' => $sr->my_parent,
            'siblings' => $siblings,
            'promotions' => $promotions,
            'fees' => [
                'billed' => $totalBilled,
                'paid' => $totalPaid,
                'due' => $totalDue,
            ],
            'attendance' => [
                'percentage' => $attendancePct,
                'total_days' => $totalAttendanceDays,
                'present_days' => $presentDays,
            ],
            'tc' => $tc,
        ];
    }

    private static function assertPerformerTenantAccess(int $studentSchoolId, ?User $performer, string $message = 'TENANT ISOLATION BREACH: Unauthorized access to student from another institution.'): void
    {
        if ($performer && $performer->user_type !== 'super_admin' && (!$performer->school_id || $studentSchoolId != $performer->school_id)) {
            throw new InvalidArgumentException($message);
        }
    }

    private static function findOrCreateDefaultSection(int $schoolId, int $classId, bool $activeOnCreate = false, bool $scopeSchool = true): Section
    {
        $query = Section::withoutGlobalScopes()->where('my_class_id', $classId);
        if ($scopeSchool) {
            $query->where('school_id', $schoolId);
        }
        if ($existing = $query->first()) {
            return $existing;
        }

        $defaults = $activeOnCreate ? ['active' => 1] : [];

        return Section::withoutGlobalScopes()->firstOrCreate(
            ['name' => 'A', 'my_class_id' => $classId, 'school_id' => $schoolId],
            $defaults
        );
    }

    private static function resolveClassAndSectionForStudent(int $schoolId, array $data): array
    {
        $classId = $data['my_class_id'] ?? ($data['class_id'] ?? null);
        if ($classId) {
            $targetClass = MyClass::withoutGlobalScopes()->where('id', $classId)->where('school_id', $schoolId)->first();
            if (!$targetClass) {
                throw new InvalidArgumentException("Invalid class ID {$classId} for school ID {$schoolId}.");
            }
        } else {
            $targetClass = MyClass::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->orderBy('pipeline_order')
                ->orderBy('id')
                ->first();
        }

        if (!$targetClass) {
            throw new InvalidArgumentException("No valid academic class found for school ID {$schoolId}. Please create a class first.");
        }

        $sectionId = $data['section_id'] ?? null;
        if ($sectionId) {
            $targetSection = Section::withoutGlobalScopes()
                ->where('id', $sectionId)
                ->where('school_id', $schoolId)
                ->where('my_class_id', $targetClass->id)
                ->first();
            if (!$targetSection) {
                throw new InvalidArgumentException("Invalid section ID {$sectionId} for class {$targetClass->id} in school {$schoolId}.");
            }
        } else {
            $targetSection = self::findOrCreateDefaultSection($schoolId, $targetClass->id, false, false);
        }

        return [$targetClass, $targetSection];
    }

    private static function composeStudentNames(array $data, ?User $existing = null): array
    {
        $firstName = trim((string) ($data['first_name'] ?? ($existing?->first_name ?? '')));
        $middleName = trim((string) ($data['middle_name'] ?? ($existing?->middle_name ?? '')));
        $lastName = trim((string) ($data['last_name'] ?? ($existing?->last_name ?? '')));
        $rawName = !empty($data['name']) ? $data['name'] : implode(' ', array_filter([$firstName, $middleName, $lastName]));
        $fullName = trim((string) preg_replace('/\s+/', ' ', (string) $rawName));

        return [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'full_name' => $fullName,
        ];
    }

    private static function resolveUniqueStudentEmail(array $data, string $firstName, string $lastName, string $schoolName): string
    {
        $email = self::firstNonEmpty($data, 'email', 'student_email') ?? '';
        if ($email !== '') {
            if (User::withoutGlobalScopes()->where('email', $email)->exists()) {
                throw new InvalidArgumentException("Email address '{$email}' is already registered to an existing account.");
            }
            return $email;
        }

        $slugName = Str::slug($firstName . '.' . $lastName) ?: 'student';
        $domain = Str::slug($schoolName) . '.edu';
        do {
            $candidate = $slugName . '.' . rand(1000, 99999) . '@' . $domain;
        } while (User::withoutGlobalScopes()->where('email', $candidate)->orWhere('username', $candidate)->exists());

        return $candidate;
    }

    private static function resolveDemographicIds(array $data, string $like): array
    {
        $nalId = $data['nal_id'] ?? null;
        if (!$nalId) {
            $nalId = Nationality::where('name', 'Indian')->first()?->id ?? 1;
        }

        $stateId = $data['state_id'] ?? null;
        if (!$stateId && !empty($data['state'])) {
            $stateId = State::where('name', $like, trim($data['state']))->first()?->id;
        }

        $lgaId = $data['lga_id'] ?? null;
        if (!$lgaId && (!empty($data['district']) || !empty($data['city']))) {
            $districtSearch = !empty($data['district']) ? trim($data['district']) : trim($data['city']);
            $lgaQuery = Lga::where('name', $like, '%' . $districtSearch . '%');
            if ($stateId) {
                $lgaQuery->where('state_id', $stateId);
            }
            if ($lgaRecord = $lgaQuery->first()) {
                $lgaId = $lgaRecord->id;
                $stateId ??= $lgaRecord->state_id;
            }
        }

        return [$nalId, $stateId, $lgaId];
    }

    private static function resolveOrCreateParentUser(array $data, School $school, string $fullName, ?int $stateId, ?int $lgaId, string $like): array
    {
        $schoolId = $school->id;
        $parentId = $data['my_parent_id'] ?? null;
        $fatherPhone = !empty($data['father_phone']) ? trim($data['father_phone']) : null;
        $motherPhone = !empty($data['mother_phone']) ? trim($data['mother_phone']) : null;
        $guardianPhone = !empty($data['guardian_phone']) ? trim($data['guardian_phone']) : null;
        $contactPhone = $fatherPhone ?: ($guardianPhone ?: $motherPhone);

        $parentName = self::firstNonEmpty($data, 'father_name', 'guardian_name', 'mother_name') ?? ('Parent of ' . $fullName);
        $parentEmail = self::firstNonEmpty($data, 'father_email', 'guardian_email', 'mother_email');

        $parentUser = $parentId ? User::withoutGlobalScopes()->where('school_id', $schoolId)->find($parentId) : null;
        $cleanPhone = $contactPhone ? preg_replace('/[^0-9]/', '', $contactPhone) : null;

        if (!$parentUser && $contactPhone) {
            $lastTenDigits = ($cleanPhone && strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : null;
            $parentUser = User::withoutGlobalScopes()
                ->where('user_type', 'parent')
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($contactPhone, $cleanPhone, $lastTenDigits, $like) {
                    $q->where('phone', $contactPhone)->orWhere('phone2', $contactPhone);
                    if ($cleanPhone) {
                        $q->orWhere('phone', $cleanPhone)->orWhere('username', $cleanPhone);
                    }
                    if ($lastTenDigits) {
                        $q->orWhere('phone', $like, '%' . $lastTenDigits)->orWhere('username', $like, '%' . $lastTenDigits);
                    }
                })
                ->first();
        }

        if (!$parentUser && $parentEmail) {
            $parentUser = User::withoutGlobalScopes()
                ->where('user_type', 'parent')
                ->where('school_id', $schoolId)
                ->where('email', $parentEmail)
                ->first();
        }

        if ($parentUser) {
            return [
                'user' => $parentUser,
                'id' => $parentUser->id,
                'name' => $parentName,
                'phone' => $contactPhone,
                'email' => $parentEmail,
                'temp_password' => 'Existing account password (Unchanged)',
                'is_new' => false,
            ];
        }

        $parentTempPassword = 'Par@' . mt_rand(100000, 999999);
        $baseParentUsername = $cleanPhone ?: ('par_' . strtolower(Str::slug($parentName)));
        $parentUsername = $baseParentUsername;
        for ($counter = 1; $counter <= 10 && User::withoutGlobalScopes()->where('username', $parentUsername)->exists(); $counter++) {
            $parentUsername = $baseParentUsername . '_' . rand(100, 999);
        }

        if ($parentEmail && User::withoutGlobalScopes()->where('email', $parentEmail)->exists()) {
            $parentEmail = null;
        }
        if (!$parentEmail) {
            $cleanSlug = strtolower(Str::slug($parentName)) ?: 'guardian';
            $parentEmail = 'parent.' . $cleanSlug . '.' . rand(100, 999) . '@' . ($school->slug ?? 'school') . '.internal';
        }

        $parentUser = User::create([
            'name' => $parentName,
            'first_name' => explode(' ', $parentName)[0] ?? $parentName,
            'last_name' => explode(' ', $parentName)[1] ?? '',
            'username' => $parentUsername,
            'email' => $parentEmail,
            'phone' => $contactPhone ?: null,
            'phone2' => $motherPhone ?: null,
            'address' => $data['address'] ?? ($data['guardian_address'] ?? null),
            'state_id' => $stateId,
            'lga_id' => $lgaId,
            'user_type' => 'parent',
            'school_id' => $schoolId,
            'password' => Hash::make($parentTempPassword),
            'code' => Qs::generateUserCode(),
            'must_change_password' => false,
        ]);
        $parentUser->setInitialTempPassword($parentTempPassword);
        $parentUser->save();

        return [
            'user' => $parentUser,
            'id' => $parentUser->id,
            'name' => $parentName,
            'phone' => $contactPhone,
            'email' => $parentEmail,
            'temp_password' => $parentTempPassword,
            'is_new' => true,
        ];
    }

    private static function resolveStudentPhotoPath(array $data, int $userId, bool $allowUrlFallback): ?string
    {
        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $allowedImageMimes = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];
            $mime = strtolower((string) $data['photo']->getMimeType());
            if (!isset($allowedImageMimes[$mime])) {
                throw new InvalidArgumentException('Unsupported photo file type. Allowed formats: JPG, PNG, WEBP, GIF.');
            }
            $destDir = public_path('uploads/students');
            if (!file_exists($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $photoName = 'student_' . $userId . '_' . time() . '.' . $allowedImageMimes[$mime];
            $data['photo']->move($destDir, $photoName);

            return asset('uploads/students/' . $photoName);
        }

        if (!$allowUrlFallback) {
            return null;
        }

        foreach (['photo_url', 'photo'] as $key) {
            $candidate = $data[$key] ?? null;
            if (!is_string($candidate) || trim($candidate) === '' || !filter_var($candidate, FILTER_VALIDATE_URL)) {
                continue;
            }
            $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function firstNonEmpty(array $data, string ...$keys): ?string
    {
        foreach ($keys as $key) {
            $raw = $data[$key] ?? null;
            if ($raw === null || is_array($raw) || is_object($raw)) {
                continue;
            }
            $trimmed = trim((string) $raw);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return null;
    }

    private static function generateInitialMandatoryInvoices(int $schoolId, int $studentUserId, int $classId, string $session): void
    {
        $payments = Payment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('year', $session)
            ->whereNull('source_type')
            ->where(fn ($q) => $q->where('my_class_id', $classId)->orWhereNull('my_class_id'))
            ->get();

        foreach ($payments as $payment) {
            PaymentRecord::withoutGlobalScopes()->firstOrCreate(
                [
                    'student_id' => $studentUserId,
                    'payment_id' => $payment->id,
                    'year' => $session,
                ],
                [
                    'school_id' => $schoolId,
                    'amt_paid' => 0,
                    'balance' => $payment->amount,
                    'paid' => false,
                    'concession_amount' => 0,
                    'status' => 'pending',
                    'ref_no' => 'PR-' . strtoupper(Str::random(10)),
                ]
            );
        }
    }

    private static function buildCsvHeaderMap(array $rawHeaders): array
    {
        $headerRow = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeaders);
        $headerMap = [];
        foreach (self::CSV_HEADERS as $index => $expected) {
            $foundIndex = array_search($expected, $headerRow);
            if ($foundIndex === false) {
                $normExp = str_replace('_', '', $expected);
                foreach ($headerRow as $hIdx => $hVal) {
                    $normH = str_replace([' ', '_', "'", '’'], '', strtolower($hVal));
                    if ($normH === $normExp) {
                        $foundIndex = $hIdx;
                        break;
                    }
                }
            }
            $headerMap[$expected] = $foundIndex !== false ? $foundIndex : $index;
        }

        return $headerMap;
    }

    private static function resolvePreviewRowPhoto(string $photoUrl, string $rollNumber, array $zipPhotosLower): string
    {
        if ($zipPhotosLower === []) {
            return $photoUrl;
        }
        if ($photoUrl !== '') {
            $basePhotoKey = strtolower(basename($photoUrl));
            return $zipPhotosLower[$basePhotoKey] ?? $photoUrl;
        }
        $rollKey = trim($rollNumber);
        if ($rollKey === '') {
            return '';
        }
        foreach ([$rollKey . '.jpg', $rollKey . '.jpeg', $rollKey . '.png'] as $candidate) {
            $lower = strtolower($candidate);
            if (isset($zipPhotosLower[$lower])) {
                return $zipPhotosLower[$lower];
            }
        }

        return '';
    }

    private static function buildAgeAdvisory(string $dobVal, string $resolvedClassName, string $rawClassName): ?string
    {
        if ($dobVal === '') {
            return null;
        }
        try {
            $calcAge = Carbon::parse(str_replace('/', '-', $dobVal))->age;
            $expectedAge = self::getExpectedAgeForClass($resolvedClassName);
            if ($expectedAge && ($calcAge < $expectedAge['min'] || $calcAge > $expectedAge['max'])) {
                return "Age {$calcAge} is outside standard {$expectedAge['min']}–{$expectedAge['max']} yrs for {$rawClassName}.";
            }
        } catch (Throwable $e) {
            Log::debug('CSV DOB parse skipped during import preview: ' . $e->getMessage());
        }

        return null;
    }

    private static function logStudentAudit(?User $performer, int $schoolId, ?int $targetUserId, string $targetName, ?string $targetEmail, string $action, string $details): void
    {
        if (!$performer) {
            return;
        }
        $payload = [
            'performed_by' => $performer->id,
            'school_id' => $schoolId,
            'target_user_id' => $targetUserId,
            'target_user_type' => 'student',
            'target_user_name' => $targetName,
            'action' => $action,
            'details' => $details,
        ];
        if ($targetEmail !== null) {
            $payload['target_user_email'] = $targetEmail;
        }
        CredentialAuditLog::log($payload);
    }
}
