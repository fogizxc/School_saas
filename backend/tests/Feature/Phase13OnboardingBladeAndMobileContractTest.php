<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\School;
use App\Models\Section;
use App\Models\State;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SubscriptionInvoice;
use App\Models\TermResultRelease;
use App\Services\CentralizedStudentManagementService;
use App\Services\StudentOnboardingService;
use App\Services\WhatsAppNotificationService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class Phase13OnboardingBladeAndMobileContractTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected MyClass $classA1;
    protected MyClass $classA2;
    protected Section $secA1;
    protected Section $secA2;
    protected MyClass $classB;
    protected Section $secB;
    protected User $softwareOwner;
    protected User $amA;
    protected User $teacherA;
    protected User $studentA;
    protected User $parentA;

    protected function setUp(): void
    {
        parent::setUp();

        $ct = ClassType::firstOrCreate(['code' => 'W4'], ['name' => 'Wave 4']);

        $this->schoolA = School::create([
            'name' => 'Alpha Wave4 School',
            'slug' => 'alpha-w4',
            'code' => 'AW4',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => '999888777111',
            'whatsapp_access_token' => 'wa_tok_w4',
        ]);
        $this->schoolB = School::create([
            'name' => 'Beta Wave4 School',
            'slug' => 'beta-w4',
            'code' => 'BW4',
            'status' => 'active',
            'subscription_plan' => 'growth',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
        ]);

        $this->classA1 = MyClass::withoutGlobalScopes()->create(['name' => 'Primary 1', 'class_type_id' => $ct->id, 'school_id' => $this->schoolA->id]);
        $this->classA2 = MyClass::withoutGlobalScopes()->create(['name' => 'Primary 2', 'class_type_id' => $ct->id, 'school_id' => $this->schoolA->id]);
        $this->secA1 = Section::withoutGlobalScopes()->create(['name' => 'A', 'my_class_id' => $this->classA1->id, 'school_id' => $this->schoolA->id, 'active' => 1]);
        $this->secA2 = Section::withoutGlobalScopes()->create(['name' => 'B', 'my_class_id' => $this->classA2->id, 'school_id' => $this->schoolA->id, 'active' => 1]);

        $this->classB = MyClass::withoutGlobalScopes()->create(['name' => 'Beta 1', 'class_type_id' => $ct->id, 'school_id' => $this->schoolB->id]);
        $this->secB = Section::withoutGlobalScopes()->create(['name' => 'A', 'my_class_id' => $this->classB->id, 'school_id' => $this->schoolB->id, 'active' => 1]);

        $this->softwareOwner = $this->makeUser('sw_w4', 'software_owner', null);
        $this->amA = $this->makeUser('am_w4', 'account_manager', $this->schoolA->id);
        $this->teacherA = $this->makeUser('tch_w4', 'teacher', $this->schoolA->id);
        $this->studentA = $this->makeUser('stu_w4', 'student', $this->schoolA->id);
        $this->parentA = $this->makeUser('par_w4', 'parent', $this->schoolA->id);
    }

    private function makeUser(string $prefix, string $role, ?int $schoolId, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($prefix),
            'email' => $prefix . '_' . Str::lower(Str::random(4)) . '@lumora.test',
            'username' => $prefix . '_' . Str::lower(Str::random(4)),
            'user_type' => $role,
            'school_id' => $schoolId,
            'password' => Hash::make('Str0ngPass!#99'),
            'must_change_password' => false,
            'two_factor_enforced' => false,
            'status' => 'active',
            'code' => strtoupper(Str::random(8)),
            'api_token' => Str::random(60),
        ], $overrides));
    }

    public function test_centralized_student_create_rejects_cross_tenant_class_and_update_validates_section_class_ownership(): void
    {
        try {
            CentralizedStudentManagementService::createStudent([
                'school_id' => $this->schoolA->id,
                'name' => 'Invalid Class Child',
                'my_class_id' => $this->classB->id, // belongs to school B!
                'section_id' => $this->secB->id,
                'father_name' => 'Dad',
                'father_phone' => '9811112222',
            ], $this->amA);
            $this->fail('Expected InvalidArgumentException when creating student with cross-tenant class ID');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('class', strtolower($e->getMessage()));
        }

        $created = CentralizedStudentManagementService::createStudent([
            'school_id' => $this->schoolA->id,
            'name' => 'Valid Child',
            'my_class_id' => $this->classA1->id,
            'section_id' => $this->secA1->id,
            'father_name' => 'Dad One',
            'father_phone' => '9811112233',
        ], $this->amA);
        $sr = $created['student_record'];

        // Moving to section B belonging to Primary 2 while student stays in Primary 1 must be blocked cleanly
        try {
            CentralizedStudentManagementService::updateStudent($sr->id, [
                'section_id' => $this->secA2->id,
            ], $this->amA);
            $this->fail('Expected InvalidArgumentException when assigning section from a different class');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('section', strtolower($e->getMessage()));
        }
    }

    public function test_csv_template_is_valid_csv_d_m_y_dob_parses_and_import_commit_syncs_fees(): void
    {
        // 1. generateSampleSpreadsheet('csv') must produce readable CSV (not XLSX ZIP PK bytes)
        $csvPath = StudentOnboardingService::generateSampleSpreadsheet('csv');
        $rawHead = substr((string) file_get_contents($csvPath), 0, 2);
        $this->assertNotSame('PK', $rawHead);

        // Create Payment schedule for Primary 1 so imported student should automatically receive fee invoice
        Payment::withoutGlobalScopes()->create([
            'title' => 'Primary 1 Tuition',
            'amount' => 4500,
            'ref_no' => 'PAY-W4-IMP',
            'method' => 'cash',
            'year' => '2026-2027',
            'my_class_id' => $this->classA1->id,
            'school_id' => $this->schoolA->id,
        ]);

        // 2. Preview CSV with DD/MM/YYYY date (15/05/2012) & email-only guardian & duplicate cross-school email check
        $rows = [
            implode(',', StudentOnboardingService::HEADERS),
            implode(',', [
                'W4-IMP-001', 'Aryan', 'K', 'Sharma', '15/05/2012', 'Male', '', '2026-2027', '01/04/2026',
                'Primary 1', 'A', '101', 'active', 'Guardian Email Only', 'Father', '', 'only.email.guard@lumora.test',
                'Flat 10', '', '', '', '', '', '', '', '', '', 'aryan.imp.w4@lumora.test', '', '', '', '', '', '', '', '', '', '', '',
            ]),
        ];
        $tmpCsv = tempnam(sys_get_temp_dir(), 'w4_csv_') . '.csv';
        file_put_contents($tmpCsv, implode("\n", $rows));
        $uploaded = new UploadedFile($tmpCsv, 'import.csv', 'text/csv', null, true);

        $adminA = $this->makeUser('adm_w4', 'admin', $this->schoolA->id);
        $this->actingAs($adminA);
        $this->post(route('students.import.preview'), ['spreadsheet' => $uploaded])
            ->assertRedirect(route('students.import.index'));

        $staged = session('lumora_staged_import_data');
        $this->assertSame(1, (int) ($staged['valid_count'] ?? 0), json_encode($staged));
        $this->assertSame(0, (int) ($staged['error_count'] ?? -1));

        // 3. Commit via controller must also generate initial PaymentRecord for imported scholar
        $this->post(route('students.import.commit'))->assertRedirect();
        $impSr = StudentRecord::withoutGlobalScopes()->where('school_id', $this->schoolA->id)->where('adm_no', 'W4-IMP-001')->firstOrFail();
        $this->assertSame(1, PaymentRecord::withoutGlobalScopes()->where('student_id', $impSr->user_id)->count());

        // 4. Duplicate in-file student_email and cross-school guardian1_email caught during CSV preview
        $badRows = [
            implode(',', StudentOnboardingService::HEADERS),
            implode(',', [
                'W4-DUP-001', 'Riya', '', 'Verma', '10/06/2013', 'Female', '', '2026-2027', '01/04/2026',
                'Primary 1', 'A', '102', 'active', 'Ext Guard', 'Father', '9811199911', $this->softwareOwner->email,
                'Flat 1', '', '', '', '', '', '', '', '', '', 'dup.student@lumora.test', '', '', '', '', '', '', '', '', '', '', '',
            ]),
            implode(',', [
                'W4-DUP-002', 'Diya', '', 'Verma', '11/06/2013', 'Female', '', '2026-2027', '01/04/2026',
                'Primary 1', 'A', '103', 'active', 'Dup Guard', 'Mother', '9811199912', 'dup.guard@lumora.test',
                'Flat 2', '', '', '', '', '', '', '', '', '', 'dup.student@lumora.test', '', '', '', '', '', '', '', '', '', '', '',
            ]),
        ];
        $dupCsv = tempnam(sys_get_temp_dir(), 'w4_dup_') . '.csv';
        file_put_contents($dupCsv, implode("\n", $badRows));
        $this->post(route('students.import.preview'), [
            'spreadsheet' => new UploadedFile($dupCsv, 'dup.csv', 'text/csv', null, true),
        ])->assertRedirect(route('students.import.index'));
        $dupStaged = session('lumora_staged_import_data');
        $this->assertSame(0, (int) ($dupStaged['valid_count'] ?? -1));
        $this->assertSame(2, (int) ($dupStaged['error_count'] ?? 0));
    }

    public function test_whatsapp_dunning_works_without_session_and_truncates_dlq_reason(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'error' => ['code' => 131026, 'message' => str_repeat('Carrier permanently unreachable long error detail. ', 15)],
            ], 400),
        ]);

        $pay = Payment::withoutGlobalScopes()->create([
            'title' => 'W4 Fee',
            'amount' => 1000,
            'ref_no' => 'PAY-W4-DN',
            'method' => 'cash',
            'year' => '2026-2027',
            'my_class_id' => $this->classA1->id,
            'school_id' => $this->schoolA->id,
        ]);
        $pr = PaymentRecord::withoutGlobalScopes()->create([
            'student_id' => $this->studentA->id,
            'payment_id' => $pay->id,
            'school_id' => $this->schoolA->id,
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => false,
            'status' => 'pending',
            'year' => '2026-2027',
            'ref_no' => 'PR-W4-DN',
        ]);
        StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentA->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA1->id,
            'section_id' => $this->secA1->id,
            'my_parent_id' => $this->parentA->id,
            'father_phone' => '9811100011',
            'adm_no' => 'W4-DN-01',
            'session' => '2026-2027',
        ]);

        $notif = WhatsAppNotificationService::queueDunningNotification($pr, 3);
        $this->assertNotNull($notif);
        $this->assertTrue((bool) $notif->is_dlq);
        $this->assertLessThanOrEqual(255, strlen((string) $notif->dlq_reason));
    }

    public function test_master_blade_and_urgent_announcement_audience_fixed(): void
    {
        $masterContent = (string) file_get_contents(resource_path('views/layouts/master.blade.php'));
        $this->assertStringNotContainsString('r.unregister()', $masterContent);
        $this->assertStringContainsString("partials.flash_alerts", $masterContent);

        PrincipalAnnouncement::withoutGlobalScopes()->create([
            'school_id' => $this->schoolA->id,
            'author_id' => $this->amA->id,
            'author_name' => 'Principal',
            'title' => 'Staff Grading Cutoff',
            'message' => 'Submit term marks by 5 PM.',
            'audience' => 'teachers',
            'priority' => 'urgent',
            'is_active' => true,
        ]);

        // Teacher must see 'teachers' audience urgent banner on dashboard
        $resTch = $this->actingAs($this->teacherA)->get('/teacher/dashboard');
        $resTch->assertStatus(200);
        $resTch->assertSee('Staff Grading Cutoff');

        // Student must NOT receive 'teachers' audience directive via Qs::getActiveUrgentAnnouncement()
        $this->actingAs($this->studentA);
        $this->assertNull(Qs::getActiveUrgentAnnouncement());

        // Platform mode user without school_id must NOT see another school's urgent announcement banner
        $swRes = $this->actingAs($this->softwareOwner)->get('/software-owner/dashboard');
        $swRes->assertStatus(200);
        $swRes->assertDontSee('Staff Grading Cutoff');
    }

    public function test_api_and_mobile_contract_parity_reconciled(): void
    {
        $state = State::firstOrCreate(['name' => 'Delhi'], ['country_id' => 1]);

        // 1. Onboarding accepts 'growth' plan (201)
        $onboardRes = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->postJson('/api/v1/platform/onboard', [
                'school_name' => 'Growth Tier Campus',
                'school_email' => 'growthcampus@lumora.test',
                'school_phone' => '9810001234',
                'address' => '100 Main Campus Road',
                'state_id' => $state->id,
                'city' => 'New Delhi',
                'postal_code' => '110001',
                'current_session' => '2026-2027',
                'subscription_plan' => 'growth',
                'subscription_months' => 12,
                'school_owner_name' => 'Growth Owner',
                'school_owner_email' => 'growthowner@lumora.test',
                'school_owner_phone' => '9810001235',
                'account_manager_name' => 'Growth AM',
                'account_manager_email' => 'growtham@lumora.test',
                'account_manager_phone' => '9810001236',
            ]);
        $onboardRes->assertStatus(201);

        // 2. Payment settings persists & exposes gateway_mdr_mode and gateway_mdr_rate
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->postJson('/api/v1/platform/payment-settings', [
                'razorpay_key_id' => 'rzp_test_w4master',
                'razorpay_key_secret' => 'sec_w4_test_999',
                'has_cofounder' => false,
                'gateway_mdr_mode' => 'deduct_from_school',
                'gateway_mdr_rate' => 2.36,
            ])->assertStatus(200);

        $paySettings = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->getJson('/api/v1/platform/payment-settings')
            ->assertStatus(200);
        $this->assertSame('deduct_from_school', $paySettings->json('data.gateway_mdr_mode'));
        $this->assertEquals(2.36, (float) $paySettings->json('data.gateway_mdr_rate'));

        // 3. Reconcile offline invoice accepts 'razorpay' method; organizations exposes students_count; revenue exposes mrr/arr
        $inv = SubscriptionInvoice::withoutGlobalScopes()->create([
            'school_id' => $this->schoolA->id,
            'invoice_number' => 'INV-W4-01',
            'invoice_type' => 'offline_commission',
            'plan' => 'offline_commission',
            'amount' => 500,
            'currency' => 'INR',
            'status' => 'pending',
            'billing_period_start' => now()->startOfMonth(),
            'billing_period_end' => now()->endOfMonth(),
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->postJson("/api/v1/platform/offline-commissions/{$inv->id}/reconcile", [
                'payment_method' => 'razorpay',
                'transaction_ref' => 'pay_rzp_w4_01',
            ])->assertStatus(200);

        $orgs = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->getJson('/api/v1/platform/organizations')->assertStatus(200);
        $firstOrg = $orgs->json('data.data.0');
        $this->assertArrayHasKey('students_count', $firstOrg);
        $this->assertArrayHasKey('student_count', $firstOrg);

        $rev = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->getJson('/api/v1/platform/revenue')->assertStatus(200);
        $this->assertArrayHasKey('mrr', $rev->json('data'));
        $this->assertArrayHasKey('arr', $rev->json('data'));
        $this->assertArrayHasKey('mrr', $rev->json('data.metrics'));
        $this->assertArrayHasKey('arr', $rev->json('data.metrics'));

        // 4. Student grades includes 'grade' relation cleanly when released
        $exam = Exam::withoutGlobalScopes()->create(['name' => 'Mid Term', 'term' => 1, 'year' => '2026-2027', 'school_id' => $this->schoolA->id]);
        $grade = Grade::withoutGlobalScopes()->create(['name' => 'A1', 'mark_from' => 91, 'mark_to' => 100, 'remark' => 'Outstanding', 'school_id' => $this->schoolA->id]);
        $sub = Subject::withoutGlobalScopes()->create(['name' => 'Mathematics', 'slug' => 'math-w4', 'my_class_id' => $this->classA1->id, 'teacher_id' => $this->teacherA->id, 'school_id' => $this->schoolA->id]);
        StudentRecord::withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $this->studentA->id],
            ['school_id' => $this->schoolA->id, 'my_class_id' => $this->classA1->id, 'section_id' => $this->secA1->id, 'adm_no' => 'W4-GR-1', 'session' => '2026-2027']
        );
        TermResultRelease::withoutGlobalScopes()->create([
            'school_id' => $this->schoolA->id,
            'exam_id' => $exam->id,
            'exam_name' => $exam->name,
            'term' => 1,
            'session' => '2026-2027',
            'is_released' => true,
        ]);
        Mark::withoutGlobalScopes()->create([
            'student_id' => $this->studentA->id,
            'my_class_id' => $this->classA1->id,
            'section_id' => $this->secA1->id,
            'subject_id' => $sub->id,
            'exam_id' => $exam->id,
            'grade_id' => $grade->id,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
            'tex1' => 95,
        ]);

        \Illuminate\Support\Facades\Auth::forgetGuards();
        $gradesRes = $this->withHeader('Authorization', 'Bearer ' . $this->studentA->api_token)
            ->getJson('/api/v1/student/grades')->assertStatus(200);
        $this->assertSame('A1', $gradesRes->json('data.0.grade.name'));
    }
}
