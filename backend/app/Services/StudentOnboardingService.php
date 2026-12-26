<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;
use ZipArchive;

class StudentOnboardingService
{
    /**
     * Exact 39 columns required by the Lumora Student Onboarding Specification.
     */
    public const HEADERS = [
        'admission_no',
        'first_name',
        'middle_name',
        'last_name',
        'date_of_birth',
        'gender',
        'photo_filename',
        'academic_session',
        'admission_date',
        'class_name',
        'section_name',
        'roll_number',
        'student_status',
        'guardian1_name',
        'guardian1_relation',
        'guardian1_phone',
        'guardian1_email',
        'guardian1_address',
        'guardian2_name',
        'guardian2_phone',
        'address_line1',
        'city',
        'state',
        'postal_code',
        'emergency_contact_name',
        'emergency_contact_phone',
        'student_phone',
        'student_email',
        'nationality',
        'house',
        'guardian1_occupation',
        'guardian2_relation',
        'guardian2_email',
        'guardian2_occupation',
        'transport_required',
        'transport_route',
        'hostel_required',
        'medical_alert',
        'notes',
    ];

    /**
     * Generate sample downloadable spreadsheet.
     */
    public static function generateSampleSpreadsheet(string $format = 'xlsx'): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Student Onboarding');

        // Headers
        $colIndex = 1;
        foreach (self::HEADERS as $header) {
            $sheet->setCellValue([$colIndex++, 1], $header);
        }

        // Fictional Example Row
        $exampleRow = [
            'ADM-2026-001',
            'Aarav',
            'Kumar',
            'Sharma',
            '15/05/2012',
            'Male',
            'ADM-2026-001.jpg',
            '2026-2027',
            '01/04/2026',
            'Primary 1',
            'A',
            '101',
            'active',
            'Rajesh Sharma',
            'Father',
            '9876543210',
            'rajesh.sharma@example.com',
            'Flat 402, Lotus Greens, Central Ave',
            'Sunita Sharma',
            '9876543211',
            'Flat 402, Lotus Greens, Central Ave',
            'Metropolis',
            'Central',
            '100001',
            'Rajesh Sharma',
            '9876543210',
            '9876543212',
            'aarav.sharma@example.com',
            'Indian',
            'Blue House',
            'Software Engineer',
            'Mother',
            'sunita.sharma@example.com',
            'Doctor',
            'Yes',
            'Route 4 - Downtown',
            'No',
            'Mild pollen allergy',
            'Enrolled under regular admission cycle',
        ];

        $colIndex = 1;
        foreach ($exampleRow as $value) {
            $sheet->setCellValue([$colIndex++, 2], $value);
        }

