<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '14243A'], // Lumora Navy
            ],
        ];
        $sheet->getStyle('A1:AM1')->applyFromArray($headerStyle);

        // Auto-size columns
        foreach (range('A', 'Z') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        foreach (['AA', 'AB', 'AC', 'AD', 'AE', 'AF', 'AG', 'AH', 'AI', 'AJ', 'AK', 'AL', 'AM'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'lumora_student_template_') . '.' . $format;
        $writer = new Xlsx($spreadsheet);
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

        if ($zip->open($zipFile->getRealPath()) === true) {
            $destinationDir = storage_path('app/public/schools/' . $schoolId . '/students/photos');
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0755, true);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);

                // Ignore directories and macOS artifacts
                if (str_ends_with($filename, '/') || str_contains($filename, '__MACOSX')) {
                    continue;
                }

                $cleanBase = basename($filename);
                $ext = strtolower(pathinfo($cleanBase, PATHINFO_EXTENSION));

                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    // Safe target path
                    $targetPath = $destinationDir . '/' . $cleanBase;
                    copy("zip://" . $zipFile->getRealPath() . "#" . $filename, $targetPath);
                    $extractedPhotos[$cleanBase] = asset('storage/schools/' . $schoolId . '/students/photos/' . $cleanBase);
                }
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
        $schoolId = TenantContext::getSchoolId();
        if (!$schoolId) {
            $schoolId = Auth::user()->school_id;
        }

        $school = School::find($schoolId);
        if (!$school) {
            return [
                'success' => false,
                'errors' => ['No active school tenant context available.'],
            ];
        }

        // Extract photos if ZIP provided
        $availablePhotos = [];
        if ($photosZip) {
            $availablePhotos = self::extractPhotosZip($photosZip, $school->id);
        }

        $rawRows = self::parseRowsFromFile($spreadsheetFile);
        if (empty($rawRows) || count($rawRows) < 2) {
            return [
                'success' => false,
                'errors' => ['The uploaded spreadsheet is empty or missing data rows.'],
            ];
        }

        // Validate Header row
        $headerRow = array_map(fn($h) => strtolower(trim((string)$h)), $rawRows[0]);
        $headerMap = [];
        foreach (self::HEADERS as $index => $expected) {
            $foundIndex = array_search($expected, $headerRow);
            if ($foundIndex === false) {
                // If positional matches
                if (isset($headerRow[$index]) && str_contains($headerRow[$index], str_replace('_', ' ', $expected))) {
                    $foundIndex = $index;
                }
            }
            $headerMap[$expected] = ($foundIndex !== false) ? $foundIndex : $index;
        }

        // Preload school classes & sections
        $schoolClasses = MyClass::where('school_id', $school->id)->get()->keyBy(fn($c) => strtolower(trim($c->name)));
        $schoolSections = Section::where('school_id', $school->id)->get();

        $previewRecords = [];
        $validationErrors = [];
        $duplicateCheck = [];

        $dataRows = array_slice($rawRows, 1);

        foreach ($dataRows as $rowIdx => $row) {
            $rowNum = $rowIdx + 2; // 1-indexed Excel row

            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            $getVal = function ($key) use ($row, $headerMap) {
                $idx = $headerMap[$key] ?? null;
                return isset($row[$idx]) ? trim((string)$row[$idx]) : '';
            };

            $admNo = $getVal('admission_no');
            $firstName = $getVal('first_name');
            $middleName = $getVal('middle_name');
            $lastName = $getVal('last_name');
            $dobRaw = $getVal('date_of_birth');
            $gender = ucfirst(strtolower($getVal('gender')));
            $photoFile = $getVal('photo_filename');
            $session = $getVal('academic_session') ?: $school->current_session;
            $className = $getVal('class_name');
            $sectionName = $getVal('section_name');
            $guardianName = $getVal('guardian1_name');
            $guardianPhone = $getVal('guardian1_phone');
            $guardianEmail = $getVal('guardian1_email');
            $guardianRelation = $getVal('guardian1_relation') ?: 'Guardian';

            $rowErrors = [];

            // 1. Admission Number check
            if (empty($admNo)) {
                $rowErrors[] = "Admission number is required.";
            } elseif (in_array(strtolower($admNo), $duplicateCheck)) {
                $rowErrors[] = "Duplicate admission number '{$admNo}' found multiple times in this spreadsheet.";
            } else {
                $duplicateCheck[] = strtolower($admNo);
                // Check if already in database for this school
                $existingStudent = StudentRecord::where('school_id', $school->id)->where('adm_no', $admNo)->exists();
                if ($existingStudent) {
                    $rowErrors[] = "Student with admission number '{$admNo}' already exists in this school.";
                }
            }

            // 2. Name check
            if (empty($firstName)) {
                $rowErrors[] = "First name is required.";
            }

            // 3. Class & Section check
            $class = $schoolClasses->get(strtolower(trim($className)));
            if (!$class) {
                $rowErrors[] = "Class '{$className}' does not exist in {$school->name}. Please create this class first.";
                $section = null;
            } else {
                $section = $schoolSections->first(function ($s) use ($class, $sectionName) {
                    return $s->my_class_id === $class->id && strtolower(trim($s->name)) === strtolower(trim($sectionName));
                });
                if (!$section) {
                    $rowErrors[] = "Section '{$sectionName}' does not exist for class '{$class->name}'.";
                }
            }

            // 4. DOB check
            $dobFormatted = null;
            if (!empty($dobRaw)) {
                try {
                    $dobFormatted = Carbon::parse($dobRaw)->format('d/m/Y');
                } catch (\Exception $e) {
                    $rowErrors[] = "Invalid Date of Birth '{$dobRaw}'. Expected format DD/MM/YYYY.";
                }
            }

            // 5. Guardian check
            if (empty($guardianPhone) && empty($guardianEmail)) {
                $rowErrors[] = "At least a phone number or email is required for Guardian 1.";
            }

            // Photo matching
            $photoUrl = null;
            if (!empty($photoFile)) {
                if (isset($availablePhotos[$photoFile])) {
                    $photoUrl = $availablePhotos[$photoFile];
                }
            }

            $fullName = trim("{$firstName} {$middleName} {$lastName}");

            $recordData = [
                'row_number' => $rowNum,
                'admission_no' => $admNo,
                'full_name' => $fullName,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'dob' => $dobFormatted ?: $dobRaw,
                'gender' => in_array($gender, ['Male', 'Female']) ? $gender : 'Other',
                'class_id' => $class?->id,
                'class_name' => $class?->name ?? $className,
                'section_id' => $section?->id,
                'section_name' => $section?->name ?? $sectionName,
                'session' => $session,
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
                'guardian_relation' => $guardianRelation,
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

        // If commit requested and no critical blockers
        if ($commit && empty($validationErrors)) {
            // Anti-Fraud License Sentinel: Enforce subscription plan capacity limits from SUBS.TXT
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

            if ($currentCount + count($previewRecords) > $capacity) {
                return [
                    'success' => false,
                    'errors' => ["SUBSCRIPTION CAPACITY EXCEEDED: Your school is on the " . ucfirst($plan) . " tier (maximum capacity: {$capacity} students). You currently have {$currentCount} active scholars. Importing " . count($previewRecords) . " students would exceed your licensed capacity. Please upgrade your subscription package in the Owner portal."],
                ];
            }

            DB::transaction(function () use ($previewRecords, $school) {
                foreach ($previewRecords as $rec) {
                    // 1. Resolve or Create Guardian User
                    $guardianUser = null;
                    if (!empty($rec['guardian_phone'])) {
                        $guardianUser = User::where('school_id', $school->id)
                            ->where('user_type', 'parent')
                            ->where(function ($q) use ($rec) {
                                $q->where('phone', $rec['guardian_phone']);
                                if (!empty($rec['guardian_email'])) {
                                    $q->orWhere('email', $rec['guardian_email']);
                                }
                            })->first();
                    }

                    if (!$guardianUser) {
                        $parentUsername = 'p_' . Str::slug($rec['guardian_name'] ?: 'parent') . '_' . Str::random(4);
                        $guardianUser = User::create([
                            'name' => $rec['guardian_name'] ?: 'Parent of ' . $rec['full_name'],
                            'username' => $parentUsername,
                            'email' => $rec['guardian_email'] ?: null,
                            'phone' => $rec['guardian_phone'],
                            'address' => $rec['guardian_address'] ?: $rec['address'],
                            'user_type' => 'parent',
                            'password' => Hash::make($rec['guardian_phone'] ?: 'secret123'),
                            'school_id' => $school->id,
                            'code' => strtoupper(Str::random(10)),
                        ]);
                    }

                    // 2. Create Student User account
                    $initialPassword = !empty($rec['dob']) ? str_replace(['/', '-'], '', $rec['dob']) : '12345678';

                    $studentUser = User::create([
                        'name' => $rec['full_name'],
                        'first_name' => $rec['first_name'],
                        'middle_name' => $rec['middle_name'],
                        'last_name' => $rec['last_name'],
                        'username' => $rec['admission_no'],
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
                        'school_id' => $school->id,
                        'code' => strtoupper(Str::random(10)),
                    ]);

                    // 3. Create Student Record
                    StudentRecord::create([
                        'user_id' => $studentUser->id,
                        'school_id' => $school->id,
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

                    // Anti-Fraud Bursary Guard: Automatically generate initial tuition & mandatory fee invoices
                    try {
                        $currentSession = $rec['session'] ?: \App\Helpers\Qs::getSetting('current_session');
                        $payments = \App\Models\Payment::where('year', $currentSession)
                            ->where(function ($q) use ($rec) {
                                $q->where('my_class_id', $rec['class_id'])
                                  ->orWhereNull('my_class_id');
                            })->get();

                        foreach ($payments as $p) {
                            \App\Models\PaymentRecord::firstOrCreate(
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
                    } catch (\Exception $e) {}
                }
            });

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
            'valid_count' => count(array_filter($previewRecords, fn($r) => $r['is_valid'])),
            'error_count' => count($validationErrors),
            'preview' => $previewRecords,
            'errors' => $validationErrors,
        ];
    }
}
