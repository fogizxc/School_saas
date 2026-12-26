<?php

namespace Tests\Feature;

use App\Mail\SchoolPasswordResetMail;
use App\Models\ApiDeviceToken;
use App\Models\ClassType;
use App\Models\Dorm;
use App\Models\MyClass;
use App\Models\ParentTeacherMessage;
use App\Models\PasswordOtpToken;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PtmSlot;
use App\Models\PushSubscription;
use App\Models\Receipt;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\SchoolTrialRequest;
use App\Models\Section;
use App\Models\StaffPayslip;
use App\Models\StudentRecord;
use App\Models\TransportRoute;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class CommercialSchoolReadinessUpgradesTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected School $otherSchool;
    protected MyClass $classA;
    protected Section $sectionA;
    protected User $owner;
    protected User $accountManager;
    protected User $accountant;
    protected User $teacher;
    protected User $otherTeacher;
    protected User $parent;
    protected User $studentUser;
    protected StudentRecord $studentRecord;
    protected User $softwareOwner;

    protected function setUp(): void
    {
        parent::setUp();

        $uid = uniqid('cr_');

        $this->school = School::create([
            'name' => 'Apex Public School ' . $uid,
            'code' => strtoupper(substr($uid, 0, 8)),
            'email' => "admin_{$uid}@apex.test",
            'phone' => '9876500001',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'current_session' => '2026-2027',
            'email_enabled' => true,
            'smtp_provider' => 'gmail',
            'smtp_email' => "noreply_{$uid}@apex.test",
            'smtp_app_password' => 'app-pass-secret-1234',
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => '10099887766',
            'whatsapp_access_token' => 'EAAB_MOCK_TOKEN_SECRET',
        ]);

        $this->otherSchool = School::create([
            'name' => 'Horizon Academy ' . $uid,
            'code' => 'HZN' . substr($uid, -4),
            'email' => "admin_{$uid}@horizon.test",
            'phone' => '9876500099',
            'status' => 'active',
            'subscription_plan' => 'starter',
            'subscription_status' => 'active',
            'current_session' => '2026-2027',
        ]);

        $classType = ClassType::firstOrCreate(['name' => 'Primary', 'code' => 'PRI']);

        $this->classA = MyClass::withoutGlobalScopes()->create([
            'name' => 'Class 6 ' . $uid,
            'class_type_id' => $classType->id,
            'school_id' => $this->school->id,
        ]);

        $this->teacher = User::create([
            'name' => 'Anita Sharma',
            'email' => "teacher_{$uid}@apex.test",
            'username' => "tch_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'teacher',
            'code' => 'TCH' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->otherTeacher = User::create([
            'name' => 'Other School Teacher',
            'email' => "other_tch_{$uid}@horizon.test",
            'username' => "otch_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'teacher',
            'code' => 'OTC' . strtoupper(substr($uid, -5)),
            'school_id' => $this->otherSchool->id,
            'status' => 'active',
        ]);

        $this->sectionA = Section::withoutGlobalScopes()->create([
            'name' => 'A',
            'my_class_id' => $this->classA->id,
            'teacher_id' => $this->teacher->id,
            'active' => 1,
            'school_id' => $this->school->id,
        ]);

        $this->owner = User::create([
            'name' => 'School Owner',
            'email' => "owner_{$uid}@apex.test",
            'username' => "own_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'school_owner',
            'code' => 'OWN' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->accountManager = User::create([
            'name' => 'Account Manager',
            'email' => "am_{$uid}@apex.test",
            'username' => "am_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'account_manager',
            'code' => 'ACM' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->accountant = User::create([
            'name' => 'Accountant User',
            'email' => "acc_{$uid}@apex.test",
            'username' => "acc_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'accountant',
            'code' => 'ACC' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->parent = User::create([
            'name' => 'Rajesh Verma',
            'email' => "parent_{$uid}@apex.test",
            'username' => "par_{$uid}",
            'phone' => '9811122233',
            'password' => Hash::make('Password@123!'),
            'user_type' => 'parent',
            'code' => 'PAR' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->studentUser = User::create([
            'name' => 'Kabir Verma',
            'email' => "student_{$uid}@apex.test",
            'username' => "stu_{$uid}",
            'password' => Hash::make('15052014'),
            'user_type' => 'student',
            'code' => 'STU' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->studentRecord = StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentUser->id,
            'my_parent_id' => $this->parent->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'ADM-' . strtoupper($uid),
            'session' => '2026-2027',
            'school_id' => $this->school->id,
            'father_name' => 'Rajesh Verma',
            'father_phone' => '9811122233',
            'student_status' => 'active',
            'grad' => false,
        ]);

        $this->softwareOwner = User::where('user_type', 'software_owner')->first() ?: User::create([
            'name' => 'Platform Owner',
            'email' => "so_{$uid}@platform.test",
            'username' => "so_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'software_owner',
            'code' => 'SOW' . strtoupper(substr($uid, -5)),
            'status' => 'active',
        ]);
    }

    public function test_byok_school_smtp_dispatches_school_password_reset_mail()
    {
        Mail::fake();

        $res = $this->post(route('password.email'), [
            'channel' => 'email',
            'email' => $this->parent->email,
        ]);

        $res->assertSessionHas('status');
        Mail::assertSent(SchoolPasswordResetMail::class, function ($mail) {
            return $mail->hasTo($this->parent->email) && $mail->school->id === $this->school->id;
        });
    }

    public function test_whatsapp_otp_password_reset_verifies_attempt_limits_and_resets_tokens()
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.OTP_SENT_1']],
            ], 200),
        ]);

        ApiDeviceToken::create([
            'user_id' => $this->parent->id,
            'token_hash' => hash('sha256', 'old-device-token'),
            'device_name' => 'Test Phone',
        ]);

        // Request OTP using parent's phone number instead of email
        $reqRes = $this->post(route('password.otp.send'), [
            'identifier' => $this->parent->phone,
        ]);

        $reqRes->assertRedirect(route('password.otp.form'));
        $tokenRow = PasswordOtpToken::where('user_id', $this->parent->id)->latest('id')->first();
        $this->assertNotNull($tokenRow);
        $this->assertNull($tokenRow->used_at);

        // Overwrite with known OTP hash for controlled brute-force + success verification
        $tokenRow->update(['otp_hash' => Hash::make('654321'), 'attempts' => 0]);

        // Wrong OTP increments attempts
        $badRes = $this->post(route('password.otp.verify'), [
            'otp' => '000000',
            'password' => 'NewStr0ng!Pass#92',
            'password_confirmation' => 'NewStr0ng!Pass#92',
        ]);
        $badRes->assertSessionHasErrors('otp');
        $this->assertEquals(1, $tokenRow->fresh()->attempts);

        // Valid OTP resets password & clears old device tokens
        $okRes = $this->post(route('password.otp.verify'), [
            'otp' => '654321',
            'password' => 'NewStr0ng!Pass#92',
            'password_confirmation' => 'NewStr0ng!Pass#92',
        ]);

        $okRes->assertRedirect(route('login'));
        $this->assertNotNull($tokenRow->fresh()->used_at);
        $this->assertTrue(Hash::check('NewStr0ng!Pass#92', $this->parent->fresh()->password));
        $this->assertSame(0, ApiDeviceToken::where('user_id', $this->parent->id)->count());
    }

    public function test_transport_and_hostel_assignments_auto_sync_fees_without_leaking_to_other_students()
    {
        $route = TransportRoute::withoutGlobalScopes()->create([
            'school_id' => $this->school->id,
            'route_name' => 'Route Sector 22',
            'vehicle_no' => 'DL1PC9988',
            'driver_name' => 'Ramesh Kumar',
            'driver_phone' => '9810011223',
            'monthly_fee' => 1500.00,
            'capacity' => 30,
            'is_active' => true,
        ]);

        $res = $this->actingAs($this->accountant)->post(route('erp.transport.assign'), [
            'student_record_id' => $this->studentRecord->id,
            'transport_route_id' => $route->id,
            'pickup_stop' => 'Gate 2',
        ]);
        $res->assertSessionHas('flash_success');

        $transportPayment = Payment::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('source_type', 'transport')
            ->where('source_id', $route->id)
            ->first();
        $this->assertNotNull($transportPayment);

        $this->assertDatabaseHas('payment_records', [
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $transportPayment->id,
            'balance' => 1500.00,
            'source_type' => 'transport',
            'source_id' => $route->id,
        ]);

        // Admitting another student into same class must NOT assign transport fee automatically
        $newStudentRes = $this->actingAs($this->accountManager)->post(route('account_manager.student_management.store'), [
            'first_name' => 'NonBus',
            'last_name' => 'Scholar',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'father_name' => 'Mohan Singh',
            'father_phone' => '9899988877',
        ]);
        $newStudentRes->assertSessionDoesntHaveErrors();
        $newSr = StudentRecord::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('father_phone', '9899988877')
            ->firstOrFail();

        $this->assertSame(0, PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('student_id', $newSr->user_id)
            ->where('source_type', 'transport')
            ->count());

        // Assign Dorm & auto-sync Hostel fee
        $dorm = Dorm::withoutGlobalScopes()->create([
            'school_id' => $this->school->id,
            'name' => 'Boys Hostel Block A',
            'capacity' => 50,
            'warden_name' => 'Suresh Warden',
            'monthly_fee' => 4500.00,
        ]);

        $dormRes = $this->actingAs($this->owner)->post(route('dorms.assign_student'), [
            'student_record_id' => $this->studentRecord->id,
            'dorm_id' => $dorm->id,
            'dorm_room_no' => 'B-104',
        ]);
        $dormRes->assertSessionHas('flash_success');

        $this->assertDatabaseHas('payment_records', [
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'balance' => 4500.00,
            'source_type' => 'hostel',
            'source_id' => $dorm->id,
        ]);

        // Unassigning clears unpaid transport & hostel fees safely (cancelled with zero balance)
        $allocId = DB::table('transport_allocations')
            ->where('school_id', $this->school->id)
            ->where('student_record_id', $this->studentRecord->id)
            ->value('id');
        $this->actingAs($this->accountant)->delete(route('erp.transport.unassign', $allocId));
        $this->actingAs($this->owner)->post(route('dorms.unassign_student', $this->studentRecord->id));

        $this->assertSame(0, PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('student_id', $this->studentUser->id)
            ->whereIn('source_type', ['transport', 'hostel'])
            ->where('balance', '>', 0)
            ->count());
        $this->assertSame(2, PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('student_id', $this->studentUser->id)
            ->whereIn('source_type', ['transport', 'hostel'])
            ->where('status', 'cancelled')
            ->count());
    }

    public function test_accountant_exports_tally_xml_and_batch_demand_notices_pdf()
    {
        $payment = Payment::withoutGlobalScopes()->create([
            'title' => 'Term 1 Tuition',
            'amount' => 3000.00,
            'my_class_id' => $this->classA->id,
            'year' => '2026-2027',
            'school_id' => $this->school->id,
            'ref_no' => 'PAY-EXP-' . uniqid(),
        ]);

        $pr = PaymentRecord::withoutGlobalScopes()->create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $payment->id,
            'amt_paid' => 1000.00,
            'balance' => 2000.00,
            'paid' => false,
            'year' => '2026-2027',
            'status' => 'partial',
            'ref_no' => 'PR-EXP-' . uniqid(),
        ]);

        Receipt::withoutGlobalScopes()->create([
            'pr_id' => $pr->id,
            'school_id' => $this->school->id,
            'receipt_no' => 'REC-EXP-101',
            'amt_paid' => 1000.00,
            'year' => '2026-2027',
            'balance' => 2000.00,
            'payment_method' => 'cash',
            'status' => 'issued',
            'verified_by' => $this->accountant->id,
            'verified_at' => now(),
        ]);

        SchoolExpense::withoutGlobalScopes()->create([
            'school_id' => $this->school->id,
            'category' => 'Utilities',
            'title' => 'Electricity Bill',
            'amount' => 1200.00,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'recorded_by' => $this->accountant->id,
        ]);

        $this->actingAs($this->accountant)
            ->get(route('accountant.daily_report.export', ['date' => now()->toDateString(), 'format' => 'xlsx']))
            ->assertStatus(200);

        $tally = $this->actingAs($this->accountant)
            ->get(route('accountant.daily_report.export', ['date' => now()->toDateString(), 'format' => 'tally_xml']));
        $tally->assertStatus(200);
        $this->assertStringContainsString('<VOUCHER VCHTYPE="Receipt"', $tally->getContent());
        $this->assertStringContainsString('REC-EXP-101', $tally->getContent());

        $this->actingAs($this->accountant)
            ->get(route('accountant.defaulters.export', ['format' => 'xlsx']))
            ->assertStatus(200);

        $pdf = $this->actingAs($this->accountant)
            ->get(route('accountant.defaulters.demand_notices_pdf'));
        $pdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->actingAs($this->accountant)
            ->get(route('accountant.expenses.export', ['format' => 'csv']))
            ->assertStatus(200);
    }

    public function test_payroll_applies_paid_leave_quota_and_tracks_non_teacher_attendance()
    {
        $monthYear = now()->format('Y-m');

        // Configure Accountant salary: gross = 26,000, quota = 2 paid leaves, PF=500, ESI=100
        $this->actingAs($this->accountant)->post(route('erp.payroll.structure.save'), [
            'user_id' => $this->accountant->id,
            'basic_salary' => 26000,
            'hra' => 0,
            'da' => 0,
            'ta' => 0,
            'pf_deduction' => 500,
            'tds_deduction' => 0,
            'esi_deduction' => 100,
            'annual_paid_leave_quota' => 2,
        ])->assertSessionHas('flash_success');

        // Mark 3 on_leave days for Accountant in this month (quota=2 covered, 1 excess unpaid)
        for ($d = 1; $d <= 3; $d++) {
            $date = \Carbon\Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth()->addDays($d - 1)->toDateString();
            $this->actingAs($this->accountant)->post(route('erp.payroll.attendance.mark'), [
                'user_id' => $this->accountant->id,
                'attendance_date' => $date,
                'status' => 'on_leave',
            ])->assertSessionHas('flash_success');
        }

        $this->actingAs($this->accountant)->post(route('erp.payroll.generate'), [
            'month_year' => $monthYear,
            'working_days' => 26,
        ])->assertSessionHas('flash_success');

        $slip = StaffPayslip::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('user_id', $this->accountant->id)
            ->where('month_year', $monthYear)
            ->firstOrFail();

        // 3 absences, 2 covered by annual paid leave quota => 1 unpaid absent day (1,000/day)
        $this->assertSame(3, $slip->absent_days);
        $this->assertSame(2, $slip->paid_leave_days_used);
        $this->assertSame(1, $slip->unpaid_absent_days);
        // Deductions = 500 (PF) + 100 (ESI) + 1000 (1 unpaid day) = 1600 -> Net = 24400
        $this->assertEquals(1600.00, (float) $slip->deductions);
        $this->assertEquals(24400.00, (float) $slip->net_salary);

        $this->actingAs($this->accountant)
            ->get(route('erp.payroll.export', ['month_year' => $monthYear, 'format' => 'xlsx']))
            ->assertStatus(200);
    }

    public function test_account_manager_xlsx_with_photos_zip_import_and_udise_compliance_export()
    {
        // Build genuine .xlsx import file in temp
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = \App\Services\CentralizedStudentManagementService::CSV_HEADERS;
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue([$idx + 1, 1], $h);
        }

        $row = array_fill(0, count($headers), '');
        $row[0] = 'Meera';       // first_name
        $row[2] = 'Nair';        // last_name
        $row[3] = '14/06/2014';  // date_of_birth
        $row[4] = 'Female';      // gender
        $row[6] = 'meera.png';   // photo_url matched inside photos_zip
        $row[14] = 'Suresh Nair';
        $row[15] = '9822233344';
        $row[29] = $this->classA->name;
        $row[30] = $this->sectionA->name;
        $row[31] = '12';
        $row[40] = '123456789012'; // apaar_id
        $row[41] = 'PEN99887766';  // pen_number
        $row[42] = 'OBC';          // social_category
        foreach ($row as $idx => $val) {
            $sheet->setCellValue([$idx + 1, 2], $val);
        }

        $xlsxPath = tempnam(sys_get_temp_dir(), 'import_test_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($xlsxPath);

        // Build genuine ZIP with 1x1 PNG image named meera.png
        $zipPath = tempnam(sys_get_temp_dir(), 'photos_test_') . '.zip';
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('meera.png', $pngBinary);
        $zip->close();

        $previewRes = $this->actingAs($this->accountManager)->post(route('account_manager.student_management.preview_csv'), [
            'csv_file' => new UploadedFile($xlsxPath, 'scholars.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'photos_zip' => new UploadedFile($zipPath, 'photos.zip', 'application/zip', null, true),
            'class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ]);
        @unlink($xlsxPath);
        @unlink($zipPath);

        $previewRes->assertStatus(200)->assertJson(['ok' => true]);
        $validRows = $previewRes->json('data.valid_records');
        $this->assertCount(1, $validRows);
        $this->assertStringContainsString('meera.png', (string) $validRows[0]['photo_url']);
        $this->assertSame('123456789012', $validRows[0]['apaar_id']);

        $commitRes = $this->actingAs($this->accountManager)->postJson(route('account_manager.student_management.commit_csv'), [
            'records' => $validRows,
            'class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ]);
        $commitRes->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('student_records', [
            'school_id' => $this->school->id,
            'apaar_id' => '123456789012',
            'pen_number' => 'PEN99887766',
            'social_category' => 'OBC',
        ]);

        $this->actingAs($this->accountManager)
            ->get(route('account_manager.student_management.export_udise', ['class_id' => $this->classA->id]))
            ->assertStatus(200);
    }

    public function test_ptm_booking_parent_teacher_messaging_push_subscribe_and_public_trial_workflow()
    {
        // 1. Teacher creates PTM slot
        $this->actingAs($this->teacher)->post(route('teacher.ptm.slots.store'), [
            'meeting_date' => now()->addDays(3)->toDateString(),
            'start_time' => '11:00 AM',
            'end_time' => '11:20 AM',
            'mode' => 'in_person',
        ])->assertSessionHas('flash_success');

        $slot = PtmSlot::withoutGlobalScopes()->where('school_id', $this->school->id)->latest('id')->firstOrFail();

        // 2. Parent books slot cleanly & second booking fails safely
        $this->actingAs($this->parent)->post(route('parent.ptm.book', $slot->id), [
            'child_id' => $this->studentRecord->id,
        ])->assertSessionHas('flash_success');
        $this->assertSame('booked', $slot->fresh()->status);

        $this->actingAs($this->parent)->post(route('parent.ptm.book', $slot->id), [
            'child_id' => $this->studentRecord->id,
        ])->assertSessionHas('flash_danger');

        // 3. Parent messages assigned class teacher & teacher replies; cross-tenant teacher blocked with 403
        $this->actingAs($this->parent)->post(route('parent.ptm.message'), [
            'child_id' => $this->studentRecord->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Science Project Query',
            'message' => 'Could you share the Science fair submission rubric?',
        ])->assertSessionHas('flash_success');

        $this->actingAs($this->parent)->post(route('parent.ptm.message'), [
            'child_id' => $this->studentRecord->id,
            'teacher_id' => $this->otherTeacher->id,
            'subject' => 'Unauthorized',
            'message' => 'Cross tenant check',
        ])->assertStatus(403);

        $msg = ParentTeacherMessage::withoutGlobalScopes()->where('school_id', $this->school->id)->latest('id')->firstOrFail();
        $this->actingAs($this->teacher)->post(route('teacher.ptm.reply', $msg->id), [
            'reply' => 'Yes, uploaded to Class 6 portal.',
        ])->assertSessionHas('flash_success');
        $this->assertSame('replied', $msg->fresh()->status);

        // 4. Web Push Subscription endpoint stores user subscription
        $this->actingAs($this->parent)->postJson(route('push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample-endpoint-token',
            'keys' => ['p256dh' => 'test-p256dh', 'auth' => 'test-auth'],
        ])->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertSame(1, PushSubscription::where('user_id', $this->parent->id)->count());

        // 5. School Owner setup stepper displays Bank & Razorpay Settlement card
        $this->actingAs($this->owner)
            ->get(route('owner.dashboard'))
            ->assertStatus(200)
            ->assertSee('School Bank &amp; Razorpay Route Settlement', false);

        // 6. Public Trial signup & Software Owner dashboard pipeline visibility
        $this->get(route('public.trial.show'))->assertStatus(200);
        $this->post(route('public.trial.store'), [
            'school_name' => 'Lotus International Academy',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'contact_name' => 'Dr. Vivek Joshi',
            'email' => 'vivek@lotusacademy.test',
            'phone' => '9820012345',
            'student_strength' => 850,
            'board' => 'CBSE',
        ])->assertRedirect(route('public.trial.show'));

        $this->assertDatabaseHas('school_trial_requests', [
            'school_name' => 'Lotus International Academy',
            'status' => 'pending',
        ]);

        $trial = SchoolTrialRequest::where('school_name', 'Lotus International Academy')->firstOrFail();
        $this->actingAs($this->softwareOwner)
            ->get(route('software_owner.dashboard'))
            ->assertStatus(200)
            ->assertSee('Lotus International Academy');

        $this->actingAs($this->softwareOwner)
            ->post(route('software_owner.trial_requests.status', $trial->id), ['status' => 'contacted'])
            ->assertSessionHas('flash_success');
        $this->assertSame('contacted', $trial->fresh()->status);
    }
}