        // Styling header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '14243A'],
            ],
        ];
        $lastCol = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray($headerStyle);

        for ($col = 1, $totalCols = count(self::HEADERS); $col <= $totalCols; $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'lumora_student_template_') . '.' . $format;
        $writer = strtolower($format) === 'csv' ? new Csv($spreadsheet) : new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Process ZIP file containing student photos safely.
     * Prevents path traversal and validates image extensions.
     */
    public static function extractPhotosZip(UploadedFile $zipFile, int $schoolId): array
    {
        $zip = new ZipArchive();
        $extractedPhotos = [];
        $maxFiles = 2000;
        $maxEntryBytes = 5 * 1024 * 1024;
        $maxTotalBytes = 100 * 1024 * 1024;
        $totalBytes = 0;

        if ($zip->open($zipFile->getRealPath()) === true) {
            $destinationDir = storage_path('app/public/schools/' . $schoolId . '/students/photos');
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0755, true);
            }

            $limit = min($zip->numFiles, $maxFiles);
            for ($i = 0; $i < $limit; $i++) {
                $filename = $zip->getNameIndex($i);

                if (str_ends_with($filename, '/') || str_contains($filename, '__MACOSX') || str_contains($filename, '..')) {
                    continue;
                }

                $stat = $zip->statIndex($i);
                $reportedSize = is_array($stat) ? (int) ($stat['size'] ?? 0) : 0;
                if ($reportedSize > $maxEntryBytes || ($totalBytes + $reportedSize) > $maxTotalBytes) {
                    continue;
                }

                $cleanBase = basename($filename);
                $ext = strtolower(pathinfo($cleanBase, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $stream = $zip->getStream($filename);
                if (!$stream) {
                    continue;
                }
                $contents = stream_get_contents($stream, $maxEntryBytes + 1);
                fclose($stream);
                if ($contents === false || strlen($contents) > $maxEntryBytes) {
                    continue;
                }
                $totalBytes += strlen($contents);
                if ($totalBytes > $maxTotalBytes) {
                    break;
                }

                $imgInfo = @getimagesizefromstring($contents);
                if (!$imgInfo || !in_array($imgInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    continue;
                }

                $targetPath = $destinationDir . '/' . $cleanBase;
                file_put_contents($targetPath, $contents);
                $extractedPhotos[$cleanBase] = asset('storage/schools/' . $schoolId . '/students/photos/' . $cleanBase);
            }
            $zip->close();
        }

        return $extractedPhotos;
    }

    /**
     * Parse spreadsheet rows from CSV or XLSX.
     */
    public static function parseRowsFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv' || $extension === 'txt') {
            $rows = [];
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                while (($data = fgetcsv($handle, 4096, ',')) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }
            return $rows;
        }

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        return $sheet->toArray(null, true, true, false);
    }

    /**
     * Validate and process rows.
     */
    public static function processImport(
        UploadedFile $spreadsheetFile,
        ?UploadedFile $photosZip = null,
        bool $commit = false
    ): array {
        $schoolId = TenantContext::getSchoolId() ?: Auth::user()->school_id;
        $school = School::find($schoolId);
        if (!$school) {
            return [
                'success' => false,
                'errors' => ['No active school tenant context available.'],
            ];
        }

        $availablePhotos = $photosZip ? self::extractPhotosZip($photosZip, $school->id) : [];

        $rawRows = self::parseRowsFromFile($spreadsheetFile);
        if (empty($rawRows) || count($rawRows) < 2) {
            return [
                'success' => false,
                'errors' => ['The uploaded spreadsheet is empty or missing data rows.'],
            ];
        }

        $headerMap = self::buildHeaderMap($rawRows[0]);
        [$previewRecords, $validationErrors] = self::validateImportRows(
            array_slice($rawRows, 1),
            $headerMap,
            $school,
            $availablePhotos
        );

        if ($commit && empty($validationErrors)) {
            if ($school->hasReachedStudentCapacity(count($previewRecords))) {
                $plan = strtolower($school->subscription_plan ?: 'starter');
                $capacity = $school->getStudentCapacity();
                $currentCount = $school->getActiveStudentCount();

                return [
                    'success' => false,
                    'errors' => ['SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the ' . ucfirst($plan) . " tier (maximum capacity: {$capacity} students). You currently have {$currentCount} active scholars. Importing " . count($previewRecords) . ' students would exceed your licensed capacity. Please upgrade your subscription package in the Owner portal.'],
                ];
            }

            self::commitImportRecords($previewRecords, $school);

            return [
                'success' => true,
                'imported_count' => count($previewRecords),
                'preview' => $previewRecords,
                'errors' => [],
            ];
        }

        return [
            'success' => empty($validationErrors),
            'total_rows' => count($previewRecords),
            'valid_count' => count(array_filter($previewRecords, fn ($r) => $r['is_valid'])),
            'error_count' => count($validationErrors),
            'preview' => $previewRecords,
            'errors' => $validationErrors,
        ];
    }

    private static function buildHeaderMap(array $rawHeaderRow): array
    {
        $headerRow = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeaderRow);
        $headerMap = [];
        foreach (self::HEADERS as $index => $expected) {
            $foundIndex = array_search($expected, $headerRow);
            if ($foundIndex === false && isset($headerRow[$index]) && str_contains($headerRow[$index], str_replace('_', ' ', $expected))) {
                $foundIndex = $index;
            }
            $headerMap[$expected] = $foundIndex !== false ? $foundIndex : $index;
        }

        return $headerMap;
    }

    private static function validateImportRows(array $dataRows, array $headerMap, School $school, array $availablePhotos): array
    {
        $schoolClasses = MyClass::where('school_id', $school->id)->get()->keyBy(fn ($c) => strtolower(trim($c->name)));
        $schoolSections = Section::where('school_id', $school->id)->get();

        $admIdx = $headerMap['admission_no'] ?? null;
        $candidateAdmNos = [];
        if ($admIdx !== null) {
            foreach ($dataRows as $row) {
                $val = isset($row[$admIdx]) ? trim((string) $row[$admIdx]) : '';
                if ($val !== '') {
                    $candidateAdmNos[] = $val;
                }
            }
        }
        $existingAdmNos = [];
        foreach (array_chunk(array_unique($candidateAdmNos), 500) as $chunk) {
            foreach (StudentRecord::where('school_id', $school->id)->whereIn('adm_no', $chunk)->pluck('adm_no') as $existingAdm) {
                $existingAdmNos[strtolower((string) $existingAdm)] = true;
            }
        }

        $previewRecords = [];
        $validationErrors = [];
        $duplicateCheck = [];
        $seenStudentEmails = [];
        $seenUsernames = [];

        foreach ($dataRows as $rowIdx => $row) {
            if (empty(array_filter($row))) {
                continue;
            }

            $rowNum = $rowIdx + 2;
            $getVal = fn (string $key): string => isset($row[$headerMap[$key] ?? -1]) ? trim((string) $row[$headerMap[$key]]) : '';

            $admNo = $getVal('admission_no');
            $firstName = $getVal('first_name');
            $middleName = $getVal('middle_name');
            $lastName = $getVal('last_name');
            $dobRaw = $getVal('date_of_birth');
            $gender = ucfirst(strtolower($getVal('gender')));
            $photoFile = $getVal('photo_filename');
            $className = $getVal('class_name');
            $sectionName = $getVal('section_name');
            $guardianName = $getVal('guardian1_name');
            $guardianPhone = $getVal('guardian1_phone');
            $guardianEmail = $getVal('guardian1_email');

            $rowErrors = [];
            if ($admNo === '') {
                $rowErrors[] = 'Admission number is required.';
            } elseif (in_array(strtolower($admNo), $duplicateCheck, true)) {
                $rowErrors[] = "Duplicate admission number '{$admNo}' found multiple times in this spreadsheet.";
            } else {
                $duplicateCheck[] = strtolower($admNo);
                if (isset($existingAdmNos[strtolower($admNo)])) {
                    $rowErrors[] = "Student with admission number '{$admNo}' already exists in this school.";
                }
            }

            if ($firstName === '') {
                $rowErrors[] = 'First name is required.';
            }

            $class = $schoolClasses->get(strtolower(trim($className)));
            if (!$class) {
                $rowErrors[] = "Class '{$className}' does not exist in {$school->name}. Please create this class first.";
                $section = null;
            } else {
                $section = $schoolSections->first(
                    fn ($s) => $s->my_class_id === $class->id && strtolower(trim($s->name)) === strtolower(trim($sectionName))
                );
                if (!$section) {
                    $rowErrors[] = "Section '{$sectionName}' does not exist for class '{$class->name}'.";
                }
            }

            $dobFormatted = null;
            if (!empty($dobRaw)) {
                try {
                    $normalizedDob = str_replace('/', '-', $dobRaw);
                    $dobFormatted = Carbon::parse($normalizedDob)->format('d/m/Y');
                } catch (Exception $e) {
                    $rowErrors[] = "Invalid Date of Birth '{$dobRaw}'. Expected format DD/MM/YYYY.";
                }
            }

            if ($guardianPhone === '' && $guardianEmail === '') {
                $rowErrors[] = 'At least a phone number or email is required for Guardian 1.';
            }

            $studentEmail = $getVal('student_email');
            if ($studentEmail !== '') {
                $emailKey = strtolower($studentEmail);
                if (isset($seenStudentEmails[$emailKey])) {
                    $rowErrors[] = "Duplicate student email '{$studentEmail}' within the uploaded file.";
                } elseif (User::withoutGlobalScopes()->where('email', $studentEmail)->exists()) {
                    $rowErrors[] = "Student email '{$studentEmail}' is already registered in the platform.";
                }
                $seenStudentEmails[$emailKey] = true;
            }
            if ($guardianEmail !== '' && User::withoutGlobalScopes()
                ->where('email', $guardianEmail)
                ->where(fn ($q) => $q->where('school_id', '!=', $school->id)->orWhere('user_type', '!=', 'parent'))
                ->exists()
            ) {
                $rowErrors[] = "Guardian email '{$guardianEmail}' is already registered to another user or campus.";
            }
            $candidateUsername = $studentEmail ?: $admNo;
            if ($candidateUsername !== '') {
                $userKey = strtolower($candidateUsername);
                if (isset($seenUsernames[$userKey])) {
                    $rowErrors[] = "Duplicate username '{$candidateUsername}' within the uploaded file.";
                } elseif (User::withoutGlobalScopes()->where('username', $candidateUsername)->exists()) {
                    $rowErrors[] = "Username '{$candidateUsername}' is already registered in the platform.";
                }
                $seenUsernames[$userKey] = true;
            }

            $photoUrl = ($photoFile !== '' && isset($availablePhotos[$photoFile])) ? $availablePhotos[$photoFile] : null;

            $recordData = [
                'row_number' => $rowNum,
                'admission_no' => $admNo,
                'full_name' => trim("{$firstName} {$middleName} {$lastName}"),
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'dob' => $dobFormatted ?: $dobRaw,
                'gender' => in_array($gender, ['Male', 'Female'], true) ? $gender : 'Other',
                'class_id' => $class?->id,
                'class_name' => $class?->name ?? $className,
                'section_id' => $section?->id,
                'section_name' => $section?->name ?? $sectionName,
                'session' => $getVal('academic_session') ?: $school->current_session,
                'roll_number' => $getVal('roll_number'),
                'admission_date' => $getVal('admission_date'),
                'student_status' => strtolower($getVal('student_status')) ?: 'active',
                'student_phone' => $getVal('student_phone'),
                'student_email' => $getVal('student_email'),
                'address' => $getVal('address_line1'),
                'city' => $getVal('city'),
                'state' => $getVal('state'),
                'postal_code' => $getVal('postal_code'),
                'emergency_name' => $getVal('emergency_contact_name'),
                'emergency_phone' => $getVal('emergency_contact_phone'),
                'guardian_name' => $guardianName,
                'guardian_phone' => $guardianPhone,
                'guardian_email' => $guardianEmail,
                'guardian_relation' => $getVal('guardian1_relation') ?: 'Guardian',
                'guardian_address' => $getVal('guardian1_address'),
                'guardian_occupation' => $getVal('guardian1_occupation'),
                'guardian2_name' => $getVal('guardian2_name'),
                'guardian2_phone' => $getVal('guardian2_phone'),
                'guardian2_relation' => $getVal('guardian2_relation'),
                'guardian2_email' => $getVal('guardian2_email'),
                'guardian2_occupation' => $getVal('guardian2_occupation'),
                'transport_required' => strtolower($getVal('transport_required')) === 'yes' ? 1 : 0,
                'transport_route' => $getVal('transport_route'),
                'hostel_required' => strtolower($getVal('hostel_required')) === 'yes' ? 1 : 0,
                'medical_alert' => $getVal('medical_alert'),
                'notes' => $getVal('notes'),
                'photo_url' => $photoUrl ?: Qs::getDefaultUserImage(),
                'errors' => $rowErrors,
                'is_valid' => empty($rowErrors),
            ];

            if (!empty($rowErrors)) {
                $validationErrors[$rowNum] = $rowErrors;
            }

            $previewRecords[] = $recordData;
        }

        return [$previewRecords, $validationErrors];
    }

    private static function commitImportRecords(array $previewRecords, School $school): void
    {
        DB::transaction(function () use ($previewRecords, $school) {
            $lockedSchool = School::lockForUpdate()->findOrFail($school->id);
            if ($lockedSchool->hasReachedStudentCapacity(count($previewRecords))) {
                throw new RuntimeException('Subscription student capacity would be exceeded by importing these records.');
            }

            foreach ($previewRecords as $rec) {
                $guardianUser = self::resolveOrCreateGuardian($rec, $lockedSchool);

                $initialPassword = !empty($rec['dob'])
                    ? (User::formatDobPassword($rec['dob']) ?: str_replace(['/', '-'], '', $rec['dob']))
                    : Str::random(12);

                $baseUsername = ($rec['student_email'] ?: $rec['admission_no']) ?: ('std_' . Str::random(6));
                $studentUsername = $baseUsername;
                $suffix = 1;
                while (User::withoutGlobalScopes()->where('username', $studentUsername)->exists()) {
                    $studentUsername = $baseUsername . '_' . $suffix++;
                }

                $studentUser = User::create([
                    'name' => $rec['full_name'],
                    'first_name' => $rec['first_name'],
                    'middle_name' => $rec['middle_name'],
                    'last_name' => $rec['last_name'],
                    'username' => $studentUsername,
                    'email' => $rec['student_email'] ?: null,
                    'phone' => $rec['student_phone'] ?: null,
                    'dob' => $rec['dob'],
                    'gender' => $rec['gender'],
                    'photo' => $rec['photo_url'],
                    'address' => $rec['address'],
                    'city' => $rec['city'],
                    'postal_code' => $rec['postal_code'],
                    'user_type' => 'student',
                    'password' => Hash::make($initialPassword),
                    'must_change_password' => true,
                    'school_id' => $lockedSchool->id,
                    'code' => strtoupper(Str::random(10)),
                ]);
                $studentUser->setInitialTempPassword($initialPassword);
                $studentUser->save();

                StudentRecord::create([
                    'user_id' => $studentUser->id,
                    'school_id' => $lockedSchool->id,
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

                self::syncInitialStudentFees($studentUser, $rec, $lockedSchool);
            }
        });
    }

    private static function resolveOrCreateGuardian(array $rec, School $school): User
    {
        $guardianUser = null;
        if (!empty($rec['guardian_phone']) || !empty($rec['guardian_email'])) {
            $guardianUser = User::where('school_id', $school->id)
                ->where('user_type', 'parent')
                ->where(function ($q) use ($rec) {
                    if (!empty($rec['guardian_phone'])) {
                        $q->where('phone', $rec['guardian_phone']);
                    }
                    if (!empty($rec['guardian_email'])) {
                        $q->orWhere('email', $rec['guardian_email']);
                    }
                })
                ->first();
        }

        if ($guardianUser) {
            return $guardianUser;
        }

        $baseUsername = preg_replace('/\D+/', '', (string) $rec['guardian_phone'])
            ?: (!empty($rec['guardian_email']) ? $rec['guardian_email'] : ('p_' . Str::slug($rec['guardian_name'] ?: 'parent') . '_' . Str::random(4)));
        $parentUsername = $baseUsername;
        $suffix = 1;
        while (User::withoutGlobalScopes()->where('username', $parentUsername)->exists()) {
            $parentUsername = $baseUsername . '_' . $suffix++;
        }
        $parentTempPassword = 'Par@' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $guardianUser = User::create([
            'name' => $rec['guardian_name'] ?: 'Parent of ' . $rec['full_name'],
            'username' => $parentUsername,
            'email' => $rec['guardian_email'] ?: null,
            'phone' => !empty($rec['guardian_phone']) ? $rec['guardian_phone'] : null,
            'address' => $rec['guardian_address'] ?: $rec['address'],
            'user_type' => 'parent',
            'password' => Hash::make($parentTempPassword),
            'must_change_password' => true,
            'school_id' => $school->id,
            'code' => strtoupper(Str::random(10)),
        ]);
        $guardianUser->setInitialTempPassword($parentTempPassword);
        $guardianUser->save();

        return $guardianUser;
    }

    public static function syncInitialStudentFees(User $studentUser, array $rec, School $school): void
    {
        try {
            $currentSession = $rec['session'] ?: Qs::getSetting('current_session');
            $payments = Payment::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('year', $currentSession)
                ->whereNull('source_type')
                ->where(fn ($q) => $q->where('my_class_id', $rec['class_id'])->orWhereNull('my_class_id'))
                ->get();

            foreach ($payments as $p) {
                PaymentRecord::firstOrCreate(
                    [
                        'student_id' => $studentUser->id,
                        'payment_id' => $p->id,
                        'year' => $currentSession,
                    ],
                    [
                        'school_id' => $school->id,
                        'amt_paid' => 0,
                        'balance' => $p->amount,
                        'paid' => 0,
                        'concession_amount' => 0,
                        'status' => 'pending',
                        'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
                    ]
                );
            }
        } catch (Throwable $e) {
            Log::warning('StudentOnboardingService initial fee sync failed: ' . $e->getMessage());
        }
    }
}
