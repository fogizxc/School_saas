<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\GatewayPaymentService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DecoupledApiV1SuiteTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $softwareOwner;
    protected User $accountManager;
    protected User $schoolOwner;
    protected User $principal;
    protected User $teacher;
    protected User $accountant;
    protected User $librarian;
    protected User $student;
    protected User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::firstOrCreate(
            ['code' => 'TEST_SCH_01'],
            [
                'name' => 'Staging Academy',
                'slug' => 'staging-academy',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'razorpay_account_id' => 'acc_test_school_01',
                'payment_payout_enabled' => true,
            ]
        );

        $this->softwareOwner = User::firstOrCreate(
            ['username' => 'test_soft_owner'],
            [
                'name' => 'Software Owner Test',
                'email' => 'softowner@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'software_owner',
                'api_token' => Str::random(60),
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['username' => 'test_acc_mgr'],
            [
                'name' => 'Account Manager Test',
                'email' => 'accmgr@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'account_manager',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->schoolOwner = User::firstOrCreate(
            ['username' => 'test_sch_owner'],
            [
                'name' => 'School Owner Test',
                'email' => 'schowner@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'school_owner',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->principal = User::firstOrCreate(
            ['username' => 'test_principal'],
            [
                'name' => 'Principal Test',
                'email' => 'principal@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->teacher = User::firstOrCreate(
            ['username' => 'test_teacher'],
            [
                'name' => 'Teacher Test',
                'email' => 'teacher@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'teacher',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->accountant = User::firstOrCreate(
            ['username' => 'test_accountant'],
            [
                'name' => 'Accountant Test',
                'email' => 'accountant@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'accountant',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->librarian = User::firstOrCreate(
            ['username' => 'test_librarian'],
            [
                'name' => 'Librarian Test',
                'email' => 'librarian@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'librarian',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->student = User::firstOrCreate(
            ['username' => 'test_student'],
            [
                'name' => 'Student Test',
                'email' => 'student@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'student',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        $this->parent = User::firstOrCreate(
            ['username' => 'test_parent'],
            [
                'name' => 'Parent Test',
                'email' => 'parent@test.com',
                'password' => Hash::make('password123'),
                'user_type' => 'parent',
                'school_id' => $this->school->id,
                'api_token' => Str::random(60),
            ]
        );

        foreach ([
            $this->softwareOwner, $this->accountManager, $this->schoolOwner,
            $this->principal, $this->teacher, $this->accountant,
            $this->librarian, $this->student, $this->parent
        ] as $u) {
            $u->api_token = Str::random(60);
            $u->save();
        }
    }

    /**
     * 1. Test Authentication Lifecycle: Login, Bearer Token retrieval, and Profile.
     */
    public function test_auth_login_and_bearer_token()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login'    => 'test_student',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'token_type' => 'Bearer',
            ]);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        // Access authenticated route with Bearer token header
        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'user' => [
                    'username' => 'test_student',
                    'user_type' => 'student',
                ],
            ]);
    }

    /**
     * 2. Test Invalid Login Credentials.
     */
    public function test_auth_login_invalid_credentials()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login'    => 'test_student',
            'password' => 'wrong_password',
        ]);

        $response->assertStatus(401)
            ->assertJson(['ok' => false]);
    }

    /**
     * 3. Test Software Owner API & Access Control.
     */
    public function test_software_owner_platform_dashboard_access()
    {
        // Unauthenticated access blocked
        $this->getJson('/api/v1/platform/dashboard')->assertStatus(401);

        // Student access forbidden
        $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->getJson('/api/v1/platform/dashboard')
            ->assertStatus(403);

        // Software Owner access allowed
        auth()->forgetGuards();
        $res = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->getJson('/api/v1/platform/dashboard');

        $res->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['data' => ['schools', 'users', 'financials', 'platform_split']]);
    }

    /**
     * 4. Test Platform Commission Split (Co-founder 50/50 vs Solo 100%).
     */
    public function test_platform_payment_settings_cofounder_split()
    {
        // Set with Co-founder
        $res = $this->withHeader('Authorization', 'Bearer ' . $this->softwareOwner->api_token)
            ->postJson('/api/v1/platform/payment-settings', [
                'razorpay_key_id'               => 'rzp_test_key123',
                'razorpay_key_secret'           => 'secret123',
                'has_cofounder'                 => true,
                'cofounder_name'                => 'Jane Doe',
                'cofounder_email'               => 'jane@example.com',
                'cofounder_razorpay_account_id' => 'acc_jane_123',
            ]);

        $res->assertStatus(200)->assertJson(['ok' => true]);

        // Verify config calculation
        $splits = GatewayPaymentService::calculateSplits(10000.00, $this->school);
        $this->assertEquals(9900.00, $splits['school_amount']);
        $this->assertEquals(100.00, $splits['platform_fee']);
        $this->assertEquals(50.00, $splits['cofounder_fee']);
    }

    /**
     * 5. Test School Owner Banking Auto-Sync & Tenant Security.
     */
    public function test_school_owner_banking_credentials_update()
    {
        $res = $this->withHeader('Authorization', 'Bearer ' . $this->schoolOwner->api_token)
            ->postJson('/api/v1/school-owner/payment-settings', [
                'bank_name'           => 'HDFC Bank',
                'bank_account_number' => '123456789012',
                'bank_ifsc_code'      => 'HDFC0001234',
                'bank_account_name'   => 'Staging Academy Main Account',
                'razorpay_account_id' => 'acc_staging_hdfc_01',
            ]);

        $res->assertStatus(200)->assertJson(['ok' => true]);
        $this->school->refresh();
        $this->assertEquals('acc_staging_hdfc_01', $this->school->razorpay_account_id);
    }

    /**
     * 6. Test Teacher Gradebook Boundary Validation & Save.
     */
    public function test_teacher_gradebook_save_with_boundary_validation()
    {
        $class = MyClass::where('school_id', $this->school->id)->first() ?: MyClass::create(['name' => 'Grade 10', 'class_type_id' => 1, 'school_id' => $this->school->id]);
        $section = Section::where('my_class_id', $class->id)->first() ?: Section::create(['name' => 'A', 'my_class_id' => $class->id, 'school_id' => $this->school->id]);
        $subject = Subject::where('my_class_id', $class->id)->where('teacher_id', $this->teacher->id)->first()
            ?: Subject::create(['name' => 'Physics', 'slug' => 'PHY-' . Str::random(4), 'my_class_id' => $class->id, 'teacher_id' => $this->teacher->id, 'school_id' => $this->school->id]);
        $exam = Exam::where('school_id', $this->school->id)->first() ?: Exam::create(['name' => 'Term 1 Exam', 'year' => '2026-2027', 'term' => 1, 'school_id' => $this->school->id]);

        StudentRecord::withoutGlobalScopes()->updateOrCreate(
            ['user_id' => $this->student->id],
            [
                'school_id'   => $this->school->id,
                'my_class_id' => $class->id,
                'section_id'  => $section->id,
                'adm_no'      => 'API-STU-' . $this->student->id,
                'session'     => \App\Helpers\Qs::getCurrentSession(),
                'grad'        => 0,
            ]
        );

        // Invalid boundary: CA1 > 30 should fail 422
        $failRes = $this->withHeader('Authorization', 'Bearer ' . $this->teacher->api_token)
            ->postJson('/api/v1/teacher/gradebook', [
                'class_id'   => $class->id,
                'section_id' => $section->id,
                'subject_id' => $subject->id,
                'exam_id'    => $exam->id,
                'marks'      => [
                    [
                        'student_id' => $this->student->id,
                        't1'         => 45, // Exceeds max 30!
                        't2'         => 20,
                        'exm'        => 50,
                    ]
                ],
            ]);

        $failRes->assertStatus(422);

        // Valid marks save
        $passRes = $this->withHeader('Authorization', 'Bearer ' . $this->teacher->api_token)
            ->postJson('/api/v1/teacher/gradebook', [
                'class_id'   => $class->id,
                'section_id' => $section->id,
                'subject_id' => $subject->id,
                'exam_id'    => $exam->id,
                'marks'      => [
                    [
                        'student_id' => $this->student->id,
                        't1'         => 20,
                        't2'         => 20,
                        'exm'        => 55,
                    ]
                ],
            ]);

        $passRes->assertStatus(200)->assertJson(['ok' => true]);
    }

    /**
     * 7. Test Accountant Payment Collection & Canonical Receipt.
     */
    public function test_accountant_payment_collection_and_receipt()
    {
        $class = MyClass::first() ?: MyClass::create(['name' => 'Grade 10', 'class_type_id' => 1]);
        $payment = Payment::create([
            'title'       => 'Term Tuition Fee',
            'amount'      => 5000,
            'my_class_id' => $class->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-REF-01',
            'school_id'   => $this->school->id,
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no'     => 'PR-REF-01',
            'amt_paid'   => 0,
            'balance'    => 5000,
            'paid'       => 0,
            'year'       => '2026-2027',
            'school_id'  => $this->school->id,
        ]);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->accountant->api_token)
            ->postJson('/api/v1/accountant/record-payment', [
                'payment_record_id' => $pr->id,
                'amount'            => 5000,
                'method'            => 'cash',
            ]);

        $res->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['data' => ['payment_record', 'receipt' => ['canonical_reference']]]);

        $pr->refresh();
        $this->assertEquals(1, $pr->paid);
        $this->assertEquals(0, $pr->balance);
    }

    /**
     * 8. Test Librarian Books Catalog & Circulation.
     */
    public function test_librarian_books_and_circulation()
    {
        $class = MyClass::where('school_id', $this->school->id)->first() ?: MyClass::create(['name' => 'Grade 10', 'class_type_id' => 1, 'school_id' => $this->school->id]);

        $storeRes = $this->withHeader('Authorization', 'Bearer ' . $this->librarian->api_token)
            ->postJson('/api/v1/librarian/books', [
                'name'         => 'Advanced Quantum Mechanics',
                'author'       => 'P. A. M. Dirac',
                'my_class_id'  => $class->id,
                'total_copies' => 10,
                'isbn'         => '978-0-19-852011-5',
            ]);

        $storeRes->assertStatus(200)->assertJson(['ok' => true]);
        $bookId = $storeRes->json('data.id');

        // Issue book
        $issueRes = $this->withHeader('Authorization', 'Bearer ' . $this->librarian->api_token)
            ->postJson('/api/v1/librarian/issue', [
                'book_id' => $bookId,
                'user_id' => $this->student->id,
            ]);

        $issueRes->assertStatus(200)->assertJson(['ok' => true]);
    }

    /**
     * 9. Test Student Portal Access.
     */
    public function test_student_dashboard_and_grades()
    {
        $res = $this->withHeader('Authorization', 'Bearer ' . $this->student->api_token)
            ->getJson('/api/v1/student/dashboard');

        $res->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['data' => ['student', 'fees_due']]);
    }

    /**
     * 10. Test Parent Portal & Tenant Guardian Isolation.
     */
    public function test_parent_child_grades_guardian_isolation()
    {
        // Unlinked child access forbidden
        $otherStudent = User::create([
            'name' => 'Unlinked Student',
            'username' => 'unlinked_stu',
            'email' => 'unlinked@test.com',
            'password' => Hash::make('pass'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);

        $failRes = $this->withHeader('Authorization', 'Bearer ' . $this->parent->api_token)
            ->getJson("/api/v1/parent/children/{$otherStudent->id}/grades");

        $failRes->assertStatus(403);
    }

    /**
     * 11. Test Public SRE Health Endpoints.
     */
    public function test_public_health_endpoints()
    {
        $this->getJson('/api/v1/health/live')->assertStatus(200)->assertJson(['status' => 'UP']);
        $this->getJson('/api/v1/health/ready')->assertStatus(200);
        $this->getJson('/api/v1/health/metrics')->assertStatus(200);
    }
}
