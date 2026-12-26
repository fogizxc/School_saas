<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Jobs\GenerateMonthlyCommissionInvoicesJob;
use App\Models\ClassType;
use App\Models\CredentialDispatch;
use App\Models\Exam;
use App\Models\GatewayOrder;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StaffSalaryStructure;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SubscriptionInvoice;
use App\Models\TeacherAttendance;
use App\Models\TimeSlot;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\Models\UserType;
use App\Models\WhatsAppNotification;
use App\Services\AutoPromotionService;
use App\Services\GatewayPaymentService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use App\Services\TwoFactorAuthService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComprehensiveProductionHardeningRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected ClassType $classType;
    protected MyClass $classA;
    protected MyClass $classANext;
    protected Section $sectionA;
    protected Section $sectionANext;
    protected User $ownerA;
    protected User $principalA;
    protected User $accountManagerA;
    protected User $accountManagerB;
    protected User $accountantA;
    protected User $teacherA;
    protected User $teacherFree;
    protected User $parentA;
    protected User $studentA1;
    protected StudentRecord $srA1;

    protected function setUp(): void
    {
        parent::setUp();
        Qs::clearSettingsCache();

        $this->schoolA = School::create([
            'name' => 'Takshashila Academy A',
            'slug' => 'takshashila-a-' . Str::random(5),
            'code' => 'TSA-' . strtoupper(Str::random(4)),
            'email' => 'office-a@takshashila.test',
            'phone' => '9810011223',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session' => '2026-2027',
            'razorpay_account_id' => 'acc_testSchoolA',
        ]);

        $this->schoolB = School::create([
            'name' => 'Nalanda Vidyalaya B',
            'slug' => 'nalanda-b-' . Str::random(5),
            'code' => 'NVB-' . strtoupper(Str::random(4)),
            'email' => 'office-b@nalanda.test',
            'phone' => '9810099887',
            'status' => 'active',
            'subscription_plan' => 'starter',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonth(),
            'current_session' => '2026-2027',
        ]);

        TenantContext::setSchool($this->schoolA);
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $this->schoolA->id, 'type' => 'current_session'],
            ['description' => '2026-2027']
        );
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $this->schoolA->id, 'type' => 'lock_exam'],
            ['description' => '0']
        );

        $this->classType = ClassType::firstOrCreate(['name' => 'HardeningSec', 'code' => 'HSEC']);
        $this->classA = MyClass::create(['name' => 'Class 8 Omega', 'class_type_id' => $this->classType->id, 'school_id' => $this->schoolA->id]);
        $this->classANext = MyClass::create(['name' => 'Class 9 Omega', 'class_type_id' => $this->classType->id, 'school_id' => $this->schoolA->id]);
        $this->sectionA = Section::create(['name' => 'Alpha', 'my_class_id' => $this->classA->id, 'school_id' => $this->schoolA->id, 'active' => 1]);
        $this->sectionANext = Section::create(['name' => 'Alpha', 'my_class_id' => $this->classANext->id, 'school_id' => $this->schoolA->id, 'active' => 1]);

        $mkUser = function (string $role, int $schoolId, string $prefix = 'u') {
            return User::create([
                'name' => ucfirst($prefix) . ' ' . Str::random(5),
                'username' => $prefix . '_' . strtolower(Str::random(6)),
                'email' => $prefix . '_' . strtolower(Str::random(6)) . '@test.local',
                'password' => Hash::make('StrongPass@123'),
                'user_type' => $role,
                'school_id' => $schoolId,
                'code' => strtoupper(Str::random(8)),
                'phone' => '98765' . random_int(10000, 99999),
                'status' => 'active',
            ]);
        };

        $this->ownerA = $mkUser('school_owner', $this->schoolA->id, 'owner');
        $this->principalA = $mkUser('principal', $this->schoolA->id, 'principal');
        $this->accountManagerA = $mkUser('account_manager', $this->schoolA->id, 'amA');
        $this->accountManagerB = $mkUser('account_manager', $this->schoolB->id, 'amB');
        $this->accountantA = $mkUser('accountant', $this->schoolA->id, 'acc');
        $this->teacherA = $mkUser('teacher', $this->schoolA->id, 'tA');
        $this->teacherFree = $mkUser('teacher', $this->schoolA->id, 'tFree');
        $this->parentA = $mkUser('parent', $this->schoolA->id, 'parA');
        $this->studentA1 = $mkUser('student', $this->schoolA->id, 'stuA1');

        $this->sectionA->update(['teacher_id' => $this->teacherA->id]);

        $this->srA1 = StudentRecord::create([
            'user_id' => $this->studentA1->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'my_parent_id' => $this->parentA->id,
            'adm_no' => 'REG-' . strtoupper(Str::random(6)),
            'session' => '2026-2027',
            'grad' => 0,
            'father_phone' => $this->parentA->phone,
        ]);
    }

    public function test_school_owner_cannot_create_super_admin_or_account_manager_via_user_controller(): void
    {
        $superAdminType = UserType::firstOrCreate(['title' => 'super_admin'], ['name' => 'Super Admin', 'level' => 1]);
        $accMgrType = UserType::firstOrCreate(['title' => 'account_manager'], ['name' => 'Account Manager', 'level' => 2]);

        $this->actingAs($this->ownerA);

        foreach ([$superAdminType->id, $accMgrType->id] as $typeId) {
            $res = $this->post(route('users.store'), [
                'name' => 'Escalation Attempt',
                'user_type' => Qs::hash($typeId),
                'gender' => 'Male',
                'email' => 'esc_' . Str::random(5) . '@test.local',
                'address' => 'Test Campus Road 12',
                'state_id' => 1,
                'lga_id' => 1,
                'nal_id' => 1,
            ]);
            $this->assertEquals(403, $res->getStatusCode());
        }
    }

    public function test_cross_tenant_idor_on_account_manager_credential_actions_is_blocked(): void
    {
        $studentB = User::create([
            'name' => 'School B Confidential Student',
            'username' => 'stub_' . strtolower(Str::random(6)),
            'email' => 'stub_' . strtolower(Str::random(6)) . '@b.test',
            'password' => Hash::make('Secret@123'),
            'user_type' => 'student',
            'school_id' => $this->schoolB->id,
            'code' => 'STB' . random_int(100, 999),
        ]);

        $this->actingAs($this->accountManagerA);

        $originalHash = $studentB->password;

        // Attempt to reset password on School B user -> blocked & hash unchanged
        $resReset = $this->post(route('account_manager.credentials.reset_password', $studentB->id), [
            'password' => 'HackedPass@999',
            'password_confirmation' => 'HackedPass@999',
        ]);
        $resReset->assertSessionHas('flash_danger');
        $this->assertEquals($originalHash, $studentB->fresh()->password);

        // Attempt to update School B user -> strict 403
        $resUpdate = $this->put(route('account_manager.credentials.update', $studentB->id), [
            'name' => 'Hijacked Name',
            'email' => $studentB->email,
        ]);
        $this->assertEquals(403, $resUpdate->getStatusCode());

        // Attempt to access School B credentials via ?school_id= query tamper -> strict 403
        $resIndex = $this->get(route('account_manager.credentials', ['school_id' => $this->schoolB->id, 'tab' => 'students']));
        $this->assertEquals(403, $resIndex->getStatusCode());
    }

    public function test_non_team_sa_user_cannot_ungraduate_student(): void
    {
        $this->actingAs($this->teacherA);
        $resTeacher = $this->put(route('st.not_graduated', Qs::hash($this->srA1->id)));
        $this->assertTrue(in_array($resTeacher->getStatusCode(), [302, 403], true));

        $this->actingAs($this->studentA1);
        $resStudent = $this->put(route('st.not_graduated', Qs::hash($this->srA1->id)));
        $this->assertTrue(in_array($resStudent->getStatusCode(), [302, 403], true));
    }

    public function test_public_promotion_verify_rejects_numeric_id_and_teacher_session_override_is_ignored(): void
    {
        $promo = Promotion::create([
            'school_id' => $this->schoolA->id,
            'student_id' => $this->studentA1->id,
            'from_class' => $this->classA->id,
            'from_section' => $this->sectionA->id,
            'to_class' => $this->classANext->id,
            'to_section' => $this->sectionANext->id,
            'grad' => false,
            'from_session' => '2025-2026',
            'to_session' => '2026-2027',
            'status' => 'P',
            'promotion_code' => 'PROM-SEC-' . strtoupper(Str::random(5)),
        ]);

        // Numeric primary key lookup on public verify route must NOT succeed
        $resNumeric = $this->get(route('promotions.verify_public', $promo->id));
        $this->assertTrue(in_array($resNumeric->getStatusCode(), [404, 422], true) || str_contains($resNumeric->getContent(), 'Invalid') || !str_contains($resNumeric->getContent(), $this->studentA1->name));

        // Teacher without section assignment cannot gain class-teacher status via session manipulation
        $this->actingAs($this->teacherFree);
        session(['teacher_is_class_teacher' => true]);
        $this->assertFalse(Qs::teacherIsClassTeacher($this->teacherFree->id));
        $this->assertNull(Qs::getTeacherHomeroomClass($this->teacherFree->id));
    }

    public function test_mfa_recovery_verification_consumes_single_code_and_preserves_remaining_hashes(): void
    {
        $recovery = TwoFactorAuthService::generateRecoveryCodes(4);
        $this->teacherA->forceFill([
            'two_factor_secret' => 'ABCDEFGHIJKLMNOP',
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($this->teacherA);
        session(['mfa_verified' => false]);

        $res = $this->post(route('mfa.recovery.post'), [
            'recovery_code' => $recovery['plaintext'][0],
        ]);
        $res->assertRedirect();

        $remaining = json_decode($this->teacherA->fresh()->two_factor_recovery_codes, true);
        $this->assertCount(3, $remaining);

        // Second plaintext code must still be valid
        $checkSecond = TwoFactorAuthService::verifyAndConsumeRecoveryCode($recovery['plaintext'][1], $remaining);
        $this->assertTrue($checkSecond['valid']);
        $this->assertCount(2, $checkSecond['remaining_hashed']);
    }

    public function test_inactive_and_must_change_password_users_blocked_on_web_and_api(): void
    {
        // 1. Deactivated user
        $this->teacherFree->forceFill(['status' => 'inactive', 'api_token' => 'tok_deact_' . Str::random(8)])->save();

        $this->actingAs($this->teacherFree);
        $webRes = $this->get(route('teacher.dashboard'));
        $webRes->assertRedirect(route('login'));

        $this->actingAs($this->teacherFree, 'api');
        $apiRes = $this->getJson('/api/v1/teacher/dashboard');
        $apiRes->assertStatus(401);

        // 2. Active user with must_change_password=1 blocked on API
        $this->teacherA->forceFill(['must_change_password' => true])->save();
        $this->actingAs($this->teacherA, 'api');
        $gateRes = $this->getJson('/api/v1/teacher/dashboard');
        $gateRes->assertStatus(403)->assertJsonPath('password_change_required', true);
    }

    public function test_gateway_rejects_authorized_only_payment_and_settles_captured_payment_atomically(): void
    {
        $payment = Payment::create([
            'school_id' => $this->schoolA->id,
            'title' => 'Term 1 Tuition',
            'amount' => 5000,
            'my_class_id' => $this->classA->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-GW-' . Str::random(6),
        ]);

        $pr = PaymentRecord::create([
            'school_id' => $this->schoolA->id,
            'payment_id' => $payment->id,
            'student_id' => $this->studentA1->id,
            'amt_paid' => 0,
            'balance' => 5000,
            'paid' => false,
            'year' => '2026-2027',
            'ref_no' => 'PR-GW-' . Str::random(6),
        ]);

        $order = GatewayOrder::create([
            'school_id' => $this->schoolA->id,
            'payment_record_id' => $pr->id,
            'user_id' => $this->parentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_' . Str::random(10),
            'amount' => 5000,
            'currency' => 'INR',
            'status' => 'created',
            'payload' => json_encode(['gateway_charge_amount' => 5000]),
        ]);

        // Authorized-only status must be rejected
        $authOnly = GatewayPaymentService::verifyAndReconcile(
            $order->order_id,
            'pay_auth_only',
            null,
            'razorpay',
            true,
            ['status' => 'authorized', 'amount' => 500000, 'currency' => 'INR', 'order_id' => $order->order_id]
        );
        $this->assertEquals('verification_failed', $authOnly['status']);
        $this->assertFalse((bool) $pr->fresh()->paid);

        // Captured status must settle cleanly
        $captured = GatewayPaymentService::verifyAndReconcile(
            $order->order_id,
            'pay_captured_' . Str::random(6),
            null,
            'razorpay',
            true,
            ['status' => 'captured', 'amount' => 500000, 'currency' => 'INR', 'order_id' => $order->order_id]
        );
        $this->assertEquals('success', $captured['status']);
        $this->assertTrue((bool) $pr->fresh()->paid);
        $this->assertEquals(0.0, (float) $pr->fresh()->balance);
    }

    public function test_subscription_webhook_renewal_and_commission_job_default_month(): void
    {
        $invoice = SubscriptionInvoice::create([
            'school_id' => $this->schoolB->id,
            'invoice_number' => 'INV-TEST-' . strtoupper(Str::random(6)),
            'plan' => 'growth',
            'amount' => 4999,
            'currency' => 'INR',
            'status' => 'pending',
            'payment_method' => 'razorpay',
            'gateway_order_id' => 'order_sub_' . Str::random(8),
            'billing_period_start' => now()->toDateString(),
            'billing_period_end' => now()->addMonth()->toDateString(),
            'renewed_by' => $this->ownerA->id,
        ]);

        $svc = new SubscriptionService();
        $completed = $svc->verifyAndCompleteSubscriptionPayment(
            $invoice->gateway_order_id,
            'pay_sub_' . Str::random(8),
            null,
            null,
            true
        );

        $this->assertEquals('paid', $completed->status);
        $this->assertEquals('growth', $this->schoolB->fresh()->subscription_plan);

        // Default commission job month must be previous calendar month
        $job = new GenerateMonthlyCommissionInvoicesJob();
        $ref = new \ReflectionProperty(GenerateMonthlyCommissionInvoicesJob::class, 'billingMonth');
        $ref->setAccessible(true);
        $this->assertEquals(now()->subMonth()->format('Y-m'), $ref->getValue($job));
    }

    public function test_sibling_concession_excludes_graduated_scholars_and_defaulters_runs_portably(): void
    {
        $gradStudent = User::create([
            'name' => 'Graduated Elder Sibling',
            'username' => 'gradsib_' . strtolower(Str::random(5)),
            'email' => 'gradsib_' . strtolower(Str::random(5)) . '@test.local',
            'password' => Hash::make('Secret@123'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'GSIB' . random_int(100, 999),
        ]);

        StudentRecord::create([
            'user_id' => $gradStudent->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'my_parent_id' => $this->parentA->id,
            'adm_no' => 'GRAD-SIB-' . random_int(100, 999),
            'session' => '2026-2027',
            'grad' => 1,
        ]);

        $payment = Payment::create([
            'school_id' => $this->schoolA->id,
            'title' => 'Sibling Concession Test Fee',
            'amount' => 10000,
            'concession_allowed' => true,
            'my_class_id' => $this->classA->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-SIB-' . Str::random(5),
        ]);

        $pr = PaymentRecord::create([
            'school_id' => $this->schoolA->id,
            'payment_id' => $payment->id,
            'student_id' => $this->studentA1->id,
            'amt_paid' => 0,
            'balance' => 10000,
            'paid' => false,
            'year' => '2026-2027',
            'ref_no' => 'PR-SIB-' . Str::random(5),
        ]);

        $this->actingAs($this->accountantA);

        // With 1 active + 1 graduated sibling, sibling concession must NOT apply
        $resSingle = $this->post(route('accountant.sibling_concession'));
        $resSingle->assertRedirect();
        $this->assertEquals(0.0, (float) $pr->fresh()->concession_amount);

        // feeDefaulters (with HAVING COUNT(*) >= 2) must return HTTP 200 without PostgreSQL alias error
        $this->get(route('accountant.defaulters'))->assertStatus(200);
    }

    public function test_backup_cloud_fails_nonzero_when_pgsql_dump_fails(): void
    {
        $originalDefault = config('database.default');
        try {
            Config::set('database.default', 'pgsql');
            Config::set('database.connections.pgsql.host', '127.0.0.1');
            Config::set('database.connections.pgsql.port', '59999');
            Config::set('database.connections.pgsql.database', 'nonexistent_lumora_db');
            Config::set('database.connections.pgsql.username', 'invalid_user');
            Config::set('database.connections.pgsql.password', 'invalid_pass');

            $this->artisan('lumora:backup-cloud')
                ->assertExitCode(1);
        } finally {
            Config::set('database.default', $originalDefault);
        }
    }

    public function test_auto_promotion_never_scores_zero_mark_student_as_100_percent_and_promote_resets_loop_state(): void
    {
        $exam = Exam::create(['name' => 'Annual Eval', 'term' => 1, 'year' => '2026-2027', 'school_id' => $this->schoolA->id]);

        $preview = AutoPromotionService::previewPromotion($this->schoolA->id, $exam->id);
        $this->assertCount(0, collect($preview['promoted'])->where('student_record_id', $this->srA1->id));
        $retained = collect($preview['retained'])->firstWhere('student_record_id', $this->srA1->id);
        $this->assertNotNull($retained);
        $this->assertEquals(0.0, (float) $retained['average']);
        $this->assertEquals(0, (int) ($retained['subjects_graded'] ?? 0));

        // Second student stays demoted ('D') after first student graduates ('G')
        $stu2 = User::create([
            'name' => 'Second Scholar D',
            'username' => 'stu2_' . strtolower(Str::random(5)),
            'email' => 'stu2_' . strtolower(Str::random(5)) . '@test.local',
            'password' => Hash::make('Secret@123'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'ST2' . random_int(100, 999),
        ]);
        $sr2 = StudentRecord::create([
            'user_id' => $stu2->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'my_parent_id' => $this->parentA->id,
            'adm_no' => 'REG-D-' . random_int(100, 999),
            'session' => '2026-2027',
            'grad' => 0,
        ]);

        $this->actingAs($this->principalA);
        $res = $this->post(route('students.promote', [$this->classA->id, $this->sectionA->id, $this->classANext->id, $this->sectionANext->id]), [
            'p-' . $this->srA1->id => 'G',
            'p-' . $sr2->id => 'D',
        ]);
        $res->assertRedirect();

        $this->assertEquals(1, (int) $this->srA1->fresh()->grad);
        $this->assertEquals(0, (int) $sr2->fresh()->grad);
    }

    public function test_mark_batch_update_stores_integer_grade_id_and_timetable_blocks_overlapping_intervals(): void
    {
        $grade = Grade::create([
            'name' => 'A1',
            'class_type_id' => $this->classType->id,
            'mark_from' => 90,
            'mark_to' => 100,
            'remark' => 'Outstanding',
            'school_id' => $this->schoolA->id,
        ]);

        $subject1 = Subject::create([
            'name' => 'Physics Lab',
            'slug' => 'PHY-' . Str::random(3),
            'my_class_id' => $this->classA->id,
            'teacher_id' => $this->teacherA->id,
            'school_id' => $this->schoolA->id,
        ]);
        $subject2 = Subject::create([
            'name' => 'Astronomy Lab',
            'slug' => 'AST-' . Str::random(3),
            'my_class_id' => $this->classANext->id,
            'teacher_id' => $this->teacherA->id,
            'school_id' => $this->schoolA->id,
        ]);

        $exam = Exam::create(['name' => 'Term 1 Exam', 'term' => 1, 'year' => '2026-2027', 'school_id' => $this->schoolA->id]);
        $mark = Mark::create([
            'student_id' => $this->studentA1->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'subject_id' => $subject1->id,
            'exam_id' => $exam->id,
            't1' => 18,
            't2' => 17,
            'tca' => 35,
            'exm' => 58,
            'tex1' => 93,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        $this->actingAs($this->principalA);
        $batchRes = $this->putJson(route('marks.batch_update'), [
            'exam_id' => $exam->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ]);
        $batchRes->assertStatus(200);
        $this->assertEquals($grade->id, (int) $mark->fresh()->grade_id);

        // Locking exam blocks teacher batch_update cleanly
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $this->schoolA->id, 'type' => 'lock_exam'],
            ['description' => '1']
        );
        Qs::clearSettingsCache();
        $this->actingAs($this->teacherA);
        $this->putJson(route('marks.batch_update'), [
            'exam_id' => $exam->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ])->assertStatus(403);
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $this->schoolA->id, 'type' => 'lock_exam'],
            ['description' => '0']
        );
        Qs::clearSettingsCache();
        $this->actingAs($this->principalA);

        // Overlapping timetable conflict across DIFFERENT TimeSlot IDs
        $ttr1 = TimeTableRecord::create(['name' => 'TTR-A-' . Str::random(4), 'my_class_id' => $this->classA->id, 'year' => '2026-2027', 'school_id' => $this->schoolA->id]);
        $ttr2 = TimeTableRecord::create(['name' => 'TTR-B-' . Str::random(4), 'my_class_id' => $this->classANext->id, 'year' => '2026-2027', 'school_id' => $this->schoolA->id]);

        $ts1 = TimeSlot::create(['ttr_id' => $ttr1->id, 'hour_from' => 9, 'min_from' => '00', 'meridian_from' => 'AM', 'hour_to' => 10, 'min_to' => '00', 'meridian_to' => 'AM', 'time_from' => '9:00 AM', 'time_to' => '10:00 AM', 'timestamp_from' => strtotime('9:00 AM'), 'timestamp_to' => strtotime('10:00 AM'), 'full' => '9:00 AM - 10:00 AM', 'school_id' => $this->schoolA->id]);
        $ts2 = TimeSlot::create(['ttr_id' => $ttr2->id, 'hour_from' => 9, 'min_from' => '30', 'meridian_from' => 'AM', 'hour_to' => 10, 'min_to' => '30', 'meridian_to' => 'AM', 'time_from' => '9:30 AM', 'time_to' => '10:30 AM', 'timestamp_from' => strtotime('9:30 AM'), 'timestamp_to' => strtotime('10:30 AM'), 'full' => '9:30 AM - 10:30 AM', 'school_id' => $this->schoolA->id]);

        TimeTable::create([
            'ttr_id' => $ttr1->id,
            'ts_id' => $ts1->id,
            'day' => 'Monday',
            'timestamp_from' => strtotime('Monday 9:00 AM'),
            'timestamp_to' => strtotime('Monday 10:00 AM'),
            'subject_id' => $subject1->id,
            'school_id' => $this->schoolA->id,
        ]);

        $conflictRes = $this->post(route('tt.store'), [
            'ttr_id' => $ttr2->id,
            'ts_id' => $ts2->id,
            'day' => 'Monday',
            'subject_id' => $subject2->id,
        ]);
        $conflictRes->assertSessionHas('flash_danger');
        $this->assertEquals(1, TimeTable::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->count());
    }

    public function test_payroll_generates_accurately_with_portable_date_range(): void
    {
        $month = now()->format('Y-m');
        StaffSalaryStructure::create([
            'school_id' => $this->schoolA->id,
            'user_id' => $this->teacherA->id,
            'basic_salary' => 26000,
            'hra' => 0,
            'da' => 0,
            'ta' => 0,
            'pf_deduction' => 0,
            'tds_deduction' => 0,
            'is_active' => true,
        ]);

        TeacherAttendance::create([
            'school_id' => $this->schoolA->id,
            'teacher_id' => $this->teacherA->id,
            'attendance_date' => Carbon::now()->startOfMonth()->addDays(2)->toDateString(),
            'status' => 'absent',
        ]);

        $this->actingAs($this->ownerA);
        $res = $this->post(route('erp.payroll.generate'), ['month_year' => $month]);
        $res->assertRedirect();

        $this->assertDatabaseHas('staff_payslips', [
            'school_id' => $this->schoolA->id,
            'user_id' => $this->teacherA->id,
            'month_year' => $month,
            'absent_days' => 1,
            'net_salary' => 25000.00,
        ]);
    }

    public function test_portals_never_emit_static_mock_personas_fake_fees_or_fake_certificates(): void
    {
        $this->actingAs($this->teacherA);
        foreach (['teacher.dashboard', 'teacher.classes', 'teacher.assignments'] as $route) {
            $resp = $this->get(route($route));
            $resp->assertStatus(200);
            $resp->assertDontSee('Alan Turing');
            $resp->assertDontSee('Marcus Garvey');
            $resp->assertDontSee('Mrs. Sarah Davis');
            $resp->assertDontSee('Emma Taylor');
            $resp->assertDontSee('Science Lab 3: Photosynthesis');
        }

        // Student without Promotion record or fee invoice must not get fabricated certificate or ₹500 invoice
        $this->actingAs($this->studentA1);
        $certRes = $this->get(route('student.promotion_certificate'));
        $certRes->assertRedirect(route('student.dashboard'));

        $beforeCount = Payment::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->count();
        $slipRes = $this->post(route('student.fees.submit_offline'), [
            'amount' => 500,
            'payment_method' => 'bank_transfer',
            'reference_no' => 'FAKE-TEST-99',
        ]);
        $slipRes->assertSessionHas('flash_danger');
        $this->assertEquals($beforeCount, Payment::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->count());

        // Parent fees without published structure must not display fake 1500 mock schedule
        $this->actingAs($this->parentA);
        $feeRes = $this->get(route('parent.fees', ['child' => $this->srA1->id]));
        $feeRes->assertStatus(200);
        $feeRes->assertDontSee('1,500');
    }

    public function test_multi_ward_whatsapp_credential_dispatch_sends_single_message_and_logs_per_ward(): void
    {
        $this->schoolA->update([
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => '100200300400500',
            'whatsapp_access_token' => 'test_token_' . Str::random(10),
        ]);

        $studentA2 = User::create([
            'name' => 'Second Child Omega',
            'username' => 'stua2_' . strtolower(Str::random(5)),
            'email' => 'stua2_' . strtolower(Str::random(5)) . '@test.local',
            'password' => Hash::make('01012015'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'ST2A' . random_int(100, 999),
        ]);
        $srA2 = StudentRecord::create([
            'user_id' => $studentA2->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'my_parent_id' => $this->parentA->id,
            'adm_no' => 'REG-SIB2-' . random_int(100, 999),
            'session' => '2026-2027',
            'grad' => 0,
            'father_phone' => $this->parentA->phone,
        ]);

        $this->actingAs($this->accountManagerA);
        $beforeWa = WhatsAppNotification::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->count();

        $res = $this->postJson(route('account_manager.credentials.dispatch_whatsapp'), [
            'student_record_ids' => [$this->srA1->id, $srA2->id],
        ]);
        $res->assertStatus(200)->assertJsonPath('ok', true);

        $afterWa = WhatsAppNotification::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->count();
        $this->assertEquals(1, $afterWa - $beforeWa, 'Multi-ward parent must receive 1 consolidated WhatsApp notification.');
        $this->assertEquals(2, CredentialDispatch::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->where('channel', 'whatsapp')->count());
    }
}
