<?php

namespace Tests\Feature;

use App\Models\BeneficiaryTransfer;
use App\Models\ClassFeeStructure;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Models\TermResultRelease;
use App\Models\WhatsAppNotification;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\GatewayPaymentService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolOwnerStreamlinedPanelTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $schoolOwner;
    protected User $accountManager;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create a dedicated test school
        $this->school = School::create([
            'name'                    => 'Streamlined Academy ' . rand(100, 999),
            'code'                    => 'STR-' . rand(1000, 9999),
            'email'                   => 'admin_' . rand(100, 999) . '@streamlined.test',
            'phone'                   => '9876543210',
            'status'                  => 'active',
            'subscription_plan'       => 'standard',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session'         => '2026-2027',
        ]);

        // 2. Create School Owner
        $this->schoolOwner = User::create([
            'name'                 => 'Chancellor Test',
            'email'                => 'chancellor_' . rand(1000, 9999) . '@streamlined.test',
            'username'             => 'chancellor_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'school_owner',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        // 3. Create Account Manager
        $this->accountManager = User::create([
            'name'                 => 'Bursar Test',
            'email'                => 'bursar_' . rand(1000, 9999) . '@streamlined.test',
            'username'             => 'bursar_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'account_manager',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);
    }

    public function test_school_owner_dashboard_loads_cleanly_without_clutter()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('School Owner Dashboard');
        $response->assertSee('Academic Classes');
        $response->assertSee('Class Fee Structures');
        $response->assertSee('Manage Classes');
        $response->assertSee('Set Fee Structures');
        // Ensure student admission links are NOT shown
        $response->assertDontSee('Admit New Student');
        $response->assertDontSee('39-Col Bulk Import');
    }

    public function test_school_owner_can_view_classes_hub()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.classes'));

        $response->assertStatus(200);
        $response->assertSee('Academic Classes');
        $response->assertSee('Add New Class');
    }

    public function test_school_owner_can_create_class_with_assigned_sections_in_one_step()
    {
        $payload = [
            'name'           => 'Class 7',
            'sections_count' => 3, // Sections A, B, C
            'annual_fee'     => 6000,
            'term_fee'       => 12000,
            'instalment_count' => 4,
        ];

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.classes.store'), $payload);

        $response->assertRedirect(route('owner.classes'));
        $response->assertSessionHas('flash_success');

        // Verify Class was created
        $class = MyClass::where('school_id', $this->school->id)->where('name', 'Class 7')->first();
        $this->assertNotNull($class);

        // Verify all 3 sections (A, B, C) were created
        $sections = Section::where('my_class_id', $class->id)->orderBy('name')->pluck('name')->toArray();
        $this->assertEquals(['A', 'B', 'C'], $sections);

        // Verify Fee Structure was also created and published
        $feeStruct = ClassFeeStructure::where('my_class_id', $class->id)->where('status', 'published')->first();
        $this->assertNotNull($feeStruct);
        $this->assertEquals(6000, (float) $feeStruct->annual_total);
        $this->assertEquals(12000, (float) $feeStruct->recurring_total);
        $this->assertEquals(4, $feeStruct->instalment_count);
        $this->assertEquals(54000, (float) $feeStruct->total_annual_fee); // (12000 * 4) + 6000
    }

    public function test_school_owner_can_add_section_to_existing_class()
    {
        $class = MyClass::create([
            'name'           => 'Class 9',
            'school_id'      => $this->school->id,
            'pipeline_order' => 9,
        ]);

        Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.classes.sections.store', $class->id), []);

        $response->assertSessionHas('flash_success');

        // Section B should now exist
        $sections = Section::where('my_class_id', $class->id)->pluck('name')->toArray();
        $this->assertContains('B', $sections);
    }

    public function test_school_owner_can_configure_and_publish_fee_structure_with_installments()
    {
        $class = MyClass::create([
            'name'           => 'Class 3',
            'school_id'      => $this->school->id,
            'pipeline_order' => 3,
        ]);

        $payload = [
            'my_class_id'      => $class->id,
            'annual_fee'       => 4500,
            'term_fee'         => 8500,
            'instalment_count' => 3, // Term-wise (3 installments)
            'notes'            => 'Standard Class 3 Fee Schedule',
        ];

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.fee_structures.quick_save'), $payload);

        $response->assertRedirect(route('owner.fee_structures'));
        $response->assertSessionHas('flash_success');

        $feeStruct = ClassFeeStructure::where('my_class_id', $class->id)
            ->where('status', 'published')
            ->first();

        $this->assertNotNull($feeStruct);
        $this->assertEquals(4500, (float) $feeStruct->annual_total);
        $this->assertEquals(8500, (float) $feeStruct->recurring_total);
        $this->assertEquals(3, $feeStruct->instalment_count);
        // Total = (8500 * 3) + 4500 = 25500 + 4500 = 30000
        $this->assertEquals(30000, (float) $feeStruct->total_annual_fee);
    }

    public function test_school_owner_can_apply_fee_structure_to_all_classes()
    {
        $c1 = MyClass::create(['name' => 'Class A1', 'school_id' => $this->school->id, 'pipeline_order' => 1]);
        $c2 = MyClass::create(['name' => 'Class A2', 'school_id' => $this->school->id, 'pipeline_order' => 2]);

        $payload = [
            'my_class_id'      => $c1->id,
            'annual_fee'       => 5000,
            'term_fee'         => 10000,
            'instalment_count' => 4,
            'apply_to_all'     => 1,
        ];

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.fee_structures.quick_save'), $payload);

        $response->assertSessionHas('flash_success');

        // Both c1 and c2 should have published fee structures
        $struct1 = ClassFeeStructure::where('my_class_id', $c1->id)->where('status', 'published')->first();
        $struct2 = ClassFeeStructure::where('my_class_id', $c2->id)->where('status', 'published')->first();

        $this->assertNotNull($struct1);
        $this->assertNotNull($struct2);
        $this->assertEquals(45000, (float) $struct1->total_annual_fee);
        $this->assertEquals(45000, (float) $struct2->total_annual_fee);
    }

    public function test_school_owner_is_blocked_from_adding_students_manually()
    {
        // 1. Direct GET to students.create should redirect to dashboard with alert
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('students.create'));

        $response->assertRedirect(route('owner.dashboard'));
        $response->assertSessionHas('flash_danger');

        // 2. Direct POST to students.store should be rejected with 403 Forbidden
        $postResponse = $this->actingAs($this->schoolOwner)
                             ->post(route('students.store'), [
                                 'name'        => 'Unauthorized Student',
                                 'my_class_id' => 1,
                             ]);

        $postResponse->assertStatus(403);
    }

    public function test_school_owner_is_blocked_from_student_bulk_import()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('students.import.index'));

        // Should return 403 Forbidden
        $response->assertStatus(403);
    }

    public function test_school_owner_cannot_delete_class_with_enrolled_students()
    {
        $class = MyClass::create(['name' => 'Protected Class', 'school_id' => $this->school->id, 'pipeline_order' => 1]);
        $sec = Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1, 'school_id' => $this->school->id]);

        $studentUser = User::create([
            'name'      => 'Enrolled Student',
            'username'  => 'stud_' . rand(100, 999),
            'email'     => 'stud_' . rand(100, 999) . '@test.com',
            'password'  => Hash::make('password'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);

        StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $class->id,
            'section_id'  => $sec->id,
            'adm_no'      => 'LUM-TEST-99',
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'session'     => '2026-2027',
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->delete(route('owner.classes.destroy', $class->id));

        $response->assertSessionHas('flash_danger');

        // Class must not be deleted
        $this->assertDatabaseHas('my_classes', ['id' => $class->id]);
    }

    public function test_account_manager_can_access_id_card_studio_and_school_owner_is_blocked()
    {
        // 1. Account Manager has full authorized access to ID Card Studio
        $amResponse = $this->actingAs($this->accountManager)
                           ->get(route('account_manager.id_cards'));

        $amResponse->assertStatus(200);
        $amResponse->assertSee('ID Card Studio');

        // 2. School Owner is strictly forbidden from ID card management
        $ownerResponse = $this->actingAs($this->schoolOwner)
                              ->get(route('account_manager.id_cards'));

        $ownerResponse->assertStatus(403);

        // 3. Direct route to school.id_cards also blocks School Owner
        $directResponse = $this->actingAs($this->schoolOwner)
                               ->get(route('school.id_cards'));

        $directResponse->assertStatus(403);
    }

    public function test_principal_can_manage_exams_and_school_owner_and_teachers_are_blocked()
    {
        $principal = User::create([
            'name'                 => 'Headmaster Test',
            'email'                => 'principal_' . rand(1000, 9999) . '@test.com',
            'username'             => 'princ_' . rand(1000, 9999),
            'password'             => Hash::make('password'),
            'user_type'            => 'principal',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        $teacher = User::create([
            'name'                 => 'Faculty Test',
            'email'                => 'teacher_' . rand(1000, 9999) . '@test.com',
            'username'             => 'teach_' . rand(1000, 9999),
            'password'             => Hash::make('password'),
            'user_type'            => 'teacher',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        // 1. Principal can access Exam Management
        $pResponse = $this->actingAs($principal)->get(route('exams.index'));
        $pResponse->assertStatus(200);

        // 2. Principal can create new Term Exam
        $storeResponse = $this->actingAs($principal)->post(route('exams.store'), [
            'name' => 'Mid-Term Summative 1',
            'term' => 1,
            'category' => 'term_exam',
            'assessment_weight' => 40,
            'theory_weight' => 60,
            'pass_percentage' => 33,
        ]);
        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('flash_success');

        // 3. School Owner CANNOT access or create exams (403 Forbidden)
        $ownerIndexRes = $this->actingAs($this->schoolOwner)->get(route('exams.index'));
        $ownerIndexRes->assertStatus(403);

        $ownerStoreRes = $this->actingAs($this->schoolOwner)->post(route('exams.store'), [
            'name' => 'Unauthorized Exam',
            'term' => 1,
        ]);
        $ownerStoreRes->assertStatus(403);

        // 4. Teacher CANNOT access or create exams (403 Forbidden)
        $teacherIndexRes = $this->actingAs($teacher)->get(route('exams.index'));
        $teacherIndexRes->assertStatus(403);
    }

    public function test_principal_alone_can_publish_results_and_toggle_marks_entry_window()
    {
        $principal = User::create([
            'name'                 => 'Principal Veritas',
            'email'                => 'pv_' . rand(1000, 9999) . '@test.com',
            'username'             => 'pv_' . rand(1000, 9999),
            'password'             => Hash::make('password'),
            'user_type'            => 'principal',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        $teacher = User::create([
            'name'                 => 'Teacher Newton',
            'email'                => 'tn_' . rand(1000, 9999) . '@test.com',
            'username'             => 'tn_' . rand(1000, 9999),
            'password'             => Hash::make('password'),
            'user_type'            => 'teacher',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        // 1. Principal toggles Marks Entry Window to Locked
        $res = $this->actingAs($principal)->post(route('principal.academics.toggle_marks_window'));
        $res->assertSessionHas('flash_success');

        // 2. School Owner is blocked from toggling marks window
        $ownerBlock = $this->actingAs($this->schoolOwner)->post(route('principal.academics.toggle_marks_window'));
        $ownerBlock->assertStatus(403);

        // 3. When locked, Teacher is blocked from saving gradebook
        \App\Models\Setting::updateOrCreate(
            ['type' => 'lock_exam', 'school_id' => $this->school->id],
            ['description' => '1']
        );
        \App\Helpers\Qs::clearSettingsCache();

        $teacherSave = $this->actingAs($teacher)->post(route('teacher.gradebook.save'), [
            'marks' => [18 => ['ca1' => 20, 'ca2' => 20, 'exam' => 60]],
        ]);
        $teacherSave->assertSessionHas('flash_danger');
    }

    public function test_school_owner_can_view_1_percent_offline_commission_bill_per_student()
    {
        $class = MyClass::create(['name' => 'Grade 9', 'school_id' => $this->school->id, 'pipeline_order' => 1]);
        $sec = Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1, 'school_id' => $this->school->id]);

        $studentUser = User::create([
            'name'      => 'Aarav Sharma',
            'username'  => 'aarav_' . rand(100, 999),
            'email'     => 'aarav_' . rand(100, 999) . '@test.com',
            'password'  => Hash::make('password'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);

        $stRecord = StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $class->id,
            'section_id'  => $sec->id,
            'adm_no'      => 'ADM-OFFLINE-101',
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'session'     => '2026-2027',
        ]);

        $payment = \App\Models\Payment::create([
            'title' => 'Term 1 Tuition',
            'amount' => 25000,
            'my_class_id' => $class->id,
            'school_id' => $this->school->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-' . rand(1000, 9999),
        ]);

        $paymentRecord = \App\Models\PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentUser->id,
            'school_id'  => $this->school->id,
            'year'       => '2026-2027',
            'amt_paid'   => 25000,
            'balance'    => 0,
            'paid'       => true,
            'ref_no'     => 'PR-' . rand(1000, 9999),
        ]);

        $receipt = \App\Models\Receipt::create([
            'pr_id'          => $paymentRecord->id,
            'receipt_no'     => 'REC-TEST-9001',
            'amt_paid'       => 25000,
            'balance'        => 0,
            'year'           => '2026-2027',
            'school_id'      => $this->school->id,
            'payment_method' => 'cash',
        ]);

        \App\Models\OfflineFeeCommission::create([
            'school_id'         => $this->school->id,
            'receipt_id'        => $receipt->id,
            'payment_record_id' => $paymentRecord->id,
            'receipt_no'        => 'REC-TEST-9001',
            'offline_amount'    => 25000,
            'commission_rate'   => 1.00,
            'commission_amount' => 250,
            'billing_month'     => now()->format('Y-m'),
            'status'            => 'accrued',
            'notes'             => '1% platform fee for offline receipt',
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.offline_commission'));

        $response->assertStatus(200);
        $response->assertSee('1% Offline Processing Fee Ledger');
        $response->assertSee('Aarav Sharma');
        $response->assertSee('ADM-OFFLINE-101');
        $response->assertSee('25,000');
        $response->assertSee('250');
    }

    public function test_school_owner_can_configure_multi_aspect_fee_breakdown()
    {
        $class = MyClass::create([
            'name'           => 'Class 8-MultiAspect',
            'class_type_id'  => 1,
            'pipeline_order' => 10,
            'school_id'      => $this->school->id,
        ]);

        $payload = [
            'my_class_id'      => $class->id,
            'instalment_count' => 4,
            'tuition_fee'      => 8000,
            'exam_fee'         => 1200,
            'computer_fee'     => 1500,
            'sports_fee'       => 600,
            'library_fee'      => 400,
            'lab_fee'          => 800,
            'development_fee'  => 4000,
            'admission_fee'    => 2000,
        ];

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.fee_structures.quick_save'), $payload);

        $response->assertRedirect(route('owner.fee_structures'));
        $response->assertSessionHas('flash_success');

        $structure = ClassFeeStructure::where('school_id', $this->school->id)
                                      ->where('my_class_id', $class->id)
                                      ->with('items.component')
                                      ->first();

        $this->assertNotNull($structure);
        $this->assertEquals(4, $structure->instalment_count);
        $this->assertEquals(6000, (float) $structure->annual_total);    // 4000 Dev + 2000 Adm
        $this->assertEquals(12500, (float) $structure->recurring_total); // 8000 + 1200 + 1500 + 600 + 400 + 800
        $this->assertEquals(56000, (float) $structure->total_annual_fee); // (12500 * 4) + 6000

        $itemCodes = $structure->items->map(function ($item) {
            return $item->component ? $item->component->code : null;
        })->filter()->values()->toArray();

        $this->assertContains('TUI', $itemCodes);
        $this->assertContains('DEV', $itemCodes);
        $this->assertContains('ADM', $itemCodes);
        $this->assertContains('EXAM', $itemCodes);
        $this->assertContains('ICT', $itemCodes);
        $this->assertContains('SPT', $itemCodes);
        $this->assertContains('LIB', $itemCodes);
        $this->assertContains('LAB', $itemCodes);
    }

    public function test_school_owner_can_access_and_save_whatsapp_byok_settings()
    {
        // 1. School Owner can view WhatsApp BYOK Hub
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.whatsapp_settings'));

        $response->assertStatus(200);
        $response->assertSee('Meta WhatsApp Cloud API (BYOK)');

        // 2. School Owner can update BYOK configuration
        $updatePayload = [
            'whatsapp_phone_number_id' => '109876543212345',
            'whatsapp_waba_id'         => '987654321012345',
            'whatsapp_access_token'    => 'EAAGTEST_TOKEN_SECRET_9999',
            'whatsapp_sender_phone'    => '+919876543210',
            'daily_late_fine'          => 25.00,
            'whatsapp_enabled'         => '1',
        ];

        $postResponse = $this->actingAs($this->schoolOwner)
                             ->post(route('owner.whatsapp_settings.update'), $updatePayload);

        $postResponse->assertRedirect(route('owner.whatsapp_settings'));
        $postResponse->assertSessionHas('flash_success');

        $this->school->refresh();
        $this->assertEquals('109876543212345', $this->school->whatsapp_phone_number_id);
        $this->assertEquals('987654321012345', $this->school->whatsapp_waba_id);
        $this->assertEquals('+919876543210', $this->school->whatsapp_sender_phone);
        $this->assertEquals(25.00, (float) $this->school->daily_late_fine);
        $this->assertTrue((bool) $this->school->whatsapp_enabled);

        // 3. Unauthorized roles are blocked
        $teacher = User::create([
            'name'                 => 'Teacher Test',
            'email'                => 'teacher_' . rand(100, 999) . '@test.com',
            'username'             => 'teacher_' . rand(100, 999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'teacher',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        $blockedResponse = $this->actingAs($teacher)
                                ->get(route('owner.whatsapp_settings'));
        $this->assertTrue(in_array($blockedResponse->status(), [302, 403]));
    }

    public function test_school_owner_dashboard_displays_launch_readiness_checklist()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Campus Launch Checklist');
        $response->assertSee('School Onboarding &amp; Setup Progress', false);
        $response->assertSee('Institutional Identity &amp; Logo', false);
        $response->assertSee('Academic Classes &amp; Sections', false);
    }

    public function test_school_owner_can_reconcile_and_acknowledge_daily_cash_handover()
    {
        // 1. School Owner can view cash handover ledger
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.cash_handover'));

        $response->assertStatus(200);
        $response->assertSee('Daily Fee Counter Day-End Cash Handover');
        $response->assertSee('Physical Cash In-Hand');

        // 2. Locate or create handover record and acknowledge it
        $today = now()->toDateString();
        $handover = \App\Models\DailyCashHandover::where('school_id', $this->school->id)
            ->whereDate('handover_date', $today)
            ->first();

        $this->assertNotNull($handover);
        $this->assertEquals('pending', $handover->status);

        $postResponse = $this->actingAs($this->schoolOwner)
                             ->post(route('owner.cash_handover.acknowledge', $handover->id), [
                                 'notes' => 'Counted and verified with Bursar.',
                             ]);

        $postResponse->assertSessionHas('flash_success');

        $handover->refresh();
        $this->assertEquals('acknowledged', $handover->status);
        $this->assertEquals($this->schoolOwner->id, $handover->acknowledged_by);
        $this->assertNotNull($handover->acknowledged_at);
        $this->assertEquals('Counted and verified with Bursar.', $handover->notes);
    }

    public function test_school_owner_can_execute_annual_academic_session_rollover()
    {
        // 1. Create a class with published fee structure in current session
        $class = MyClass::create([
            'name'           => 'Class 9-Rollover',
            'class_type_id'  => 1,
            'pipeline_order' => 12,
            'school_id'      => $this->school->id,
        ]);

        $this->actingAs($this->schoolOwner)
             ->post(route('owner.fee_structures.quick_save'), [
                 'my_class_id'      => $class->id,
                 'instalment_count' => 4,
                 'tuition_fee'      => 10000,
                 'development_fee'  => 5000,
                 'admission_fee'    => 2000,
                 'exam_fee'         => 1000,
             ]);

        // 2. View session rollover wizard
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.session_rollover'));

        $response->assertStatus(200);
        $response->assertSee('Annual Academic Session Rollover Wizard');

        // 3. Execute rollover to 2027-2028 with 10% fee adjustment
        $rolloverPayload = [
            'next_session'         => '2027-2028',
            'clone_fee_structures' => 1,
            'fee_increase_percent' => 10,
            'set_as_current'       => 1,
        ];

        $execResponse = $this->actingAs($this->schoolOwner)
                             ->post(route('owner.session_rollover.execute'), $rolloverPayload);

        $execResponse->assertRedirect(route('owner.session_rollover'));
        $execResponse->assertSessionHas('flash_success');

        // Verify school current session is updated
        $this->school->refresh();
        $this->assertEquals('2027-2028', $this->school->current_session);

        // Verify new fee structure created for 2027-2028
        $newStructure = ClassFeeStructure::where('school_id', $this->school->id)
                                         ->where('my_class_id', $class->id)
                                         ->where('year', '2027-2028')
                                         ->where('status', 'published')
                                         ->with('items')
                                         ->first();

        $this->assertNotNull($newStructure);
        $this->assertEquals(4, $newStructure->instalment_count);
    }

    public function test_cbse_standard_3_fold_fee_challan_generates_with_all_copies()
    {
        $class = MyClass::create([
            'name'      => 'Class 6',
            'school_id' => $this->school->id,
        ]);

        $sec = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'school_id'   => $this->school->id,
        ]);

        $student = User::create([
            'name'                 => 'Rohan Verma',
            'email'                => 'rohan_' . rand(1000, 9999) . '@test.com',
            'username'             => 'rohan_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'student',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        $stRecord = StudentRecord::create([
            'user_id'     => $student->id,
            'my_class_id' => $class->id,
            'section_id'  => $sec->id,
            'adm_no'      => 'ADM-CHL-601',
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'session'     => '2026-2027',
        ]);

        // Student can view their own challan
        $response = $this->actingAs($student)
                         ->get(route('fees.challan', ['student_id' => $student->id, 'instalment' => 1]));

        $response->assertStatus(200);
        $response->assertSee('CBSE Standard 3-Fold Fee Challan');
        $response->assertSee('BANK COPY');
        $response->assertSee('SCHOOL COPY');
        $response->assertSee('STUDENT COPY');
        $response->assertSee('ROHAN VERMA');
        $response->assertSee('ADM-CHL-601');

        // Account Manager can view student's challan
        $amResponse = $this->actingAs($this->accountManager)
                           ->get(route('fees.challan', ['student_id' => $student->id, 'instalment' => 1]));
        $amResponse->assertStatus(200);

        // Unauthorized user from another school is blocked
        $otherSchool = School::create([
            'name' => 'Foreign Academy',
            'code' => 'FRG-999',
            'email' => 'other@foreign.test',
        ]);

        $otherStudent = User::create([
            'name'                 => 'Foreign Student',
            'email'                => 'foreign_' . rand(1000, 9999) . '@test.com',
            'username'             => 'foreign_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'student',
            'school_id'            => $otherSchool->id,
            'must_change_password' => false,
        ]);

        $blocked = $this->actingAs($otherStudent)
                        ->get(route('fees.challan', ['student_id' => $student->id, 'instalment' => 1]));
        $blocked->assertStatus(403);
    }

    public function test_school_owner_dashboard_displays_class_wise_defaulter_aging_matrix()
    {
        $class = MyClass::create([
            'name'           => 'Class 9',
            'class_type_id'  => 1,
            'pipeline_order' => 9,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Class-Wise Fee Defaulter Aging &amp; Recovery Matrix', false);
        $response->assertSee('Class 9');
        $response->assertSee('Recovery Rate');
        $response->assertSee('Outstanding Overdue');
    }

    public function test_school_owner_can_assign_class_teacher_to_section()
    {
        $class = MyClass::create([
            'name'           => 'Class 8',
            'class_type_id'  => 1,
            'pipeline_order' => 8,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $teacher = User::create([
            'name'                 => 'Pooja Verma',
            'email'                => 'pooja_' . rand(1000, 9999) . '@streamlined.test',
            'username'             => 'pooja_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'teacher',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        // 1. Visit classes hub and verify teacher appears in the appointment modal
        $classesHub = $this->actingAs($this->schoolOwner)
                           ->get(route('owner.classes'));
        $classesHub->assertStatus(200);
        $classesHub->assertSee('Pooja Verma');

        // 2. Assign teacher to section
        $assignResponse = $this->actingAs($this->schoolOwner)
                               ->post(route('owner.sections.assign_teacher', $section->id), [
                                   'teacher_id' => $teacher->id,
                               ]);

        $assignResponse->assertRedirect();
        $assignResponse->assertSessionHas('flash_success');

        $this->assertEquals($teacher->id, $section->fresh()->teacher_id);

        // 3. Unassign teacher
        $unassignResponse = $this->actingAs($this->schoolOwner)
                                 ->post(route('owner.sections.assign_teacher', $section->id), [
                                     'teacher_id' => null,
                                 ]);

        $unassignResponse->assertRedirect();
        $this->assertNull($section->fresh()->teacher_id);
    }

    public function test_offline_commission_view_displays_dynamic_upi_qr_settlement_box()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.offline_commission'));

        $response->assertStatus(200);
        $response->assertSee('1% Offline Processing Fee Ledger');
        $response->assertSee('lumora.platform@icici');
    }

    public function test_school_owner_menu_includes_bank_and_payout_accounts()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee(route('owner.payment_settings'));
        $response->assertSee('Bank &amp; Payout Accounts', false);
    }

    public function test_school_owner_can_change_password_without_mass_assignment_error()
    {
        $currentPassword = 'password123';
        $newPassword = 'NewSecurePassword2026';

        $response = $this->actingAs($this->schoolOwner)
                         ->put(route('my_account.change_pass'), [
                             'current_password'      => $currentPassword,
                             'password'              => $newPassword,
                             'password_confirmation' => $newPassword,
                         ]);

        $response->assertSessionHas('flash_success');

        $this->schoolOwner->refresh();
        $this->assertTrue(Hash::check($newPassword, $this->schoolOwner->password));
        $this->assertFalse((bool)$this->schoolOwner->must_change_password);
        $this->assertNotNull($this->schoolOwner->remember_token);
    }

    public function test_school_owner_can_view_section_students_desk_with_academics_and_parents()
    {
        $class = MyClass::create([
            'name'           => 'Class 10-A Oversight',
            'class_type_id'  => 1,
            'pipeline_order' => 10,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $studentUser = User::create([
            'name'        => 'Aarav Singhania',
            'username'    => 'aarav_test_' . uniqid(),
            'user_type'   => 'student',
            'gender'      => 'Male',
            'dob'         => '2012-05-15',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        $studentRecord = StudentRecord::create([
            'user_id'         => $studentUser->id,
            'my_class_id'     => $class->id,
            'section_id'      => $section->id,
            'adm_no'          => 'ADM-9901',
            'roll_number'     => '1001',
            'session'         => '2026-2027',
            'father_name'     => 'Rajesh Singhania',
            'father_phone'    => '9876543210',
            'mother_name'     => 'Sunita Singhania',
            'mother_phone'    => '9876543211',
            'school_id'       => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.classes.section_students', $section->id));

        $response->assertStatus(200);
        $response->assertSee('Aarav Singhania');
        $response->assertSee('ADM-9901');
        $response->assertSee('Rajesh Singhania');
        $response->assertSee('9876543210');
        $response->assertSee('Sunita Singhania');
        $response->assertSee('View 360° Dossier');
    }

    public function test_school_owner_can_fetch_section_students_via_ajax()
    {
        $class = MyClass::create([
            'name'           => 'Grade 9 AJAX Class',
            'class_type_id'  => 1,
            'pipeline_order' => 11,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'B',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $studentUser = User::create([
            'name'        => 'Diya Sharma',
            'username'    => 'diya_ajax_' . uniqid(),
            'user_type'   => 'student',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        StudentRecord::create([
            'user_id'         => $studentUser->id,
            'my_class_id'     => $class->id,
            'section_id'      => $section->id,
            'adm_no'          => 'ADM-9902',
            'roll_number'     => '1002',
            'session'         => '2026-2027',
            'father_name'     => 'Vikram Sharma',
            'father_phone'    => '9123456780',
            'mother_name'     => 'Pooja Sharma',
            'school_id'       => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->getJson(route('owner.classes.section_students', $section->id));

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'section' => [
                'id'         => $section->id,
                'name'       => 'B',
                'class_name' => 'Grade 9 AJAX Class',
            ],
        ]);
        $response->assertJsonFragment([
            'name'        => 'Diya Sharma',
            'adm_no'      => 'ADM-9902',
            'father_name' => 'Vikram Sharma',
        ]);
    }

    public function test_school_owner_can_access_student_360_dossier_json()
    {
        $class = MyClass::create([
            'name'           => 'Class 10 Dossier Test',
            'class_type_id'  => 1,
            'pipeline_order' => 12,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $studentUser = User::create([
            'name'        => 'Rohan Verma',
            'username'    => 'rohan_dossier_' . uniqid(),
            'user_type'   => 'student',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        $studentRecord = StudentRecord::create([
            'user_id'         => $studentUser->id,
            'my_class_id'     => $class->id,
            'section_id'      => $section->id,
            'adm_no'          => 'ADM-9903',
            'roll_number'     => '1003',
            'session'         => '2026-2027',
            'father_name'     => 'Suresh Verma',
            'father_phone'    => '9888877777',
            'school_id'       => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->getJson(route('owner.students.dossier', $studentRecord->id));

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'student' => [
                'name'   => 'Rohan Verma',
                'adm_no' => 'ADM-9903',
            ],
            'parents' => [
                'father_name'  => 'Suresh Verma',
                'father_phone' => '9888877777',
            ],
        ]);
    }

    public function test_classes_index_displays_interactive_section_scholars_buttons()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.classes'));

        $response->assertStatus(200);
        $response->assertSee('openSectionScholarsModal');
        $response->assertSee('modalSectionScholars');
        $response->assertSee('modalStudent360');
    }

    public function test_fee_management_renders_class_cards_and_tabs_matching_design()
    {
        $class = MyClass::create([
            'name'           => 'Class 1',
            'class_type_id'  => 1,
            'pipeline_order' => 1,
            'school_id'      => $this->school->id,
        ]);

        Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.fee_structures'));

        $response->assertStatus(200);
        $response->assertSee('Fee Management');
        $response->assertSee('Configure and manage fee structure for each class');
        $response->assertSee('Add Class');
        $response->assertSee('Set Fee Structure');
        $response->assertSee('Fee Components');
        $response->assertSee('Sections &amp; Capacity', false);
        $response->assertSee('Class Fee Summary');
        $response->assertSee('Total Annual Fee (Per Student)');
        $response->assertSee('Save Changes');
        $response->assertSee('Reset');
    }

    public function test_school_owner_can_create_class_from_fee_management_with_auto_redirect()
    {
        $className = 'Nursery ' . uniqid();

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.classes.store'), [
                             'name'           => $className,
                             'sections_count' => 2,
                             'redirect_to'    => 'fee_structures',
                         ]);

        $createdClass = MyClass::where('name', $className)->first();
        $this->assertNotNull($createdClass);
        $this->assertCount(2, $createdClass->sections);

        $response->assertRedirect(route('owner.fee_structures', ['class_id' => $createdClass->id]));
    }

    public function test_school_owner_can_add_custom_fee_component_via_ajax()
    {
        $compName = 'Robotics & STEM Lab ' . uniqid();

        $response = $this->actingAs($this->schoolOwner)
                         ->postJson(route('owner.fee_components.store'), [
                             'name'           => $compName,
                             'default_amount' => 1500,
                             'billing_type'   => 'recurring',
                             'category'       => 'academic',
                         ]);

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'component' => [
                'name'           => $compName,
                'default_amount' => 1500,
            ],
        ]);

        $this->assertDatabaseHas('fee_components', [
            'name'      => $compName,
            'school_id' => $this->school->id,
        ]);
    }

    public function test_published_fee_structure_wires_to_student_portal()
    {
        $class = MyClass::create([
            'name'           => 'Grade 10 Portal Test',
            'class_type_id'  => 1,
            'pipeline_order' => 15,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $studentUser = User::create([
            'name'        => 'Aanya Sen',
            'username'    => 'aanya_fee_' . uniqid(),
            'user_type'   => 'student',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $class->id,
            'section_id'  => $section->id,
            'adm_no'      => 'ADM-1099',
            'session'     => '2026-2027',
            'school_id'   => $this->school->id,
        ]);

        // School Owner publishes fee structure
        $this->actingAs($this->schoolOwner)
             ->post(route('owner.fee_structures.quick_save'), [
                 'my_class_id'      => $class->id,
                 'instalment_count' => 4,
                 'tuition_fee'      => 6000,
                 'lab_fee'          => 1200,
                 'library_fee'      => 400,
                 'sports_fee'       => 400,
                 'transport_fee'    => 1000,
                 'computer_fee'     => 800,
                 'activity_fee'     => 400,
             ]);

        // Student visits fees portal
        $response = $this->actingAs($studentUser)
                         ->get(route('student.fees'));

        $response->assertStatus(200);
        $response->assertSee('Tuition Fees & Financial Standing', false);
        $response->assertSee('Itemized Class Fee Schedule');
        $response->assertSee('Grade 10 Portal Test');
    }

    public function test_published_fee_structure_wires_to_parent_portal()
    {
        $class = MyClass::create([
            'name'           => 'Grade 8 Parent Test',
            'class_type_id'  => 1,
            'pipeline_order' => 16,
            'school_id'      => $this->school->id,
        ]);

        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $parentUser = User::create([
            'name'        => 'Parent Sen',
            'username'    => 'parent_sen_' . uniqid(),
            'user_type'   => 'parent',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        $childUser = User::create([
            'name'        => 'Child Sen',
            'username'    => 'child_sen_' . uniqid(),
            'user_type'   => 'student',
            'school_id'   => $this->school->id,
            'password'    => Hash::make('password123'),
        ]);

        StudentRecord::create([
            'user_id'      => $childUser->id,
            'my_parent_id' => $parentUser->id,
            'my_class_id'  => $class->id,
            'section_id'   => $section->id,
            'adm_no'       => 'ADM-1100',
            'session'      => '2026-2027',
            'school_id'    => $this->school->id,
        ]);

        // School Owner publishes fee structure
        $this->actingAs($this->schoolOwner)
             ->post(route('owner.fee_structures.quick_save'), [
                 'my_class_id'      => $class->id,
                 'instalment_count' => 4,
                 'tuition_fee'      => 7500,
                 'lab_fee'          => 1500,
                 'library_fee'      => 500,
                 'sports_fee'       => 500,
                 'transport_fee'    => 1500,
             ]);

        // Parent visits fees portal
        $response = $this->actingAs($parentUser)
                         ->get(route('parent.fees'));

        $response->assertStatus(200);
        $response->assertSee('Itemized Class Fee Schedule');
    }

    public function test_published_fee_structure_wires_to_accountant_bursar_desk()
    {
        $class = MyClass::create([
            'name'           => 'Grade 7 Bursar Test',
            'class_type_id'  => 1,
            'pipeline_order' => 17,
            'school_id'      => $this->school->id,
        ]);

        Section::create([
            'name'        => 'A',
            'my_class_id' => $class->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        // School Owner publishes fee structure
        $this->actingAs($this->schoolOwner)
             ->post(route('owner.fee_structures.quick_save'), [
                 'my_class_id'      => $class->id,
                 'instalment_count' => 4,
                 'tuition_fee'      => 9000,
                 'lab_fee'          => 2000,
             ]);

        // Accountant visits fee publishing desk
        $accountant = User::create([
            'name'      => 'Bursar Official',
            'username'  => 'bursar_' . uniqid(),
            'user_type' => 'accountant',
            'school_id' => $this->school->id,
            'password'  => Hash::make('password123'),
        ]);

        $response = $this->actingAs($accountant)
                         ->get(route('accountant.fee_publishing'));

        $response->assertStatus(200);
        $response->assertSee('Grade 7 Bursar Test');
        $response->assertSee('Fee Publishing');
    }

    public function test_school_owner_settings_page_does_not_contain_logo_or_favicon_upload_inputs()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('school.settings'));

        $response->assertStatus(200);
        $response->assertSee('Official School Crest');
        $response->assertSee('Application Brand Asset Protection');
        $response->assertDontSee('name="favicon"', false);
        $response->assertDontSee('name="logo"', false);
        $response->assertDontSee('Custom Browser Tab Favicon');
    }

    public function test_school_owner_cannot_upload_or_modify_application_logo_or_favicon()
    {
        Storage::fake('public');

        $favFile = UploadedFile::fake()->image('custom_favicon.png', 64, 64);
        $logoFile = UploadedFile::fake()->image('custom_logo.png', 400, 400);

        // 1. Attempt uploading favicon as school owner must abort 403
        $favResponse = $this->actingAs($this->schoolOwner)
                            ->put(route('school.settings.update'), [
                                'name'            => $this->school->name,
                                'current_session' => '2026-2027',
                                'favicon'         => $favFile,
                            ]);
        $favResponse->assertStatus(403);

        // 2. Attempt uploading logo as school owner must abort 403
        $logoResponse = $this->actingAs($this->schoolOwner)
                             ->put(route('school.settings.update'), [
                                 'name'            => $this->school->name,
                                 'current_session' => '2026-2027',
                                 'logo'            => $logoFile,
                             ]);
        $logoResponse->assertStatus(403);

        // 3. Attempt removing favicon as school owner must abort 403
        $removeFavResponse = $this->actingAs($this->schoolOwner)
                                  ->post(route('school.settings.asset.remove', 'favicon'));
        $removeFavResponse->assertStatus(403);

        // 4. Attempt removing logo as school owner must abort 403
        $removeLogoResponse = $this->actingAs($this->schoolOwner)
                                   ->post(route('school.settings.asset.remove', 'logo'));
        $removeLogoResponse->assertStatus(403);
    }

    public function test_school_owner_can_delete_empty_class()
    {
        $emptyClass = MyClass::create([
            'name'           => 'Grade 12 Science',
            'school_id'      => $this->school->id,
            'pipeline_order' => 12,
        ]);

        Section::create([
            'name'        => 'A',
            'my_class_id' => $emptyClass->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->delete(route('owner.classes.destroy', $emptyClass->id));

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('my_classes', ['id' => $emptyClass->id]);
        $this->assertDatabaseMissing('sections', ['my_class_id' => $emptyClass->id]);
    }

    public function test_school_owner_can_delete_empty_section()
    {
        $testClass = MyClass::create([
            'name'           => 'Grade 11 Commerce',
            'school_id'      => $this->school->id,
            'pipeline_order' => 11,
        ]);

        $emptySection = Section::create([
            'name'        => 'Z',
            'my_class_id' => $testClass->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->delete(route('owner.sections.destroy', $emptySection->id));

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('sections', ['id' => $emptySection->id]);
    }

    public function test_school_owner_cannot_delete_section_with_assigned_students()
    {
        $testClass = MyClass::create([
            'name'           => 'Class 8 Red',
            'school_id'      => $this->school->id,
            'pipeline_order' => 8,
        ]);

        $testSection = Section::create([
            'name'        => 'A',
            'my_class_id' => $testClass->id,
            'active'      => 1,
            'school_id'   => $this->school->id,
        ]);

        $studentUser = User::create([
            'name'                 => 'Assigned Student',
            'email'                => 'assigned_' . rand(1000, 9999) . '@test.com',
            'username'             => 'assigned_' . rand(1000, 9999),
            'password'             => Hash::make('password123'),
            'user_type'            => 'student',
            'school_id'            => $this->school->id,
            'must_change_password' => false,
        ]);

        StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $testClass->id,
            'section_id'  => $testSection->id,
            'adm_no'      => 'ADM-SEC-01',
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'session'     => '2026-2027',
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->delete(route('owner.sections.destroy', $testSection->id));

        $response->assertRedirect();
        $response->assertSessionHas('flash_danger');
        $this->assertDatabaseHas('sections', ['id' => $testSection->id]);
    }

    public function test_classes_and_fee_management_views_render_delete_actions()
    {
        $classesView = $this->actingAs($this->schoolOwner)
                            ->get(route('owner.classes'));
        $classesView->assertStatus(200);
        $classesView->assertSee('confirmDeleteClass');
        $classesView->assertSee('deleteActiveSection');
        $classesView->assertSee('id="deleteClassForm"', false);
        $classesView->assertSee('id="deleteSectionForm"', false);

        $feeView = $this->actingAs($this->schoolOwner)
                        ->get(route('owner.fee_structures'));
        $feeView->assertStatus(200);
        $feeView->assertSee('confirmDeleteClass');
        $feeView->assertSee('confirmDeleteSection');
        $feeView->assertSee('id="standaloneDeleteClassForm"', false);
        $feeView->assertSee('id="standaloneDeleteSectionForm"', false);
    }

    public function test_school_owner_can_initiate_subscription_razorpay_order()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->postJson(route('owner.subscription.initiate_payment'), [
                             'plan'   => 'growth',
                             'months' => 6,
                         ]);

        $response->assertStatus(200);
        $response->assertJson([
            'ok'       => true,
            'plan'     => 'growth',
            'months'   => 6,
            'currency' => 'INR',
        ]);

        $data = $response->json();
        $this->assertNotEmpty($data['order_id']);
        $this->assertGreaterThan(0, $data['amount_paise']);
        $this->assertNotEmpty($data['razorpay_key']);

        $this->assertDatabaseHas('subscription_invoices', [
            'school_id'        => $this->school->id,
            'plan'             => 'growth',
            'status'           => 'pending',
            'payment_method'   => 'razorpay',
            'gateway_order_id' => $data['order_id'],
        ]);
    }

    public function test_school_owner_subscription_payment_verification_and_hidden_50_50_split()
    {
        // 1. Configure Master Razorpay settings with active Co-Founder
        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'               => 'rzp_test_master_key_123',
            'razorpay_key_secret'           => 'test_master_secret_456',
            'has_cofounder'                 => true,
            'cofounder_name'                => 'Executive Co-Founder',
            'cofounder_email'               => 'cofounder@platform.test',
            'cofounder_phone'               => '9876543210',
            'cofounder_razorpay_account_id' => 'acc_test_cofounder_live_789',
        ]);

        // 2. Initiate order
        $initResponse = $this->actingAs($this->schoolOwner)
                             ->postJson(route('owner.subscription.initiate_payment'), [
                                 'plan'   => 'enterprise',
                                 'months' => 12,
                             ]);
        $initResponse->assertStatus(200);
        $orderData = $initResponse->json();

        $orderId = $orderData['order_id'];
        $paymentId = 'pay_test_' . rand(100000, 999999);
        $secret = 'test_master_secret_456';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        // 3. Verify payment as School Owner
        $verifyResponse = $this->actingAs($this->schoolOwner)
                               ->postJson(route('owner.subscription.verify_payment'), [
                                   'order_id'   => $orderId,
                                   'payment_id' => $paymentId,
                                   'signature'  => $signature,
                               ]);

        $verifyResponse->assertStatus(200);
        $verifyResponse->assertJson([
            'ok'             => true,
            'invoice_number' => $orderData['invoice_number'],
            'plan'           => 'Enterprise',
            'payment_method' => 'Razorpay Online Settlement',
        ]);

        // CRITICAL PRIVACY ASSERTION: Zero co-founder or split data visible to School Owner
        $json = $verifyResponse->json();
        $this->assertArrayNotHasKey('cofounder', $json);
        $this->assertArrayNotHasKey('split', $json);
        $this->assertArrayNotHasKey('beneficiary_transfers', $json);
        $verifyResponse->assertDontSeeText('Executive Co-Founder');
        $verifyResponse->assertDontSeeText('acc_test_cofounder_live_789');

        // 4. Verify Invoice marked Paid in Database
        $invoice = SubscriptionInvoice::where('gateway_order_id', $orderId)->firstOrFail();
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals($paymentId, $invoice->gateway_payment_id);

        // 5. Verify School Subscription License Extended
        $this->school->refresh();
        $this->assertEquals('enterprise', $this->school->subscription_plan);
        $this->assertEquals('active', $this->school->subscription_status);
        $this->assertTrue($this->school->subscription_expires_at->isFuture());

        // 6. Verify Hidden 50/50 Split Beneficiary Transfers recorded in Database
        $transfers = BeneficiaryTransfer::where('subscription_invoice_id', $invoice->id)->get();
        $this->assertCount(2, $transfers);

        $swTransfer = $transfers->firstWhere('beneficiary_type', 'software_owner');
        $cfTransfer = $transfers->firstWhere('beneficiary_type', 'cofounder');

        $this->assertNotNull($swTransfer);
        $this->assertNotNull($cfTransfer);

        $expectedSwShare = round((float) $invoice->amount * 0.50, 2);
        $expectedCfShare = round((float) $invoice->amount - $expectedSwShare, 2);

        $this->assertEquals($expectedSwShare, (float) $swTransfer->amount);
        $this->assertEquals($expectedCfShare, (float) $cfTransfer->amount);
        $this->assertEquals('acc_test_cofounder_live_789', $cfTransfer->destination_account_id);
        $this->assertEquals('transferred', $swTransfer->status);
        $this->assertEquals('transferred', $cfTransfer->status);
    }

    public function test_school_owner_subscription_payment_verification_solo_owner_without_split()
    {
        // 1. Configure Master Razorpay settings without Co-Founder
        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'               => 'rzp_test_master_key_solo',
            'razorpay_key_secret'           => 'test_master_secret_solo',
            'has_cofounder'                 => false,
            'cofounder_name'                => null,
            'cofounder_email'               => null,
            'cofounder_phone'               => null,
            'cofounder_razorpay_account_id' => null,
        ]);

        $this->school->update(['subscription_plan' => 'starter']);

        // 2. Initiate order
        $initResponse = $this->actingAs($this->schoolOwner)
                             ->postJson(route('owner.subscription.initiate_payment'), [
                                 'plan'   => 'starter',
                                 'months' => 1,
                             ]);
        $initResponse->assertStatus(200);
        $orderData = $initResponse->json();

        $orderId = $orderData['order_id'];
        $paymentId = 'pay_solo_' . rand(100000, 999999);
        $secret = 'test_master_secret_solo';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        // 3. Verify payment
        $verifyResponse = $this->actingAs($this->schoolOwner)
                               ->postJson(route('owner.subscription.verify_payment'), [
                                   'order_id'   => $orderId,
                                   'payment_id' => $paymentId,
                                   'signature'  => $signature,
                               ]);

        $verifyResponse->assertStatus(200);

        // 4. Verify 100% goes to Software Owner (Solo)
        $invoice = SubscriptionInvoice::where('gateway_order_id', $orderId)->firstOrFail();
        $transfers = BeneficiaryTransfer::where('subscription_invoice_id', $invoice->id)->get();

        $this->assertCount(1, $transfers);
        $transfer = $transfers->first();
        $this->assertEquals('software_owner', $transfer->beneficiary_type);
        $this->assertEquals((float) $invoice->amount, (float) $transfer->amount);
    }

    public function test_school_owner_cannot_degrade_to_lower_subscription_tier()
    {
        // Set school to Enterprise plan
        $this->school->update(['subscription_plan' => 'enterprise']);

        // Attempting to initiate Starter (downgrade) must be rejected
        $response = $this->actingAs($this->schoolOwner)
                         ->postJson(route('owner.subscription.initiate_payment'), [
                             'plan'   => 'starter',
                             'months' => 1,
                         ]);

        $response->assertStatus(422);
        $response->assertJson([
            'ok' => false,
        ]);
        $this->assertStringContainsString('Subscription downgrade is strictly prohibited', $response->json('message'));

        // Attempting to initiate Growth (downgrade) must also be rejected
        $responseGrowth = $this->actingAs($this->schoolOwner)
                               ->postJson(route('owner.subscription.initiate_payment'), [
                                   'plan'   => 'growth',
                                   'months' => 3,
                               ]);

        $responseGrowth->assertStatus(422);

        // Attempting to renew via direct wire transfer with lower plan must redirect with error
        $renewResponse = $this->actingAs($this->schoolOwner)
                              ->post(route('owner.subscription.renew'), [
                                  'plan'           => 'starter',
                                  'months'         => 1,
                                  'payment_method' => 'bank_transfer',
                              ]);

        $renewResponse->assertRedirect();
        $renewResponse->assertSessionHas('flash_danger');
    }

    public function test_school_owner_can_make_consecutive_payments_to_extend_subscription()
    {
        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'     => 'rzp_test_consecutive',
            'razorpay_key_secret' => 'test_secret_consecutive',
            'has_cofounder'       => false,
        ]);

        $initialExpiry = now()->addMonths(1);
        $this->school->update([
            'subscription_plan'       => 'growth',
            'subscription_expires_at' => $initialExpiry,
        ]);

        // === FIRST PAYMENT: 12 Months ===
        $res1 = $this->actingAs($this->schoolOwner)
                     ->postJson(route('owner.subscription.initiate_payment'), [
                         'plan'   => 'growth',
                         'months' => 12,
                     ]);
        $res1->assertStatus(200);
        $order1 = $res1->json();

        $payId1 = 'pay_consec_1_' . rand(1000, 9999);
        $sig1 = hash_hmac('sha256', $order1['order_id'] . '|' . $payId1, 'test_secret_consecutive');

        $verifyRes1 = $this->actingAs($this->schoolOwner)
                           ->postJson(route('owner.subscription.verify_payment'), [
                               'order_id'   => $order1['order_id'],
                               'payment_id' => $payId1,
                               'signature'  => $sig1,
                           ]);
        $verifyRes1->assertStatus(200);

        $this->school->refresh();
        $firstExtendedDate = $this->school->subscription_expires_at;
        $this->assertNotNull($firstExtendedDate);
        // Expiry should now be initialExpiry + 12 months (~13 months from now)
        $this->assertTrue($firstExtendedDate->greaterThan($initialExpiry));

        // === SECOND CONSECUTIVE PAYMENT: 6 More Months ===
        $res2 = $this->actingAs($this->schoolOwner)
                     ->postJson(route('owner.subscription.initiate_payment'), [
                         'plan'   => 'growth',
                         'months' => 6,
                     ]);
        $res2->assertStatus(200);
        $order2 = $res2->json();

        $this->assertNotEquals($order1['order_id'], $order2['order_id']);

        $payId2 = 'pay_consec_2_' . rand(1000, 9999);
        $sig2 = hash_hmac('sha256', $order2['order_id'] . '|' . $payId2, 'test_secret_consecutive');

        $verifyRes2 = $this->actingAs($this->schoolOwner)
                           ->postJson(route('owner.subscription.verify_payment'), [
                               'order_id'   => $order2['order_id'],
                               'payment_id' => $payId2,
                               'signature'  => $sig2,
                           ]);
        $verifyRes2->assertStatus(200);

        $this->school->refresh();
        $secondExtendedDate = $this->school->subscription_expires_at;
        // Expiry should now be further extended by 6 months (~19 months from now)
        $this->assertTrue($secondExtendedDate->greaterThan($firstExtendedDate));

        // Verify both invoices are recorded as paid
        $inv1 = SubscriptionInvoice::where('gateway_order_id', $order1['order_id'])->first();
        $inv2 = SubscriptionInvoice::where('gateway_order_id', $order2['order_id'])->first();
        $this->assertEquals('paid', $inv1->status);
        $this->assertEquals('paid', $inv2->status);
    }

    public function test_school_owner_views_omit_ai_instructional_banners()
    {
        // 1. Subscription View: Single Fixed Plan, No AI Banners
        $subView = $this->actingAs($this->schoolOwner)->get(route('owner.subscription'));
        $subView->assertStatus(200);
        $subView->assertSee('CURRENT PLAN');
        $subView->assertDontSee('Proprietor SaaS License Matrix & SLA Assurance');
        $subView->assertDontSee('Available Subscription Tiers & Scalability');
        $subView->assertDontSee('lumora-user-guide-ribbon', false);

        // 2. Offline Commission View: No AI Banners
        $offView = $this->actingAs($this->schoolOwner)->get(route('owner.offline_commission'));
        $offView->assertStatus(200);
        $offView->assertDontSee('Whenever the Bursar collects student fees offline');
        $offView->assertDontSee('Every offline slip created by Bursar automatically accrues 1%');

        // 3. Payment Settings View: No AI Architecture Banner
        $payView = $this->actingAs($this->schoolOwner)->get(route('owner.payment_settings'));
        $payView->assertStatus(200);
        $payView->assertSee('Direct Fee Settlement &amp; Banking Credentials', false);
        $payView->assertDontSee('Institutional Account Isolation');
        $payView->assertDontSee('without inter-school pooling');
    }

    public function test_school_owner_can_view_settlement_ledger_with_disbursements()
    {
        $myClass = \App\Models\MyClass::create([
            'name'          => 'Class Settlement ' . uniqid(),
            'class_type_id' => 1,
            'school_id'     => $this->school->id,
        ]);
        $section = \App\Models\Section::create([
            'name'        => 'A',
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
        ]);
        $studentUser = User::create([
            'name'      => 'Aarav Scholar',
            'email'     => 'scholar.' . uniqid() . '@example.com',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('secret'),
        ]);
        $studentRecord = \App\Models\StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $myClass->id,
            'section_id'  => $section->id,
            'school_id'   => $this->school->id,
            'adm_no'      => 'ADM-' . rand(1000, 9999),
            'session'     => '2026-2027',
            'year'        => '2026-2027',
        ]);
        $payment = \App\Models\Payment::create([
            'title'       => 'Term Tuition',
            'amount'      => 50000,
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-' . uniqid(),
        ]);
        $pr = \App\Models\PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentUser->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 50000,
            'balance'    => 0,
            'paid'       => true,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-' . uniqid(),
        ]);

        $routeAccId = 'acc_TEST_' . $this->school->id;
        $this->school->update(['razorpay_account_id' => $routeAccId]);
        $orderId = 'order_setl_test_' . uniqid();

        \App\Models\GatewayOrder::create([
            'school_id'                    => $this->school->id,
            'user_id'                      => $studentUser->id,
            'payment_record_id'            => $pr->id,
            'gateway'                      => 'razorpay',
            'order_id'                     => $orderId,
            'payment_id'                   => 'pay_setl_test_' . uniqid(),
            'amount'                       => 50000.00,
            'currency'                     => 'INR',
            'platform_fee'                 => 500.00,
            'school_amount'                => 49500.00,
            'school_razorpay_account_id'   => $routeAccId,
            'status'                       => 'captured',
        ]);

        \App\Models\BeneficiaryTransfer::create([
            'gateway_order_id'       => $orderId,
            'beneficiary_type'       => 'school',
            'amount'                 => 49500.00,
            'currency'               => 'INR',
            'status'                 => 'settled',
            'destination_account_id' => $routeAccId,
            'gateway_transfer_id'    => 'trf_setl_' . uniqid(),
            'settled_at'             => now(),
        ]);

        $response = $this->actingAs($this->schoolOwner)->get(route('owner.payment_settings'));
        $response->assertStatus(200);
        $response->assertSee('Direct Payouts &amp; RBI Settlement Ledger', false);
        $response->assertSee('49,500.00');
        $response->assertSee('Settled (NEFT / RTGS)');
    }

    public function test_school_owner_can_dispatch_whatsapp_defaulter_reminder()
    {
        $myClass = \App\Models\MyClass::firstOrCreate(
            ['school_id' => $this->school->id],
            ['name' => 'Class X ' . uniqid(), 'class_type_id' => 1]
        );
        $section = \App\Models\Section::firstOrCreate(
            ['school_id' => $this->school->id, 'my_class_id' => $myClass->id],
            ['name' => 'A']
        );
        $studentUser = User::create([
            'name'      => 'Aarav Sharma',
            'email'     => 'aarav.' . uniqid() . '@example.com',
            'phone'     => '9876543210',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('password123'),
        ]);

        $studentRecord = \App\Models\StudentRecord::create([
            'user_id'     => $studentUser->id,
            'my_class_id' => $myClass->id,
            'section_id'  => $section->id,
            'school_id'   => $this->school->id,
            'adm_no'      => 'ADM-' . rand(1000, 9999),
            'session'     => '2026-2027',
            'year'        => '2026-2027',
        ]);

        $payment = \App\Models\Payment::create([
            'title'       => 'Term 1 Tuition Fee',
            'amount'      => 25000,
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-' . uniqid(),
        ]);

        $paymentRecord = \App\Models\PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentUser->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 5000,
            'balance'    => 20000,
            'paid'       => false,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-' . uniqid(),
        ]);

        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.defaulters.whatsapp_remind', $paymentRecord->id));

        $response->assertSessionHas('flash_success');
        $this->assertDatabaseHas('credential_audit_logs', [
            'school_id' => $this->school->id,
            'action'    => 'whatsapp_defaulter_reminder_dispatched',
        ]);
    }

    public function test_school_owner_can_batch_dispatch_whatsapp_dunning()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->post(route('owner.defaulters.batch_whatsapp_remind'));

        $response->assertSessionHas('flash_success');
        $this->assertDatabaseHas('credential_audit_logs', [
            'school_id' => $this->school->id,
            'action'    => 'batch_whatsapp_dunning_dispatched',
        ]);
    }

    public function test_school_owner_can_export_financial_csv()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.export_financial_csv'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_school_owner_can_download_institutional_archive()
    {
        $response = $this->actingAs($this->schoolOwner)
                         ->get(route('owner.backup.download'));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/json', $response->headers->get('content-type'));
    }

    public function test_school_owner_payment_settings_validates_security_password_when_provided()
    {
        // 1. Invalid security password fails
        $failResponse = $this->actingAs($this->schoolOwner)
                             ->post(route('owner.payment_settings.update'), [
                                 'bank_name'           => 'HDFC Bank',
                                 'bank_account_number' => '50100492817281',
                                 'bank_ifsc_code'      => 'HDFC0001234',
                                 'bank_account_name'   => 'Greenwood Trust',
                                 'security_password'   => 'wrong_password_attempt',
                             ]);

        $failResponse->assertSessionHasErrors('security_password');

        // 2. Valid security password succeeds
        $successResponse = $this->actingAs($this->schoolOwner)
                                ->post(route('owner.payment_settings.update'), [
                                    'bank_name'           => 'HDFC Bank',
                                    'bank_account_number' => '50100492817281',
                                    'bank_ifsc_code'      => 'HDFC0001234',
                                    'bank_account_name'   => 'Greenwood Trust',
                                    'security_password'   => 'password123',
                                ]);

        $successResponse->assertSessionHas('flash_success');
    }

    /**
     * Hard Production Readiness Test 1:
     * Fresh real school with 0 records renders all Owner pages cleanly with ZERO fabricated placeholder names/numbers.
     */
    public function test_fresh_real_school_renders_all_owner_pages_without_fake_demo_data(): void
    {
        $freshSchool = School::create([
            'name' => 'Green Valley Public School ' . rand(100, 999),
            'slug' => 'green-valley-' . rand(1000, 9999),
            'code' => 'GVPS' . rand(10, 99),
            'email' => 'director@greenvalley.edu',
            'status' => 'active',
            'subscription_plan' => 'starter',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addDays(60),
        ]);

        $freshOwner = User::create([
            'name' => 'Kavita Deshmukh',
            'email' => 'owner.greenvalley.' . rand(1000, 9999) . '@school.test',
            'username' => 'owner_gv_' . rand(1000, 9999),
            'user_type' => 'school_owner',
            'password' => Hash::make('password123'),
            'must_change_password' => false,
            'school_id' => $freshSchool->id,
        ]);

        $this->actingAs($freshOwner);

        // Verify Dashboard + zero fake placeholder names/projects + plan capacity respected
        $dash = $this->get(route('owner.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Official School Email (SMTP)');
        $dash->assertDontSee('Dr. Ananya Iyer');
        $dash->assertDontSee('Rajesh Mehta');
        $dash->assertDontSee('STEM & Robotics Innovation Complex');

        // Verify ALL setup checklist action URLs return 200 (zero 403 broken links!)
        $steps = $dash->viewData('setupSteps');
        $this->assertNotEmpty($steps);
        foreach ($steps as $step) {
            $stepUrl = strtok($step['action_url'], '#');
            $stepRes = $this->get($stepUrl);
            $this->assertEquals(200, $stepRes->getStatusCode(), "Checklist step [{$step['id']}] URL [{$stepUrl}] returned HTTP " . $stepRes->getStatusCode());
        }

        // Verify Faculty empty state shows 0 fake teachers
        $fac = $this->get(route('owner.faculty'));
        $fac->assertStatus(200);
        $fac->assertSee('No teachers onboarded yet');
        $fac->assertDontSee('Sunita Sharma');
        $fac->assertDontSee('Vikram Sen');
        $fac->assertDontSee('Dr. Priya Sharma');

        // Verify Academics shows real 0.00 / 0.0% instead of hardcoded 3.68 / 96.4% / 18
        $acad = $this->get(route('owner.academics'));
        $acad->assertStatus(200);
        $acad->assertSee('0.00');
        $acad->assertSee('No subjects or examination marks recorded yet');
        $acad->assertDontSee('3.68');
        $acad->assertDontSee('96.4%');

        // Verify Campus respects Starter plan cap & shows no fake 18 Rooms / Er. Rajesh Singhal
        $camp = $this->get(route('owner.campus'));
        $camp->assertStatus(200);
        $camp->assertSee($freshSchool->getStudentCapacity() . ' Plan Seats');
        $camp->assertDontSee('18 Rooms');
        $camp->assertDontSee('Er. Rajesh Singhal');

        // Verify Board Dossier uses INR, real verification hash, and zero fake Western names
        $dossier = $this->get(route('owner.export_dossier'));
        $dossier->assertStatus(200);
        $dossier->assertSee('Kavita Deshmukh');
        $dossier->assertSee('Not assigned yet');
        $dossier->assertDontSee('Dr. Vincent Sterling');
        $dossier->assertDontSee('Jeff M.');
        $dossier->assertDontSee('Mrs. Sarah Davis');
        $dossier->assertDontSee('8d93c10a4e7f8b92d6e4b8a1c93f0e74b2a8d1e5');

        // Verify Classes Hub exposes direct Create Class modal and can create a class immediately
        $classesPage = $this->get(route('owner.classes'));
        $classesPage->assertStatus(200);
        $classesPage->assertSee('modalAddNewClass');
        $createCls = $this->post(route('owner.classes.store'), [
            'name' => 'Grade 1 New',
            'sections_count' => 2,
            'redirect_to' => 'classes',
        ]);
        $createCls->assertRedirect(route('owner.classes'));
        $this->assertDatabaseHas('my_classes', [
            'school_id' => $freshSchool->id,
            'name' => 'Grade 1 New',
        ]);

        // Verify EVERY remaining Owner route loads 200 cleanly on a fresh 0-row school
        foreach ([
            'owner.classes',
            'owner.fee_structures',
            'owner.finances',
            'owner.cash_handover',
            'owner.payment_settings',
            'owner.offline_commission',
            'owner.session_rollover',
            'owner.settings',
            'owner.whatsapp_settings',
            'owner.subscription',
            'owner.directives',
            'owner.audit_ledger',
        ] as $routeName) {
            $res = $this->get(route($routeName));
            $this->assertEquals(200, $res->getStatusCode(), "Fresh school route [{$routeName}] failed with HTTP " . $res->getStatusCode());
        }
    }

    /**
     * Hard Production Readiness Test 2:
     * School Owner can configure & test official Email (SMTP + App Password) directly from Owner panel,
     * and onboarding checklist dynamically marks SMTP step complete.
     */
    public function test_school_owner_can_configure_and_test_smtp_email_with_checklist_sync(): void
    {
        Mail::fake();

        $this->actingAs($this->schoolOwner);

        $save = $this->post(route('owner.smtp_settings.update'), [
            'smtp_provider'     => 'zoho',
            'email_enabled'     => '1',
            'smtp_email'        => 'mail@streamlinedacademy.edu',
            'smtp_app_password' => 'zoho-app-secret-9988',
            'smtp_from_name'    => 'Streamlined Academy Office',
        ]);
        $save->assertSessionHas('flash_success');

        $this->school->refresh();
        $this->assertTrue($this->school->isSmtpConfigured());
        $this->assertEquals('mail@streamlinedacademy.edu', $this->school->smtp_email);
        $this->assertEquals('smtp.zoho.in', $this->school->getResolvedSmtpSettings()['host']);
        $this->assertNotEquals('zoho-app-secret-9988', $this->school->getRawOriginal('smtp_app_password'));

        $ping = $this->post(route('owner.smtp_test'), [
            'test_email' => 'owner.verify@streamlinedacademy.edu',
        ]);
        $ping->assertSessionHas('flash_success');

        // Verify onboarding checklist marks smtp step done
        $dash = $this->get(route('owner.dashboard'));
        $steps = collect($dash->viewData('setupSteps'));
        $smtpStep = $steps->firstWhere('id', 'smtp');
        $this->assertNotNull($smtpStep);
        $this->assertTrue($smtpStep['done']);
    }

    /**
     * Hard Production Readiness Test 3:
     * Session Rollover isolates current_session setting strictly to the executing school (never corrupts other schools).
     */
    public function test_session_rollover_current_session_update_is_strictly_tenant_isolated(): void
    {
        $otherSchool = School::create([
            'name' => 'Other Isolated School ' . rand(100, 999),
            'slug' => 'other-iso-' . rand(1000, 9999),
            'code' => 'OIS' . rand(10, 99),
            'current_session' => '2026-2027',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addDays(90),
        ]);

        Setting::withoutGlobalScopes()->updateOrCreate(
            ['type' => 'current_session', 'school_id' => $otherSchool->id],
            ['description' => '2026-2027']
        );
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['type' => 'current_session', 'school_id' => $this->school->id],
            ['description' => '2026-2027']
        );

        $res = $this->actingAs($this->schoolOwner)
            ->post(route('owner.session_rollover.execute'), [
                'next_session' => '2028-2029',
                'clone_fee_structures' => '0',
                'set_as_current' => '1',
            ]);
        $res->assertSessionHas('flash_success');

        $this->assertEquals('2028-2029', $this->school->fresh()->current_session);
        $this->assertEquals('2028-2029', Setting::withoutGlobalScopes()->where('school_id', $this->school->id)->where('type', 'current_session')->value('description'));

        // Verify otherSchool's session setting was NEVER touched
        $this->assertEquals('2026-2027', $otherSchool->fresh()->current_session);
        $this->assertEquals('2026-2027', Setting::withoutGlobalScopes()->where('school_id', $otherSchool->id)->where('type', 'current_session')->value('description'));
    }

    /**
     * Audit Regression Test 1:
     * WhatsApp defaulter reminder resolves real Father-First parent phone and creates/dispatches WhatsAppNotification.
     * Missing/opted-out numbers fail cleanly without using hardcoded fallback phones.
     */
    public function test_whatsapp_defaulter_reminder_dispatches_real_notification_to_parent_phone(): void
    {
        $myClass = MyClass::create([
            'name'          => 'Class WA ' . uniqid(),
            'class_type_id' => 1,
            'school_id'     => $this->school->id,
        ]);
        $section = Section::create([
            'name'        => 'A',
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
        ]);

        $studentWithFather = User::create([
            'name'      => 'Kabir Verma',
            'email'     => 'kabir.' . uniqid() . '@example.com',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('secret'),
        ]);
        StudentRecord::create([
            'user_id'      => $studentWithFather->id,
            'my_class_id'  => $myClass->id,
            'section_id'   => $section->id,
            'school_id'    => $this->school->id,
            'father_name'  => 'Rajiv Verma',
            'father_phone' => '9811223344',
            'adm_no'       => 'ADM-WA-' . rand(100, 999),
            'session'      => '2026-2027',
            'year'         => '2026-2027',
        ]);

        $studentNoPhone = User::create([
            'name'      => 'Unreachable Scholar',
            'email'     => 'nophone.' . uniqid() . '@example.com',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('secret'),
        ]);
        StudentRecord::create([
            'user_id'     => $studentNoPhone->id,
            'my_class_id' => $myClass->id,
            'section_id'  => $section->id,
            'school_id'   => $this->school->id,
            'adm_no'      => 'ADM-NP-' . rand(100, 999),
            'session'     => '2026-2027',
            'year'        => '2026-2027',
        ]);

        $payment = Payment::create([
            'title'       => 'Term Tuition',
            'amount'      => 15000,
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-WA-' . uniqid(),
        ]);

        $prFather = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentWithFather->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 0,
            'balance'    => 15000,
            'paid'       => false,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-WA-1-' . uniqid(),
        ]);

        $prNoPhone = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentNoPhone->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 0,
            'balance'    => 15000,
            'paid'       => false,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-WA-2-' . uniqid(),
        ]);

        // 1. Valid father phone -> dispatches WhatsAppNotification with E.164 normalized father mobile
        $resOk = $this->actingAs($this->schoolOwner)
            ->post(route('owner.defaulters.whatsapp_remind', $prFather->id));
        $resOk->assertSessionHas('flash_success');

        $this->assertDatabaseHas('whatsapp_notifications', [
            'school_id'       => $this->school->id,
            'recipient_phone' => '919811223344',
            'recipient_name'  => 'Rajiv Verma',
            'template_name'   => 'fee_defaulter_reminder',
            'status'          => 'sent',
        ]);

        // 2. Missing phone -> rejected cleanly with flash_danger (never falls back to dummy 9876543210)
        $countBefore = WhatsAppNotification::where('school_id', $this->school->id)->count();
        $resMissing = $this->actingAs($this->schoolOwner)
            ->post(route('owner.defaulters.whatsapp_remind', $prNoPhone->id));
        $resMissing->assertSessionHas('flash_danger');
        $this->assertEquals($countBefore, WhatsAppNotification::where('school_id', $this->school->id)->count());
    }

    /**
     * Audit Regression Test 2:
     * Dashboard Issue Decree modal submits 'message' (not 'description'), directives page displays errors,
     * sendMemo separates principal vs bursar audience, waivePenalty uses ₹, and directives/result gate isolate per school.
     */
    public function test_directives_memo_waiver_and_result_gate_integrity(): void
    {
        $otherSchool = School::create([
            'name'                    => 'Other Gate School ' . rand(100, 999),
            'code'                    => 'OGS-' . rand(100, 999),
            'status'                  => 'active',
            'subscription_plan'       => 'growth',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addDays(30),
        ]);

        // 1. Dashboard modal uses name="message" (matches storeDirective validation)
        $dashView = $this->actingAs($this->schoolOwner)->get(route('owner.dashboard'));
        $dashView->assertStatus(200);
        $dashView->assertSee('name="message"', false);
        $dashView->assertDontSee('id="decree_message_textarea" rows="4" class="form-control" name="description"', false);

        // 2. Validation error on directives renders visibly in directives view
        $failRes = $this->actingAs($this->schoolOwner)
            ->from(route('owner.directives'))
            ->followingRedirects()
            ->post(route('owner.directives.store'), ['title' => 'Missing Body']);
        $failRes->assertStatus(200);
        $failRes->assertSee('Please check the highlighted fields');

        // 3. sendMemo routes bursar memos to 'bursar' and principal memos to 'principal'
        $this->actingAs($this->schoolOwner)->post(route('owner.send_memo'), [
            'recipient' => 'bursar',
            'subject'   => 'Audit Reconciliation',
            'message'   => 'Prepare monthly fee settlement sheet.',
        ])->assertSessionHas('flash_success');

        $this->assertDatabaseHas('principal_announcements', [
            'school_id' => $this->school->id,
            'audience'  => 'bursar',
        ]);

        // 4. Cross-tenant directive toggle must 404
        $otherDirective = PrincipalAnnouncement::create([
            'school_id' => $otherSchool->id,
            'author_id' => $this->schoolOwner->id,
            'author_name' => 'Other Owner',
            'title'     => 'Other Campus Directive',
            'message'   => 'Isolated content.',
            'audience'  => 'all',
            'priority'  => 'normal',
            'is_active' => true,
        ]);
        $this->actingAs($this->schoolOwner)
            ->post(route('owner.directives.toggle', $otherDirective->id))
            ->assertStatus(404);

        // 5. toggleResultGate isolates per school_id
        TermResultRelease::create([
            'school_id'   => $otherSchool->id,
            'session'     => '2026-2027',
            'term'        => 1,
            'exam_name'   => 'Term 1',
            'is_released' => false,
        ]);
        $this->actingAs($this->schoolOwner)
            ->post(route('owner.toggle_result_gate'))
            ->assertSessionHas('flash_success');
        $this->assertFalse((bool) TermResultRelease::withoutGlobalScopes()->where('school_id', $otherSchool->id)->first()->is_released);
        $this->assertDatabaseHas('term_result_releases', [
            'school_id' => $this->school->id,
            'session'   => '2026-2027',
        ]);

        // 6. waivePenalty uses ₹ instead of $
        $myClass = MyClass::create(['name' => 'Fee Class ' . uniqid(), 'class_type_id' => 1, 'school_id' => $this->school->id]);
        $student = User::create([
            'name'      => 'Waiver Scholar',
            'email'     => 'waive.' . uniqid() . '@example.com',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('secret'),
        ]);
        $payment = Payment::create([
            'title'       => 'Fee',
            'amount'      => 1000,
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-W-' . uniqid(),
        ]);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 0,
            'balance'    => 1000,
            'paid'       => false,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-W-' . uniqid(),
        ]);
        $waiveRes = $this->actingAs($this->schoolOwner)->post(route('owner.defaulters.waive_penalty', $pr->id));
        $waiveMsg = session('flash_success');
        $this->assertStringContainsString('₹', $waiveMsg);
        $this->assertStringNotContainsString('$', $waiveMsg);
    }

    /**
     * Audit Regression Test 3:
     * Bank wire transfer renewals require a valid UTR, remain 'pending' without upgrading the school plan,
     * and activate only when Software Owner marks the invoice paid.
     */
    public function test_wire_transfer_subscription_requires_utr_and_software_owner_approval(): void
    {
        $this->school->update([
            'subscription_plan'   => 'growth',
            'subscription_status' => 'active',
        ]);

        // 1. Blank UTR rejected
        $missingUtr = $this->actingAs($this->schoolOwner)
            ->from(route('owner.subscription'))
            ->post(route('owner.subscription.renew'), [
                'plan'            => 'enterprise',
                'months'          => 12,
                'payment_method'  => 'bank_transfer',
                'transaction_ref' => '',
            ]);
        $missingUtr->assertSessionHasErrors('transaction_ref');

        // 2. Valid UTR creates 'pending' invoice without upgrading plan
        $wireRes = $this->actingAs($this->schoolOwner)
            ->post(route('owner.subscription.renew'), [
                'plan'            => 'enterprise',
                'months'          => 12,
                'payment_method'  => 'bank_transfer',
                'transaction_ref' => 'HDFC-NEFT-99887766',
            ]);
        $wireRes->assertRedirect(route('owner.subscription'));
        $wireRes->assertSessionHas('flash_success');

        $invoice = SubscriptionInvoice::where('school_id', $this->school->id)
            ->where('transaction_ref', 'HDFC-NEFT-99887766')
            ->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('pending', $invoice->status);
        $this->assertEquals('growth', $this->school->fresh()->subscription_plan);

        // 3. Software Owner marks invoice paid -> upgrades school plan & activates
        $softwareOwner = User::create([
            'name'      => 'Platform CEO',
            'email'     => 'ceo.' . uniqid() . '@lumora.test',
            'user_type' => 'software_owner',
            'password'  => Hash::make('secret'),
        ]);
        $this->actingAs($softwareOwner)
            ->post(route('software_owner.subscriptions.paid', $invoice->id))
            ->assertSessionHas('flash_success');

        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('enterprise', $this->school->fresh()->subscription_plan);
    }

    /**
     * Audit Regression Test 4:
     * 1% offline commission settlement requires valid UTR on both web & API routes,
     * and Owner views contain zero forbidden Account Manager links or indigo/gradient slop tokens.
     */
    public function test_offline_commission_requires_utr_and_owner_views_pass_ui_and_route_audit(): void
    {
        $myClass = MyClass::create(['name' => 'Comm Class ' . uniqid(), 'class_type_id' => 1, 'school_id' => $this->school->id]);
        $section = Section::create(['name' => 'A', 'my_class_id' => $myClass->id, 'school_id' => $this->school->id]);
        $student = User::create([
            'name'      => 'Comm Scholar',
            'email'     => 'comm.' . uniqid() . '@example.com',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => Hash::make('secret'),
        ]);
        $payment = Payment::create([
            'title'       => 'Fee',
            'amount'      => 10000,
            'my_class_id' => $myClass->id,
            'school_id'   => $this->school->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-COM-' . uniqid(),
        ]);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'school_id'  => $this->school->id,
            'amt_paid'   => 10000,
            'balance'    => 0,
            'paid'       => true,
            'year'       => '2026-2027',
            'ref_no'     => 'REC-COM-' . uniqid(),
        ]);
        Receipt::create([
            'receipt_no'     => 'RCP-COM-' . uniqid(),
            'pr_id'          => $pr->id,
            'year'           => '2026-2027',
            'amt_paid'       => 10000,
            'balance'        => 0,
            'school_id'      => $this->school->id,
            'payment_method' => 'cash',
        ]);

        $billing = app(OfflineFeeBillingService::class);
        $invoice = $billing->generateMonthlyInvoice($this->school->id, now()->format('Y-m'));

        // Blank UTR fails web + API
        $this->actingAs($this->schoolOwner)
            ->post(route('owner.offline_commission.settle', $invoice->id), ['payment_method' => 'upi', 'transaction_ref' => ''])
            ->assertSessionHasErrors('transaction_ref');

        $this->actingAs($this->schoolOwner, 'api')
            ->postJson("/api/v1/school-owner/offline-commission/{$invoice->id}/settle", ['payment_method' => 'upi', 'transaction_ref' => ''])
            ->assertStatus(422);

        $this->assertEquals('pending', $invoice->fresh()->status);

        // Owner views render 200 without indigo/gradient slop or 403 account_manager links
        foreach ([
            route('owner.fee_structures'),
            route('owner.classes.section_students', $section->id),
            route('owner.faculty'),
            route('owner.subscription'),
            route('owner.offline_commission'),
            route('owner.directives'),
        ] as $url) {
            $res = $this->actingAs($this->schoolOwner)->get($url);
            $res->assertStatus(200);
            $res->assertDontSee('#4F46E5', false);
            $res->assertDontSee('#EDE9FE', false);
            $res->assertDontSee('linear-gradient', false);
            $res->assertDontSee('account-manager/student-management', false);
        }
    }
}
