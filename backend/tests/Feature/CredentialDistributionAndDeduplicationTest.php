<?php

namespace Tests\Feature;

use App\Mail\StudentParentCredentialsMail;
use App\Models\CredentialDispatch;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\Services\CentralizedStudentManagementService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use ZipArchive;

class CredentialDistributionAndDeduplicationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $accountManager;
    protected MyClass $classA;
    protected Section $sectionA;
    protected CentralizedStudentManagementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::find(1);
        if (!$this->school) {
            $this->school = School::first() ?: School::create([
                'name' => 'Lumora Heritage Academy',
                'slug' => 'lumora-heritage-academy',
                'code' => 'LHA',
                'email' => 'accounts@lumoraheritage.edu',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addDays(90),
            ]);
        }

        $this->classA = MyClass::create([
            'name' => 'Standard Cadre ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);

        $this->sectionA = Section::create([
            'name' => 'A',
            'my_class_id' => $this->classA->id,
            'school_id' => $this->school->id,
        ]);

        $this->accountManager = User::where('user_type', 'account_manager')->first();
        if (!$this->accountManager) {
            $this->accountManager = User::create([
                'name' => 'Admissions Account Manager',
                'username' => 'acm_dist_tester',
                'email' => 'acm_dist_tester@lumora.edu',
                'user_type' => 'account_manager',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'ACM-DIST-1',
            ]);
        }
        $this->accountManager->school_id = $this->school->id;
        $this->accountManager->save();

        TenantContext::setSchool($this->school);
        $this->service = app(CentralizedStudentManagementService::class);
    }

    /**
     * Helper to create active students in a specific class for testing.
     */
    protected function createTestStudent(string $name, string $fatherPhone, ?string $fatherEmail = null, ?MyClass $class = null, ?Section $section = null): StudentRecord
    {
        $targetClass = $class ?: $this->classA;
        $targetSection = $section ?: $this->sectionA;

        $res = CentralizedStudentManagementService::createStudent([
            'school_id'    => $this->school->id,
            'name'         => $name,
            'my_class_id'  => $targetClass->id,
            'section_id'   => $targetSection->id,
            'gender'       => 'Male',
            'father_name'  => 'Mr. Father of ' . $name,
            'father_phone' => $fatherPhone,
            'father_email' => $fatherEmail ?: ('parent_' . rand(10000, 99999) . '@lumoratest.com'),
            'session'      => '2026-2027',
        ], $this->accountManager);

        return $res['student_record'];
    }

    /**
     * 1. Test WhatsApp automation dispatches credentials to father's mobile number via BYOK.
     */
    public function test_whatsapp_automation_dispatches_credentials_to_fathers_mobile_number(): void
    {
        $phone1 = '98' . rand(10000000, 99999999);
        $phone2 = '98' . rand(10000000, 99999999);

        $s1 = $this->createTestStudent('Aarav Sharma', $phone1);
        $s2 = $this->createTestStudent('Vihaan Verma', $phone2);

        $response = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id' => $this->school->id,
                'class_id'  => $this->classA->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        // Verify CredentialDispatch ledger records created
        $this->assertDatabaseHas('credential_dispatches', [
            'school_id'         => $this->school->id,
            'student_record_id' => $s1->id,
            'channel'           => 'whatsapp',
            'recipient_contact' => '91' . $phone1,
            'status'            => 'sent',
        ]);

        $this->assertDatabaseHas('credential_dispatches', [
            'school_id'         => $this->school->id,
            'student_record_id' => $s2->id,
            'channel'           => 'whatsapp',
            'recipient_contact' => '91' . $phone2,
            'status'            => 'sent',
        ]);

        // Verify WhatsAppNotification created with credentials body
        $notif1 = WhatsAppNotification::where('recipient_phone', '91' . $phone1)
            ->where('template_name', 'student_parent_credentials')
            ->latest('id')
            ->first();
        $this->assertNotNull($notif1);
        $this->assertStringContainsString('STUDENT PORTAL', $notif1->message_body);
        $this->assertStringContainsString('PARENT GUARDIAN PORTAL', $notif1->message_body);
        $this->assertStringContainsString($s1->adm_no, $notif1->message_body);
    }

    /**
     * 2. Test strict send-once deduplication invariant:
     * Dispatched students are NEVER resent credentials on subsequent bulk runs.
     */
    public function test_strict_send_once_deduplication_invariant_on_whatsapp_bulk_dispatches(): void
    {
        $testClass = MyClass::create([
            'name' => 'Dedup Class ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $testSection = Section::create([
            'name' => 'A',
            'my_class_id' => $testClass->id,
            'school_id' => $this->school->id,
        ]);

        // First batch: 2 students in dedicated class
        $s1 = $this->createTestStudent('Rohan Gupta', '98' . rand(10000000, 99999999), null, $testClass, $testSection);
        $s2 = $this->createTestStudent('Ananya Iyer', '98' . rand(10000000, 99999999), null, $testClass, $testSection);

        // First dispatch run: sends to s1 and s2
        $res1 = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);
        $res1->assertSessionHas('flash_success');

        $initialDispatchCount = CredentialDispatch::where('channel', 'whatsapp')
            ->whereIn('student_record_id', [$s1->id, $s2->id])
            ->where('status', 'sent')
            ->count();
        $this->assertEquals(2, $initialDispatchCount);

        // Later: 2 NEW students enrolled in this class
        $s3 = $this->createTestStudent('Ishaan Malhotra', '98' . rand(10000000, 99999999), null, $testClass, $testSection);
        $s4 = $this->createTestStudent('Meera Nair', '98' . rand(10000000, 99999999), null, $testClass, $testSection);

        // Second dispatch run: MUST ONLY dispatch to the 2 new students (s3 and s4)
        $res2 = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);
        $res2->assertSessionHas('flash_success');

        // s1 and s2 still have strictly 1 dispatch each (zero duplicates)
        $s1Dispatches = CredentialDispatch::where('student_record_id', $s1->id)->where('channel', 'whatsapp')->count();
        $s2Dispatches = CredentialDispatch::where('student_record_id', $s2->id)->where('channel', 'whatsapp')->count();
        $this->assertEquals(1, $s1Dispatches);
        $this->assertEquals(1, $s2Dispatches);

        // s3 and s4 received their dispatches
        $this->assertDatabaseHas('credential_dispatches', [
            'student_record_id' => $s3->id,
            'channel'           => 'whatsapp',
            'status'            => 'sent',
        ]);
        $this->assertDatabaseHas('credential_dispatches', [
            'student_record_id' => $s4->id,
            'channel'           => 'whatsapp',
            'status'            => 'sent',
        ]);

        // Third dispatch run with zero new students: should report all already received
        $res3 = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);
        $res3->assertSessionHas('flash_info');
    }

    /**
     * 3. Test automated background email dispatches professional dual-access credentials template.
     */
    public function test_automated_background_email_dispatches_dual_access_template(): void
    {
        Mail::fake();

        $email1 = 'kabir.' . rand(1000, 9999) . '@parenttest.com';
        $email2 = 'tara.' . rand(1000, 9999) . '@parenttest.com';

        $s1 = $this->createTestStudent('Kabir Das', '98' . rand(10000000, 99999999), $email1);
        $s2 = $this->createTestStudent('Tara Sen', '98' . rand(10000000, 99999999), $email2);

        $response = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_email'), [
                'school_id' => $this->school->id,
                'class_id'  => $this->classA->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        // Verify queued mailable sent to both parent emails
        Mail::assertQueued(StudentParentCredentialsMail::class, 2);
        Mail::assertQueued(StudentParentCredentialsMail::class, function ($mail) use ($email1, $s1) {
            return $mail->recipientEmail === $email1 &&
                   $mail->studentRecord->id === $s1->id;
        });

        // Verify CredentialDispatch ledger records
        $this->assertDatabaseHas('credential_dispatches', [
            'school_id'         => $this->school->id,
            'student_record_id' => $s1->id,
            'channel'           => 'email',
            'recipient_contact' => $email1,
            'status'            => 'sent',
        ]);

        $this->assertDatabaseHas('credential_dispatches', [
            'school_id'         => $this->school->id,
            'student_record_id' => $s2->id,
            'channel'           => 'email',
            'recipient_contact' => $email2,
            'status'            => 'sent',
        ]);
    }

    /**
     * 4. Test strict send-once deduplication invariant on Email dispatches.
     */
    public function test_strict_send_once_deduplication_invariant_on_email_bulk_dispatches(): void
    {
        Mail::fake();

        $testClass = MyClass::create([
            'name' => 'Email Dedup Class ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $testSection = Section::create([
            'name' => 'A',
            'my_class_id' => $testClass->id,
            'school_id' => $this->school->id,
        ]);

        $email1 = 'dhruv.' . rand(1000, 9999) . '@parenttest.com';
        $email2 = 'sara.' . rand(1000, 9999) . '@parenttest.com';

        $s1 = $this->createTestStudent('Dhruv Kapoor', '98' . rand(10000000, 99999999), $email1, $testClass, $testSection);
        $s2 = $this->createTestStudent('Sara Ali', '98' . rand(10000000, 99999999), $email2, $testClass, $testSection);

        // First dispatch: sends 2 emails
        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_email'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);
        Mail::assertQueued(StudentParentCredentialsMail::class, 2);

        // Add 2 new students
        $email3 = 'arjun.' . rand(1000, 9999) . '@parenttest.com';
        $email4 = 'diya.' . rand(1000, 9999) . '@parenttest.com';

        $s3 = $this->createTestStudent('Arjun Roy', '98' . rand(10000000, 99999999), $email3, $testClass, $testSection);
        $s4 = $this->createTestStudent('Diya Menon', '98' . rand(10000000, 99999999), $email4, $testClass, $testSection);

        // Second dispatch: MUST ONLY send to s3 and s4
        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_email'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);

        // Total emails queued across test is 4 (2 in first run, 2 in second run)
        Mail::assertQueued(StudentParentCredentialsMail::class, 4);

        // s1 and s2 each have strictly 1 email dispatch record
        $this->assertEquals(1, CredentialDispatch::where('student_record_id', $s1->id)->where('channel', 'email')->count());
        $this->assertEquals(1, CredentialDispatch::where('student_record_id', $s2->id)->where('channel', 'email')->count());
    }

    /**
     * 5. Test 1-click ZIP file download contains credentials roster CSV and individual formatted slips.
     */
    public function test_1_click_zip_file_download_produces_valid_archive(): void
    {
        $s1 = $this->createTestStudent('Vikram Seth', '98' . rand(10000000, 99999999));

        $response = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials.download_zip', [
                'school_id' => $this->school->id,
                'class_id'  => $this->classA->id,
            ]));

        $response->assertStatus(200);
        $this->assertEquals('application/zip', $response->headers->get('content-type'));
        $this->assertStringContainsString('lumora_credentials_bundle_', $response->headers->get('content-disposition'));

        // Inspect ZIP file from BinaryFileResponse
        $filePath = $response->getFile()->getPathname();
        $this->assertFileExists($filePath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($filePath));

        // Verify credentials_roster.csv
        $csvContent = $zip->getFromName('credentials_roster.csv');
        $this->assertNotFalse($csvContent);
        $this->assertStringContainsString('Admission_No', $csvContent);
        $this->assertStringContainsString('Student_Full_Name', $csvContent);
        $this->assertStringContainsString($s1->adm_no, $csvContent);
        $this->assertStringContainsString('Vikram Seth', $csvContent);

        // Verify individual text slip
        $safeAdm = preg_replace('/[^A-Za-z0-9_-]/', '_', $s1->adm_no);
        $slipFound = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_contains($name, $safeAdm) && str_contains($name, '_credentials.txt')) {
                $slipFound = true;
                $slipContent = $zip->getFromIndex($i);
                $this->assertStringContainsString('OFFICIAL CREDENTIAL SLIP', $slipContent);
                $this->assertStringContainsString($s1->adm_no, $slipContent);
                $this->assertStringContainsString('Vikram Seth', $slipContent);
                break;
            }
        }
        $this->assertTrue($slipFound, 'Individual credential text slip was not bundled in ZIP archive');

        $zip->close();

        // Verify zip_export was logged in CredentialDispatch
        $this->assertDatabaseHas('credential_dispatches', [
            'school_id' => $this->school->id,
            'channel'   => 'zip_export',
            'status'    => 'sent',
        ]);
    }

    /**
     * 6. Test dispatch history tab loads ledger records and statistics.
     */
    public function test_dispatch_history_tab_displays_records_and_census_metrics(): void
    {
        $s1 = $this->createTestStudent('Alok Nath', '98' . rand(10000000, 99999999), 'alok.parent@example.com');

        // Create one WhatsApp dispatch and one Email dispatch
        CredentialDispatch::create([
            'school_id'         => $this->school->id,
            'student_record_id' => $s1->id,
            'student_id'        => $s1->user_id,
            'parent_id'         => $s1->my_parent_id,
            'channel'           => 'whatsapp',
            'recipient_name'    => 'Alok Father',
            'recipient_contact' => '919844400055',
            'dispatched_by'     => $this->accountManager->id,
            'status'            => 'sent',
            'batch_id'          => 'WA-HIST-1',
            'dispatched_at'     => now(),
        ]);

        CredentialDispatch::create([
            'school_id'         => $this->school->id,
            'student_record_id' => $s1->id,
            'student_id'        => $s1->user_id,
            'parent_id'         => $s1->my_parent_id,
            'channel'           => 'email',
            'recipient_name'    => 'Alok Father',
            'recipient_contact' => 'alok.parent@example.com',
            'dispatched_by'     => $this->accountManager->id,
            'status'            => 'sent',
            'batch_id'          => 'EM-HIST-1',
            'dispatched_at'     => now(),
        ]);

        $response = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials', ['tab' => 'history', 'school_id' => $this->school->id]));

        $response->assertStatus(200);
        $response->assertViewHas('historyRecords');
        $response->assertViewHas('dispatchHistoryCount', fn($count) => $count >= 2);
        $response->assertViewHas('whatsappSentCount', fn($count) => $count >= 1);
        $response->assertViewHas('emailSentCount', fn($count) => $count >= 1);

        // Test channel filter
        $waFilterResponse = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials', ['tab' => 'history', 'channel' => 'whatsapp', 'school_id' => $this->school->id]));
        $waFilterResponse->assertStatus(200);
        $records = $waFilterResponse->viewData('historyRecords');
        foreach ($records as $rec) {
            $this->assertEquals('whatsapp', $rec->channel);
        }
    }

    /**
     * 7. Test single student targeted dispatch with force resend override.
     */
    public function test_single_student_targeted_dispatch_with_force_resend(): void
    {
        $s1 = $this->createTestStudent('Gaurav Khanna', '98' . rand(10000000, 99999999));

        // Initial WhatsApp dispatch
        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id'         => $this->school->id,
                'student_record_id' => $s1->id,
            ]);

        $this->assertEquals(1, CredentialDispatch::where('student_record_id', $s1->id)->where('channel', 'whatsapp')->count());

        // Target resend with force_resend=1
        $response = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id'         => $this->school->id,
                'student_record_id' => $s1->id,
                'force_resend'      => 1,
            ]);

        $response->assertSessionHas('flash_success');
        $this->assertEquals(2, CredentialDispatch::where('student_record_id', $s1->id)->where('channel', 'whatsapp')->count());
    }

    /**
     * 8. Test exact credential formula & real /login flow:
     * - Student logs in with Email + DOB (DDMMYYYY)
     * - New parent logs in with Phone No + Par@ + 6 random digits
     * - Existing parent keeps unchanged password when sibling added to another class
     */
    public function test_student_email_dob_login_and_parent_phone_par_password_with_existing_parent_preserved(): void
    {
        $classB = MyClass::create([
            'name' => 'Sibling Class B ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $sectionB = Section::create([
            'name' => 'B',
            'my_class_id' => $classB->id,
            'school_id' => $this->school->id,
        ]);

        $parentPhone = '98' . rand(10000000, 99999999);
        $studentEmail1 = 'kiran.student.' . rand(1000, 9999) . '@school.test';
        $studentEmail2 = 'reya.student.' . rand(1000, 9999) . '@school.test';

        $res1 = CentralizedStudentManagementService::createStudent([
            'school_id'     => $this->school->id,
            'name'          => 'Kiran Mehta',
            'email'         => $studentEmail1,
            'date_of_birth' => '2012-05-15',
            'my_class_id'   => $this->classA->id,
            'section_id'    => $this->sectionA->id,
            'gender'        => 'Male',
            'father_name'   => 'Rajesh Mehta',
            'father_phone'  => $parentPhone,
            'father_email'  => 'rajesh.mehta.' . rand(100, 999) . '@parent.test',
            'session'       => '2026-2027',
        ], $this->accountManager);

        $this->assertTrue($res1['success']);
        $this->assertEquals('15052012', $res1['temporary_password']);
        $this->assertEquals($studentEmail1, $res1['email']);

        $student1 = User::findOrFail($res1['user']->id);
        $this->assertEquals($studentEmail1, $student1->username);

        $parentCreds1 = $res1['parent_credentials'];
        $this->assertTrue($parentCreds1['is_new']);
        $this->assertMatchesRegularExpression('/^Par@\d{6}$/', $parentCreds1['temporary_password']);
        $parentUser = User::findOrFail($parentCreds1['id']);
        $this->assertEquals($parentPhone, $parentUser->username);

        // Verify Student 1 can actually log in via POST /login using Email + DOB (DDMMYYYY)
        $loginStd = $this->post('/login', [
            'identity' => $studentEmail1,
            'password' => '15052012',
        ]);
        $loginStd->assertRedirect();
        $this->assertAuthenticatedAs($student1);
        Auth::logout();

        // Verify New Parent can actually log in via POST /login using Phone + Par@xxxxxx
        $loginPar = $this->post('/login', [
            'identity' => $parentPhone,
            'password' => $parentCreds1['temporary_password'],
        ]);
        $loginPar->assertRedirect();
        $this->assertAuthenticatedAs($parentUser);
        Auth::logout();

        // Simulate Parent customizing their password after initial login
        $parentUser->password = Hash::make('ParentCustom#88');
        $parentUser->save();
        $parentUser->setInitialTempPassword(null);

        // Add sibling to a different class using formatted phone (+91 XXXX...)
        $formattedPhone = '+91 ' . substr($parentPhone, 0, 5) . ' ' . substr($parentPhone, 5);
        $res2 = CentralizedStudentManagementService::createStudent([
            'school_id'     => $this->school->id,
            'name'          => 'Reya Mehta',
            'email'         => $studentEmail2,
            'date_of_birth' => '2015-08-03',
            'my_class_id'   => $classB->id,
            'section_id'    => $sectionB->id,
            'gender'        => 'Female',
            'father_name'   => 'Rajesh Mehta',
            'father_phone'  => $formattedPhone,
            'session'       => '2026-2027',
        ], $this->accountManager);

        $this->assertTrue($res2['success']);
        $this->assertEquals('03082015', $res2['temporary_password']);
        $this->assertFalse($res2['parent_credentials']['is_new']);
        $this->assertEquals('Existing account password (Unchanged)', $res2['parent_credentials']['temporary_password']);
        $this->assertNotEmpty($res2['parent_credentials']['existing_wards']);

        // Existing parent MUST still authenticate with their existing customized password
        $this->post('/login', [
            'identity' => $parentPhone,
            'password' => 'ParentCustom#88',
        ]);
        $this->assertAuthenticatedAs($parentUser->fresh());
        Auth::logout();
    }

    /**
     * 9. Test per-school SMTP Email + App Password setup, unconfigured SMTP guard,
     * test ping, and real Email + WhatsApp credential accuracy.
     */
    public function test_per_school_smtp_setup_guard_and_accurate_credential_dispatch(): void
    {
        $testClass = MyClass::create([
            'name' => 'SMTP Verification Class ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $testSection = Section::create([
            'name' => 'A',
            'my_class_id' => $testClass->id,
            'school_id' => $this->school->id,
        ]);

        // Unconfigured SMTP guard rejects live Email dispatch when Mail is not faked
        $this->school->update([
            'email_enabled' => false,
            'smtp_email' => null,
            'smtp_app_password' => null,
        ]);

        $guardResponse = $this->actingAs($this->accountManager)
            ->postJson(route('account_manager.credentials.dispatch_email'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]);
        $guardResponse->assertStatus(422);
        $guardResponse->assertJson(['ok' => false, 'smtp_required' => true]);

        // Account Manager saves School Email + App Password in frontend settings
        $saveRes = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.communication_settings'), [
                'school_id'         => $this->school->id,
                'settings_section'  => 'smtp',
                'smtp_provider'     => 'gmail',
                'email_enabled'     => '1',
                'smtp_email'        => 'office@lumoraacademy.edu',
                'smtp_app_password' => 'wxyz abcd efgh ijkl',
                'smtp_from_name'    => 'Lumora Academy Admissions',
            ]);
        $saveRes->assertSessionHas('flash_success');

        $this->school->refresh();
        $this->assertTrue($this->school->isSmtpConfigured());
        $this->assertEquals('office@lumoraacademy.edu', $this->school->smtp_email);
        $this->assertEquals('wxyz abcd efgh ijkl', $this->school->smtp_app_password);
        $this->assertNotEquals('wxyz abcd efgh ijkl', $this->school->getRawOriginal('smtp_app_password'));
        $resolvedSmtp = $this->school->getResolvedSmtpSettings();
        $this->assertEquals('smtp.gmail.com', $resolvedSmtp['host']);
        $this->assertEquals(587, $resolvedSmtp['port']);
        $this->assertEquals('tls', $resolvedSmtp['encryption']);

        Mail::fake();

        // Test connection ping works cleanly
        $pingRes = $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.test_email'), [
                'school_id'  => $this->school->id,
                'test_email' => 'principal.check@lumoraacademy.edu',
            ]);
        $pingRes->assertSessionHas('flash_success');

        // Enroll student with DOB + explicit Email + Parent Phone
        $parentPhone = '98' . rand(10000000, 99999999);
        $studentEmail = 'sanjay.dob.' . rand(1000, 9999) . '@school.test';
        $parentEmail = 'guardian.sanjay.' . rand(100, 999) . '@parent.test';

        $created = CentralizedStudentManagementService::createStudent([
            'school_id'     => $this->school->id,
            'name'          => 'Sanjay Kapoor',
            'email'         => $studentEmail,
            'date_of_birth' => '2011-11-09',
            'my_class_id'   => $testClass->id,
            'section_id'    => $testSection->id,
            'gender'        => 'Male',
            'father_name'   => 'Vikram Kapoor',
            'father_phone'  => $parentPhone,
            'father_email'  => $parentEmail,
            'session'       => '2026-2027',
        ], $this->accountManager);

        $expectedParentPass = $created['parent_credentials']['temporary_password'];
        $this->assertMatchesRegularExpression('/^Par@\d{6}$/', $expectedParentPass);

        // Dispatch both Email and WhatsApp
        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_email'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ])
            ->assertSessionHas('flash_success');

        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ])
            ->assertSessionHas('flash_success');

        Mail::assertQueued(StudentParentCredentialsMail::class, function (StudentParentCredentialsMail $mail) use ($studentEmail, $parentEmail, $parentPhone, $expectedParentPass) {
            if ($mail->recipientEmail !== $parentEmail) {
                return false;
            }
            $html = $mail->render();
            return $mail->hasFrom('office@lumoraacademy.edu')
                && $mail->studentPassword === '09112011'
                && $mail->parentPassword === $expectedParentPass
                && str_contains($html, $studentEmail)
                && str_contains($html, '09112011')
                && str_contains($html, $parentPhone)
                && str_contains($html, $expectedParentPass);
        });

        $waNotif = WhatsAppNotification::where('recipient_phone', '91' . $parentPhone)
            ->latest('id')
            ->first();
        $this->assertNotNull($waNotif);
        $this->assertStringContainsString($studentEmail, $waNotif->message_body);
        $this->assertStringContainsString('09112011', $waNotif->message_body);
        $this->assertStringContainsString($parentPhone, $waNotif->message_body);
        $this->assertStringContainsString($expectedParentPass, $waNotif->message_body);
    }

    /**
     * 10. Test improved ZIP download includes README, BOM CSV, Printable HTML slips,
     * per-class folders, real DOB/Par@ passwords, and only_unsent=1 filtering.
     */
    public function test_improved_zip_download_structure_printable_html_and_only_unsent_filter(): void
    {
        $testClass = MyClass::create([
            'name' => 'Grade 6 ZIP ' . rand(1000, 9999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $testSection = Section::create([
            'name' => 'B',
            'my_class_id' => $testClass->id,
            'school_id' => $this->school->id,
        ]);

        $resSent = CentralizedStudentManagementService::createStudent([
            'school_id'     => $this->school->id,
            'name'          => 'Zoya Sent',
            'email'         => 'zoya.sent.' . rand(100, 999) . '@school.test',
            'date_of_birth' => '2010-02-04',
            'my_class_id'   => $testClass->id,
            'section_id'    => $testSection->id,
            'gender'        => 'Female',
            'father_name'   => 'Tariq Ali',
            'father_phone'  => '98' . rand(10000000, 99999999),
            'session'       => '2026-2027',
        ], $this->accountManager);

        $resPending = CentralizedStudentManagementService::createStudent([
            'school_id'     => $this->school->id,
            'name'          => 'Nikhil Pending',
            'email'         => 'nikhil.pending.' . rand(100, 999) . '@school.test',
            'date_of_birth' => '2013-12-25',
            'my_class_id'   => $testClass->id,
            'section_id'    => $testSection->id,
            'gender'        => 'Male',
            'father_name'   => 'Manoj Verma',
            'father_phone'  => '98' . rand(10000000, 99999999),
            'session'       => '2026-2027',
        ], $this->accountManager);

        $sSent = $resSent['student_record'];
        $sPending = $resPending['student_record'];

        // Full ZIP inspection
        $zipResponse = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials.download_zip', [
                'school_id' => $this->school->id,
                'class_id'  => $testClass->id,
            ]));
        $zipResponse->assertStatus(200);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipResponse->getFile()->getPathname()));

        $readme = $zip->getFromName('00_READ_ME_Login_Guide.txt');
        $this->assertNotFalse($readme);
        $this->assertStringContainsString('Date of Birth in DDMMYYYY', $readme);

        $csv = $zip->getFromName('credentials_roster.csv');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($resSent['email'], $csv);
        $this->assertStringContainsString('04022010', $csv);
        $this->assertStringContainsString($resSent['parent_credentials']['temporary_password'], $csv);
        $this->assertStringContainsString($resPending['email'], $csv);
        $this->assertStringContainsString('25122013', $csv);

        $printable = $zip->getFromName('Printable_Credential_Slips.html');
        $this->assertNotFalse($printable);
        $this->assertStringContainsString('Print A4 Slips', $printable);
        $this->assertStringContainsString($resPending['email'], $printable);
        $this->assertStringContainsString('25122013', $printable);

        $hasClassCsv = false;
        $hasClassHtml = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (str_starts_with($entry, 'by_class/') && str_ends_with($entry, '_Roster.csv')) {
                $hasClassCsv = true;
            }
            if (str_starts_with($entry, 'by_class/') && str_ends_with($entry, '_Printable_Slips.html')) {
                $hasClassHtml = true;
            }
        }
        $this->assertTrue($hasClassCsv);
        $this->assertTrue($hasClassHtml);
        $zip->close();

        // Now mark Zoya as sent via WhatsApp and verify only_unsent=1 bundles ONLY Nikhil
        $this->actingAs($this->accountManager)
            ->post(route('account_manager.credentials.dispatch_whatsapp'), [
                'school_id'         => $this->school->id,
                'student_record_id' => $sSent->id,
            ]);

        $unsentZipResponse = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials.download_zip', [
                'school_id'   => $this->school->id,
                'class_id'    => $testClass->id,
                'only_unsent' => 1,
            ]));
        $unsentZipResponse->assertStatus(200);

        $zipUnsent = new ZipArchive();
        $this->assertTrue($zipUnsent->open($unsentZipResponse->getFile()->getPathname()));
        $unsentCsv = $zipUnsent->getFromName('credentials_roster.csv');
        $this->assertStringContainsString($sPending->adm_no, $unsentCsv);
        $this->assertStringNotContainsString($sSent->adm_no, $unsentCsv);
        $zipUnsent->close();
    }

    /**
     * 11. Test Account Manager UI screens render cleanly without Blade/view errors.
     */
    public function test_account_manager_panels_render_cleanly(): void
    {
        $routes = [
            route('account_manager.credentials', ['tab' => 'students', 'school_id' => $this->school->id]),
            route('account_manager.credentials', ['tab' => 'history', 'school_id' => $this->school->id]),
            route('account_manager.student_management'),
            route('account_manager.nursery_intake'),
            route('account_manager.audit_log'),
        ];

        foreach ($routes as $url) {
            $res = $this->actingAs($this->accountManager)->get($url);
            $res->assertStatus(200);
        }

        $credView = $this->actingAs($this->accountManager)
            ->get(route('account_manager.credentials', ['tab' => 'students', 'school_id' => $this->school->id]));
        $credView->assertSee('School Email (SMTP)');
        $credView->assertSee('ZIP (Unsent Only)');
        $credView->assertSee('DOB (DDMMYYYY)');
    }

    /**
     * 12. Test Nursery admission uses Email Login + DOB password and Phone Login + Par@xxxxxx.
     */
    public function test_nursery_admission_generates_dob_student_and_phone_parent_credentials(): void
    {
        $nurseryClass = MyClass::create([
            'name' => 'Nursery ' . rand(100, 999),
            'school_id' => $this->school->id,
            'class_type_id' => 1,
        ]);
        $nurserySec = Section::create([
            'name' => 'A',
            'my_class_id' => $nurseryClass->id,
            'school_id' => $this->school->id,
        ]);

        $phone = '98' . rand(10000000, 99999999);
        $stdEmail = 'toddler.' . rand(100, 999) . '@school.test';

        $res = $this->actingAs($this->accountManager)
            ->post(route('account_manager.nursery_intake.admit'), [
                'name'          => 'Leo Alexander',
                'gender'        => 'Male',
                'dob'           => '2021-04-07',
                'student_email' => $stdEmail,
                'my_class_id'   => $nurseryClass->id,
                'section_id'    => $nurserySec->id,
                'parent_name'   => 'Robert Alexander',
                'parent_phone'  => $phone,
                'parent_email'  => 'robert.alex.' . rand(100, 999) . '@parent.test',
            ]);

        $res->assertRedirect();
        $res->assertSessionHas('created_credentials');
        $creds = session('created_credentials');
        $this->assertEquals($stdEmail, $creds['student']['login']);
        $this->assertEquals('07042021', $creds['student']['password']);
        $this->assertEquals($phone, $creds['parent']['login']);
        $this->assertMatchesRegularExpression('/^Par@\d{6}$/', $creds['parent']['password']);
    }
}
