<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalHonor;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class CrossPanelCodebaseFixesRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        TenantContext::clearOverride();
        Session::forget('lumora_active_school_id');
        Qs::clearSettingsCache();
        parent::tearDown();
    }

    public function test_tenant_context_session_switch_disables_platform_mode(): void
    {
        $schoolA = School::create(['name' => 'Alpha Academy', 'slug' => 'alpha-' . uniqid(), 'status' => 'active']);
        $owner = User::create([
            'name' => 'Platform Owner',
            'email' => 'sw_owner_ctx_' . uniqid() . '@platform.test',
            'user_type' => 'software_owner',
            'password' => bcrypt('password'),
            'school_id' => null,
            'status' => 'active',
        ]);

        $this->actingAs($owner);
        $this->assertTrue(TenantContext::isPlatformMode());
        $this->assertNull(TenantContext::getSchoolId());

        TenantContext::setSchoolId($schoolA->id);
        $this->assertFalse(TenantContext::isPlatformMode());
        $this->assertEquals($schoolA->id, TenantContext::getSchoolId());

        // Simulate next request: clear in-memory override, keep active session key in started session store
        TenantContext::clearOverride();
        Session::start();
        Session::put('lumora_active_school_id', $schoolA->id);
        $this->assertFalse(TenantContext::isPlatformMode());
        $this->assertEquals($schoolA->id, TenantContext::getSchoolId());
    }

    public function test_principal_syllabus_crud_and_teacher_unit_bounds(): void
    {
        $school = School::create(['name' => 'Syllabus School', 'slug' => 'syl-' . uniqid(), 'status' => 'active']);
        $principal = User::create([
            'name' => 'Principal Syllabus',
            'email' => 'prin_syl_' . uniqid() . '@school.test',
            'user_type' => 'admin',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $teacher = User::create([
            'name' => 'Teacher Syllabus',
            'email' => 'tch_syl_' . uniqid() . '@school.test',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $ct = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $class = MyClass::create(['name' => 'Grade 8', 'class_type_id' => $ct->id, 'school_id' => $school->id]);
        $subject = Subject::create([
            'name' => 'Physics',
            'slug' => 'phy-' . uniqid(),
            'my_class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'school_id' => $school->id,
        ]);

        TenantContext::setSchoolId($school->id);
        $this->actingAs($principal);

        $storeResp = $this->post(route('principal.academics.syllabus.store'), [
            'my_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'term' => 'Term 1',
            'total_units' => 12,
            'completed_units' => 3,
            'principal_feedback' => 'Cover kinematics first.',
        ]);
        $storeResp->assertSessionHas('flash_success');

        $tracker = SyllabusTracker::where('school_id', $school->id)->where('subject_id', $subject->id)->first();
        $this->assertNotNull($tracker);
        $this->assertEquals(25, $tracker->completion_percent);

        // Teacher cannot submit completed_units > total_units
        $this->actingAs($teacher);
        $badProgress = $this->post(route('teacher.planner.progress'), [
            'tracker_id' => $tracker->id,
            'completed_units' => 13,
        ]);
        $badProgress->assertSessionHasErrors('completed_units');

        $goodProgress = $this->post(route('teacher.planner.progress'), [
            'tracker_id' => $tracker->id,
            'completed_units' => 12,
        ]);
        $goodProgress->assertSessionHas('flash_success');
        $this->assertEquals('completed', $tracker->fresh()->status);

        // Principal destroys syllabus plan
        $this->actingAs($principal);
        $delResp = $this->delete(route('principal.academics.syllabus.destroy', $tracker->id));
        $delResp->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('syllabus_trackers', ['id' => $tracker->id]);
    }

    public function test_accountant_defaulters_isolation_and_concession_balance_sync(): void
    {
        $schoolA = School::create(['name' => 'School A', 'slug' => 'scha-' . uniqid(), 'status' => 'active']);
        $schoolB = School::create(['name' => 'School B', 'slug' => 'schb-' . uniqid(), 'status' => 'active']);
        $ct = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $classA = MyClass::create(['name' => 'Class A1', 'class_type_id' => $ct->id, 'school_id' => $schoolA->id]);
        $classB = MyClass::create(['name' => 'Class B1', 'class_type_id' => $ct->id, 'school_id' => $schoolB->id]);
        $secA = Section::create(['name' => 'A', 'my_class_id' => $classA->id, 'active' => 1, 'school_id' => $schoolA->id]);
        $secB = Section::create(['name' => 'B', 'my_class_id' => $classB->id, 'active' => 1, 'school_id' => $schoolB->id]);

        $accountantA = User::create([
            'name' => 'Acc A',
            'email' => 'acca_' . uniqid() . '@a.test',
            'user_type' => 'accountant',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
            'status' => 'active',
        ]);
        $principalA = User::create([
            'name' => 'Prin A',
            'email' => 'prina_' . uniqid() . '@a.test',
            'user_type' => 'admin',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
            'status' => 'active',
        ]);
        $studentA = User::create([
            'name' => 'Defaulter Alpha Unique',
            'email' => 'stua_' . uniqid() . '@a.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
            'status' => 'active',
        ]);
        $studentB = User::create([
            'name' => 'Defaulter Beta Secret',
            'email' => 'stub_' . uniqid() . '@b.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $schoolB->id,
            'status' => 'active',
        ]);

        TenantContext::setSchoolId($schoolA->id);
        $sessionA = Qs::getCurrentSession();

        StudentRecord::create([
            'user_id' => $studentA->id,
            'my_class_id' => $classA->id,
            'section_id' => $secA->id,
            'adm_no' => 'ADM-A-' . uniqid(),
            'session' => $sessionA,
            'school_id' => $schoolA->id,
        ]);

        $payA = Payment::create([
            'title' => 'Tuition A',
            'amount' => 1000,
            'ref_no' => 'PAYA-' . uniqid(),
            'my_class_id' => $classA->id,
            'fee_head' => 'tuition',
            'year' => $sessionA,
            'school_id' => $schoolA->id,
        ]);

        $prA = PaymentRecord::create([
            'student_id' => $studentA->id,
            'payment_id' => $payA->id,
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => 0,
            'year' => $sessionA,
            'ref_no' => 'PRA-' . uniqid(),
            'school_id' => $schoolA->id,
            'concession_amount' => 250,
            'concession_status' => 'pending_approval',
        ]);

        TenantContext::setSchoolId($schoolB->id);
        $sessionB = Qs::getCurrentSession();

        StudentRecord::create([
            'user_id' => $studentB->id,
            'my_class_id' => $classB->id,
            'section_id' => $secB->id,
            'adm_no' => 'ADM-B-' . uniqid(),
            'session' => $sessionB,
            'school_id' => $schoolB->id,
        ]);

        $payB = Payment::create([
            'title' => 'Tuition B',
            'amount' => 1000,
            'ref_no' => 'PAYB-' . uniqid(),
            'my_class_id' => $classB->id,
            'fee_head' => 'tuition',
            'year' => $sessionB,
            'school_id' => $schoolB->id,
        ]);

        PaymentRecord::create([
            'student_id' => $studentB->id,
            'payment_id' => $payB->id,
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => 0,
            'year' => $sessionB,
            'ref_no' => 'PRB-' . uniqid(),
            'school_id' => $schoolB->id,
        ]);

        TenantContext::setSchoolId($schoolA->id);
        $this->actingAs($accountantA);
        $resp = $this->get(route('accountant.defaulters'));
        $resp->assertStatus(200);
        $resp->assertSee('Defaulter Alpha Unique');
        $resp->assertDontSee('Defaulter Beta Secret');

        // Principal approves pending_approval concession and recalculates balance
        $this->actingAs($principalA);
        $appr = $this->post(route('principal.approvals.concession', $prA->id), [
            'action' => 'approve',
            'remarks' => 'Verified scholarship',
        ]);
        $appr->assertSessionHas('flash_success');
        $prA->refresh();
        $this->assertEquals('approved', $prA->concession_status);
        $this->assertEquals(750.0, (float) $prA->balance);
    }

    public function test_parent_ownership_student_isolation_and_zero_assignments_safety(): void
    {
        $school = School::create(['name' => 'Isolation School', 'slug' => 'iso-' . uniqid(), 'status' => 'active']);
        $ct = ClassType::firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $class = MyClass::create(['name' => 'Class 6', 'class_type_id' => $ct->id, 'school_id' => $school->id]);
        $sec = Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1, 'school_id' => $school->id]);

        $parent = User::create([
            'name' => 'Parent One',
            'email' => 'par1_' . uniqid() . '@school.test',
            'user_type' => 'parent',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $ownChild = User::create([
            'name' => 'Own Child',
            'email' => 'child1_' . uniqid() . '@school.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $otherChild = User::create([
            'name' => 'Other Child',
            'email' => 'child2_' . uniqid() . '@school.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);

        $ownSr = StudentRecord::create([
            'user_id' => $ownChild->id,
            'my_parent_id' => $parent->id,
            'my_class_id' => $class->id,
            'section_id' => $sec->id,
            'adm_no' => 'OWN-' . uniqid(),
            'session' => Qs::getCurrentSession(),
            'school_id' => $school->id,
        ]);
        $otherSr = StudentRecord::create([
            'user_id' => $otherChild->id,
            'my_parent_id' => null,
            'my_class_id' => $class->id,
            'section_id' => $sec->id,
            'adm_no' => 'OTH-' . uniqid(),
            'session' => Qs::getCurrentSession(),
            'school_id' => $school->id,
        ]);

        PrincipalHonor::create([
            'school_id' => $school->id,
            'student_id' => $otherChild->id,
            'student_name' => $otherChild->name,
            'class_name' => $class->name,
            'awarded_by' => 1,
            'title' => 'SECRET_OTHER_HONOR_XYZ',
            'category' => 'academic',
            'term' => 'Term 1',
            'session' => Qs::getCurrentSession(),
            'citation' => 'Private honor',
        ]);
        StudentDisciplinaryRecord::create([
            'school_id' => $school->id,
            'student_id' => $otherSr->id,
            'issued_by' => 1,
            'offense_title' => 'SECRET_OTHER_OFFENSE_XYZ',
            'description' => 'Private infraction',
            'severity' => 'minor',
            'incident_date' => now()->toDateString(),
            'fine_amount' => 0,
            'fine_status' => 'none',
        ]);

        TenantContext::setSchoolId($school->id);
        $this->actingAs($parent);

        $excuseResp = $this->post(route('parent.attendance.excuse'), [
            'student_id' => $otherChild->id,
            'excuse_date' => now()->toDateString(),
            'reason' => 'Medical',
            'remarks' => 'Attempt cross-child excuse',
        ]);
        $excuseResp->assertStatus(403);

        $hwResp = $this->post(route('parent.homework.complete', 1), [
            'student_id' => $otherChild->id,
        ]);
        $hwResp->assertStatus(403);

        $this->actingAs($ownChild);
        $reportsResp = $this->get(route('student.reports'));
        $reportsResp->assertStatus(200);
        $reportsResp->assertDontSee('SECRET_OTHER_HONOR_XYZ');
        $reportsResp->assertDontSee('SECRET_OTHER_OFFENSE_XYZ');

        // Empty assignments collection must render 0% instead of DivisionByZeroError
        $assignView = view('pages.student.assignments', ['assignments' => []])->render();
        $this->assertStringContainsString('0%', $assignView);
    }

    public function test_inactive_user_blocked_at_login(): void
    {
        $school = School::create(['name' => 'Auth School', 'slug' => 'auth-' . uniqid(), 'status' => 'active']);
        $email = 'inactive_' . uniqid() . '@school.test';
        User::create([
            'name' => 'Suspended Staff',
            'email' => $email,
            'username' => 'susp_' . uniqid(),
            'user_type' => 'teacher',
            'password' => bcrypt('secret123'),
            'school_id' => $school->id,
            'status' => 'inactive',
        ]);

        $loginResp = $this->post('/login', [
            'identity' => $email,
            'password' => 'secret123',
        ]);
        $this->assertGuest();
        $loginResp->assertSessionHasErrors('identity');

        // Also blocked at API login endpoint
        $apiResp = $this->postJson('/api/v1/auth/login', [
            'login' => $email,
            'password' => 'secret123',
        ]);
        $apiResp->assertStatus(401);
    }

    public function test_teacher_planner_lifecycle_and_software_owner_settings_save(): void
    {
        $school = School::create(['name' => 'Plan School', 'slug' => 'plan-' . uniqid(), 'status' => 'active']);
        $swOwner = User::create([
            'name' => 'SW Owner',
            'email' => 'sw_set_' . uniqid() . '@platform.test',
            'user_type' => 'software_owner',
            'password' => bcrypt('password'),
            'school_id' => null,
            'status' => 'active',
        ]);

        // Software owner settings view routes form action to software_owner.settings.update and saves cleanly
        $this->actingAs($swOwner);
        $settingsPage = $this->get(route('software_owner.settings'));
        $settingsPage->assertStatus(200);
        $settingsPage->assertSee(route('software_owner.settings.update'), false);

        $saveSettings = $this->put(route('software_owner.settings.update'), [
            'system_name' => 'Lumora SaaS',
            'current_session' => '2026-2027',
            'address' => 'Delhi Campus',
            'lock_exam' => '0',
        ]);
        $saveSettings->assertSessionHas('flash_success');

        // Teacher planner CRUD (create, status update, delete, cross-teacher blocked)
        $teacher1 = User::create([
            'name' => 'Teacher One',
            'email' => 't1_' . uniqid() . '@plan.test',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $teacher2 = User::create([
            'name' => 'Teacher Two',
            'email' => 't2_' . uniqid() . '@plan.test',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
            'status' => 'active',
        ]);

        TenantContext::setSchoolId($school->id);
        $this->actingAs($teacher1);
        $addResp = $this->post(route('teacher.planner.add'), [
            'week' => 'Week 1',
            'unit' => 'Atoms & Molecules',
            'subject' => 'Chemistry',
            'objectives' => 'Understand atomic structure.',
        ]);
        $addResp->assertSessionHas('flash_success');

        $plan = \App\Models\TeacherLessonPlan::where('teacher_id', $teacher1->id)->latest('id')->first();
        $this->assertNotNull($plan);
        $this->assertEquals('Planned', $plan->status);

        $statusResp = $this->post(route('teacher.planner.status', $plan->id), ['status' => 'Completed']);
        $statusResp->assertSessionHas('flash_success');
        $this->assertEquals('Completed', $plan->fresh()->status);

        // Cross-teacher cannot mutate or delete teacher1's plan
        $this->actingAs($teacher2);
        $this->post(route('teacher.planner.status', $plan->id), ['status' => 'Planned'])->assertStatus(404);
        $this->delete(route('teacher.planner.destroy', $plan->id))->assertStatus(404);

        $this->actingAs($teacher1);
        $this->delete(route('teacher.planner.destroy', $plan->id))->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('teacher_lesson_plans', ['id' => $plan->id]);
    }

    public function test_api_payment_verify_blocks_forged_sig_and_idor_and_nursery_intake_no_hardcoded_pass(): void
    {
        $schoolA = School::create(['name' => 'Api School A', 'slug' => 'apia-' . uniqid(), 'status' => 'active']);
        $schoolB = School::create(['name' => 'Api School B', 'slug' => 'apib-' . uniqid(), 'status' => 'active']);
        $ct = ClassType::firstOrCreate(['name' => 'Nursery', 'code' => 'N']);
        $classA = MyClass::create(['name' => 'Nursery A', 'class_type_id' => $ct->id, 'school_id' => $schoolA->id]);
        $secA = Section::create(['name' => 'A', 'my_class_id' => $classA->id, 'active' => 1, 'school_id' => $schoolA->id]);
        $classB = MyClass::create(['name' => 'Nursery B', 'class_type_id' => $ct->id, 'school_id' => $schoolB->id]);
        $secB = Section::create(['name' => 'B', 'my_class_id' => $classB->id, 'active' => 1, 'school_id' => $schoolB->id]);

        $studentA = User::create([
            'name' => 'Student Pay A',
            'email' => 'spaya_' . uniqid() . '@a.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
        ]);
        $attacker = User::create([
            'name' => 'Other Student',
            'email' => 'att_' . uniqid() . '@a.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
        ]);
        $accMgrA = User::create([
            'name' => 'Mgr A',
            'email' => 'mgra_' . uniqid() . '@a.test',
            'user_type' => 'account_manager',
            'password' => bcrypt('password'),
            'school_id' => $schoolA->id,
        ]);

        TenantContext::setSchoolId($schoolA->id);
        $payment = Payment::create([
            'title' => 'Tuition Fee',
            'amount' => 1500,
            'my_class_id' => $classA->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-' . uniqid(),
            'school_id' => $schoolA->id,
        ]);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $studentA->id,
            'amt_paid' => 0,
            'balance' => 1500,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => $schoolA->id,
        ]);
        $order = \App\Models\GatewayOrder::create([
            'school_id' => $schoolA->id,
            'payment_record_id' => $pr->id,
            'user_id' => $studentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_sec_' . uniqid(),
            'amount' => 1500,
            'currency' => 'INR',
            'status' => 'created',
        ]);

        // Cross-student IDOR blocked
        $this->actingAs($attacker, 'api')
            ->postJson('/api/v1/payments/verify', [
                'order_id' => $order->order_id,
                'payment_id' => 'pay_fake_123',
                'signature' => 'valid_mock_signature',
            ])
            ->assertStatus(403);

        // Forged signature from real student rejected
        $this->actingAs($studentA, 'api')
            ->postJson('/api/v1/payments/verify', [
                'order_id' => $order->order_id,
                'payment_id' => 'pay_fake_123',
                'signature' => 'arbitrary_forged_sig',
            ])
            ->assertStatus(403);

        // Nursery API rejects cross-school class/section and does not use password123
        $this->actingAs($accMgrA, 'api')
            ->postJson('/api/v1/account-manager/nursery-intake', [
                'name' => 'Cross Tenant Kid',
                'dob' => '2021-04-10',
                'gender' => 'Female',
                'my_class_id' => $classB->id,
                'section_id' => $secB->id,
                'parent_name' => 'Parent Name',
                'parent_phone' => '9876543219',
            ])
            ->assertStatus(422);

        $okIntake = $this->actingAs($accMgrA, 'api')
            ->postJson('/api/v1/account-manager/nursery-intake', [
                'name' => 'Valid Nursery Kid',
                'dob' => '2021-04-10',
                'gender' => 'Female',
                'my_class_id' => $classA->id,
                'section_id' => $secA->id,
                'parent_name' => 'Parent Valid',
                'parent_phone' => '9876543298',
            ]);
        $okIntake->assertStatus(200);
        $createdKidId = $okIntake->json('data.student.id');
        $createdKid = User::findOrFail($createdKidId);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('password123', $createdKid->password));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('10042021', $createdKid->password));
    }

    public function test_encrypted_gateway_secrets_unified_pricing_and_subscription_gate(): void
    {
        // 1. Master Razorpay secrets stored encrypted at rest & decrypted cleanly
        \App\Services\GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id' => 'rzp_test_enc_check',
            'razorpay_key_secret' => 'super_secret_rzp_val',
            'razorpay_webhook_secret' => 'whsec_secret_val',
        ]);
        $rawKeySecret = \App\Models\Setting::withoutGlobalScopes()
            ->whereNull('school_id')
            ->where('type', 'razorpay_key_secret')
            ->value('description');
        $this->assertNotEquals('super_secret_rzp_val', $rawKeySecret);
        $loaded = \App\Services\GatewayPaymentService::getMasterConfig();
        $this->assertEquals('super_secret_rzp_val', $loaded['key_secret']);
        $this->assertEquals('whsec_secret_val', $loaded['webhook_secret']);

        // 2. Unified subscription catalog prices shown in School Subscription portal (no 1499 drift)
        $school = School::create([
            'name' => 'Gated School',
            'slug' => 'gated-' . uniqid(),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);
        $owner = User::create([
            'name' => 'Gated Owner',
            'email' => 'gown_' . uniqid() . '@gated.test',
            'user_type' => 'school_owner',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
        ]);
        $student = User::create([
            'name' => 'Gated Student',
            'email' => 'gstu_' . uniqid() . '@gated.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
        ]);

        TenantContext::setSchoolId($school->id);
        $this->actingAs($owner);
        $subPage = $this->get(route('school.subscription'));
        $subPage->assertStatus(200);
        $subPage->assertSee('₹2,499');
        $subPage->assertDontSee('₹1,499');

        // 3. Suspended school gates operational portals but lets School Owner reach owner.subscription
        $school->update(['subscription_status' => 'suspended']);
        $this->actingAs($owner);
        $this->get(route('owner.dashboard'))->assertRedirect(route('owner.subscription'));
        $this->get(route('owner.subscription'))->assertStatus(200);

        $this->actingAs($student);
        $this->get(route('student.dashboard'))->assertStatus(402);
    }
}
