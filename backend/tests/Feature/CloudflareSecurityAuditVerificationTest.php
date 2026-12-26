<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentRecord;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudflareSecurityAuditVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected $schoolA;
    protected $schoolB;
    protected $adminA;
    protected $adminB;
    protected $studentA;
    protected $studentB;
    protected $parentA;
    protected $teacherA;
    protected $principalA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'name' => 'School Alpha',
            'slug' => 'school-alpha-' . \Illuminate\Support\Str::random(6),
            'code' => 'SCH-A-' . \Illuminate\Support\Str::random(4),
            'status' => 'active',
            'subscription_plan' => 'growth',
        ]);

        $this->schoolB = School::create([
            'name' => 'School Beta',
            'slug' => 'school-beta-' . \Illuminate\Support\Str::random(6),
            'code' => 'SCH-B-' . \Illuminate\Support\Str::random(4),
            'status' => 'active',
            'subscription_plan' => 'growth',
        ]);

        $this->adminA = User::create([
            'name' => 'Admin Alpha',
            'username' => 'admin_alpha',
            'email' => 'admin@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'admin',
            'code' => 'CODE-ADM-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->adminB = User::create([
            'name' => 'Admin Beta',
            'username' => 'admin_beta',
            'email' => 'admin@beta.test',
            'password' => Hash::make('password'),
            'user_type' => 'admin',
            'code' => 'CODE-ADM-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);

        $this->parentA = User::create([
            'name' => 'Parent Alpha',
            'username' => 'parent_alpha',
            'email' => 'parent@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'parent',
            'code' => 'CODE-PAR-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->studentA = User::create([
            'name' => 'Student Alpha',
            'username' => 'student_alpha',
            'email' => 'student@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'student',
            'code' => 'CODE-STU-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->studentB = User::create([
            'name' => 'Student Beta',
            'username' => 'student_beta',
            'email' => 'student@beta.test',
            'password' => Hash::make('password'),
            'user_type' => 'student',
            'code' => 'CODE-STU-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);

        $classType = \App\Models\ClassType::first() ?: \App\Models\ClassType::create(['name' => 'Primary', 'code' => 'P']);
        $classA = \App\Models\MyClass::create(['name' => 'Class 1A', 'class_type_id' => $classType->id, 'school_id' => $this->schoolA->id]);

        StudentRecord::create([
            'user_id' => $this->studentA->id,
            'my_parent_id' => $this->parentA->id,
            'my_class_id' => $classA->id,
            'section_id' => 1,
            'school_id' => $this->schoolA->id,
            'adm_no' => 'ADM-ALPHA-01',
            'session' => '2026-2027',
        ]);

        StudentRecord::create([
            'user_id' => $this->studentB->id,
            'my_class_id' => $classA->id,
            'section_id' => 1,
            'school_id' => $this->schoolB->id,
            'adm_no' => 'ADM-BETA-01',
            'session' => '2026-2027',
        ]);

        $this->teacherA = User::create([
            'name' => 'Teacher Alpha',
            'username' => 'teacher_alpha',
            'email' => 'teacher@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'teacher',
            'code' => 'CODE-TCH-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->principalA = User::create([
            'name' => 'Principal Alpha',
            'username' => 'principal_alpha',
            'email' => 'principal@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'principal',
            'code' => 'CODE-PRN-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);
    }

    /**
     * SEC-01: Cross-tenant IDOR in UserController is blocked.
     */
    public function test_cross_tenant_idor_in_user_controller_is_blocked()
    {
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        // Admin A tries to edit user from School B
        $response = $this->get(route('users.edit', $this->studentB->id));
        $response->assertStatus(403);

        // Admin A tries to update user from School B
        $response = $this->put(route('users.update', $this->studentB->id), [
            'name' => 'Tampered Name',
        ]);
        $response->assertStatus(403);
    }

    /**
     * SEC-02: Cross-tenant student reset password in StudentRecordController is blocked.
     */
    public function test_cross_tenant_student_reset_pass_is_blocked()
    {
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('st.reset_pass', $this->studentB->id));
        $response->assertStatus(403);
    }

    /**
     * SEC-03: Receipt voucher access control blocks unauthorized students and cross-school users.
     */
    public function test_receipt_voucher_idor_is_blocked_for_unauthorized_users()
    {
        $payment = Payment::create([
            'title' => 'Tuition Fee Alpha',
            'amount' => 500,
            'year' => '2026-2027',
            'ref_no' => 'PAY-REF-A1',
            'school_id' => $this->schoolA->id,
        ]);

        $prA = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $payment->id,
            'year' => '2026-2027',
            'amt_paid' => 500,
            'balance' => 0,
            'paid' => 1,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PR-TEST-A1',
        ]);

        $receiptA = Receipt::create([
            'pr_id' => $prA->id,
            'receipt_no' => 'REC-ALPHA-01',
            'year' => '2026-2027',
            'amt_paid' => 500,
            'balance' => 0,
            'status' => 'issued',
            'payment_method' => 'cash',
            'school_id' => $this->schoolA->id,
        ]);

        // 1. Student B (different student & school) attempts to view Student A voucher
        $this->actingAs($this->studentB);
        TenantContext::setSchool($this->schoolB->id);
        $response = $this->get(route('receipt.voucher', $receiptA->id));
        $response->assertStatus(403);

        // 2. Student A (owner) can view their own voucher
        $this->actingAs($this->studentA);
        TenantContext::setSchool($this->schoolA->id);
        $response = $this->get(route('receipt.voucher', $receiptA->id));
        $response->assertStatus(200);

        // 3. Parent A (guardian of Student A) can view the voucher
        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);
        $response = $this->get(route('receipt.voucher', $receiptA->id));
        $response->assertStatus(200);
    }

    /**
     * SEC-04: Accountant searchStudents scopes strictly to active tenant.
     */
    public function test_search_students_does_not_leak_other_schools_students()
    {
        $accountant = User::create([
            'name' => 'Accountant Alpha',
            'username' => 'accountant_alpha',
            'email' => 'accountant@alpha.test',
            'password' => Hash::make('password'),
            'user_type' => 'accountant',
            'code' => 'CODE-ACC-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($accountant);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('accountant.search_students', ['q' => 'Student']));
        $response->assertStatus(200);

        $json = $response->json();
        $studentNames = collect($json)->pluck('name')->toArray();

        $this->assertContains('Student Alpha', $studentNames);
        $this->assertNotContains('Student Beta', $studentNames);
    }

    /**
     * SEC-05: Offline payment submission validates payment record ownership.
     */
    public function test_offline_payment_submission_validates_ownership()
    {
        $paymentB = Payment::create([
            'title' => 'Tuition Beta',
            'amount' => 1000,
            'year' => '2026-2027',
            'ref_no' => 'PAY-REF-B1',
            'school_id' => $this->schoolB->id,
        ]);

        $prB = PaymentRecord::create([
            'student_id' => $this->studentB->id,
            'payment_id' => $paymentB->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => 0,
            'school_id' => $this->schoolB->id,
            'ref_no' => 'PR-TEST-B1',
        ]);

        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->post(route('payments.submit_offline'), [
            'payment_record_id' => $prB->id,
            'amt_paid' => 500,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'TXN-TAMPER-001',
        ]);
        $response->assertStatus(403);
    }

    /**
     * SEC-06: Student assignment submission prevents path traversal and overwriting.
     */
    public function test_student_assignment_submission_sanitizes_filename()
    {
        $this->actingAs($this->studentA);
        TenantContext::setSchool($this->schoolA->id);

        $class = \App\Models\MyClass::where('school_id', $this->schoolA->id)->first()
            ?: \App\Models\MyClass::create(['name' => 'Test Sec Class', 'class_type_id' => 1, 'school_id' => $this->schoolA->id]);
        $assignment = \App\Models\Assignment::create([
            'school_id' => $this->schoolA->id,
            'my_class_id' => $class->id,
            'teacher_id' => $this->teacherA->id,
            'title' => 'Security Upload Assignment',
            'description' => 'Upload file verification',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        $file = UploadedFile::fake()->create('../../../malicious_file.pdf', 100, 'application/pdf');

        $response = $this->post(route('student.assignments.submit', $assignment->id), [
            'file' => $file,
            'notes' => 'Testing submission sanitization',
        ]);

        $response->assertSessionHas('flash_success');

        $submission = \App\Models\AssignmentSubmission::where('student_id', $this->studentA->id)->first();
        $this->assertNotNull($submission);
        $this->assertStringNotContainsString('../', $submission->file_path);
        $this->assertStringStartsWith('submission_' . $this->studentA->id . '_' . $assignment->id . '_', $submission->file_path);
    }

    /**
     * SEC-07: Principal operations are forbidden to regular teachers.
     */
    public function test_principal_approvals_desk_is_restricted_from_regular_teachers()
    {
        // Teacher Alpha attempts to access Principal Approvals
        $this->actingAs($this->teacherA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('principal.approvals'));
        // Principal middleware redirects non-leadership users
        $response->assertRedirect(route('login'));

        // Principal Alpha accesses successfully
        $this->actingAs($this->principalA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('principal.approvals'));
        $response->assertStatus(200);
    }

    /**
     * SEC-08: School subscription portal is restricted from students and teachers.
     */
    public function test_school_subscription_is_restricted_from_students_and_teachers()
    {
        // Student attempts to access school subscription
        $this->actingAs($this->studentA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('school.subscription'));
        $response->assertRedirect(route('login'));

        // School Owner / Admin can access
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        $response = $this->get(route('school.subscription'));
        $response->assertStatus(200);
    }

    /**
     * SEC-09: Mock gateway is strictly rejected in production environment.
     */
    public function test_mock_gateway_is_rejected_in_production()
    {
        Config::set('app.env', 'production');

        $reflection = new \ReflectionClass(GatewayPaymentService::class);
        $method = $reflection->getMethod('verifySignature');
        $method->setAccessible(true);

        $result = $method->invoke(null, 'ORDER_123', 'PAY_123', 'mock_valid_signature', 'mock');
        $this->assertFalse($result);

        // In testing environment it should pass
        Config::set('app.env', 'testing');
        $resultTesting = $method->invoke(null, 'ORDER_123', 'PAY_123', 'mock_valid_signature', 'mock');
        $this->assertTrue($resultTesting);
    }

    /**
     * SEC-10: PIN verification endpoint has rate limiting middleware attached.
     */
    public function test_pin_verification_endpoint_is_rate_limited()
    {
        $route = Route::getRoutes()->getByName('pins.verify');
        $this->assertNotNull($route);

        $middleware = $route->gatherMiddleware();
        $hasThrottle = collect($middleware)->contains(function ($m) {
            return str_contains($m, 'throttle');
        });

        $this->assertTrue($hasThrottle, 'pins.verify route must have throttle middleware attached.');
    }

    /**
     * SEC-11: Brute-force login attempts trigger account lockout throttling.
     */
    public function test_login_brute_force_is_throttled_after_max_attempts()
    {
        // Simulate 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->from('/login')->post('/login', [
                'identity' => 'brute_force_target@example.com',
                'password' => 'wrong_pass_' . $i,
            ]);
            $response->assertRedirect('/login');
        }

        // 6th attempt must trigger lockout response (Too Many Requests / lockout error message)
        $lockedResponse = $this->from('/login')->post('/login', [
            'identity' => 'brute_force_target@example.com',
            'password' => 'wrong_pass_final',
        ]);

        $lockedResponse->assertRedirect('/login');
        $lockedResponse->assertSessionHasErrors();

        $errors = session('errors')->getBag('default')->all();
        $hasThrottleMsg = collect($errors)->contains(function ($msg) {
            return str_contains(strtolower($msg), 'too many') || str_contains(strtolower($msg), 'seconds');
        });
        $this->assertTrue($hasThrottleMsg, 'Login must display lockout throttle error message after exceeding max attempts.');
    }

    /**
     * SEC-12: REST API routes inherit global rate limiting middleware (60 req/min).
     */
    public function test_api_routes_enforce_rate_limiting()
    {
        $apiRoutes = collect(Route::getRoutes()->getRoutes())->filter(function ($route) {
            return str_starts_with($route->uri(), 'api/');
        });

        $this->assertNotEmpty($apiRoutes, 'API routes must be registered.');

        foreach ($apiRoutes as $route) {
            $middleware = $route->gatherMiddleware();
            $hasApiThrottle = in_array('api', $middleware) ||
                              collect($middleware)->contains(function ($m) {
                                  return str_contains($m, 'throttle');
                              });
            $this->assertTrue(
                $hasApiThrottle,
                "API route '{$route->uri()}' must enforce rate limiting middleware."
            );
        }
    }

    /**
     * SEC-13: File upload endpoints reject unwhitelisted or executable MIME extensions.
     */
    public function test_file_uploads_reject_executable_extensions()
    {
        $this->actingAs($this->studentA);
        TenantContext::setSchool($this->schoolA->id);

        // Attempt to upload executable php script as an assignment
        $maliciousFile = UploadedFile::fake()->create('exploit.php', 50, 'application/x-php');

        $response = $this->post(route('student.assignments.submit', 1), [
            'file' => $maliciousFile,
            'notes' => 'Attempting exploit upload',
        ]);

        $response->assertSessionHasErrors('file');

        // Attempt to upload malicious shell script as a fee slip
        $maliciousSlip = UploadedFile::fake()->create('backdoor.sh', 50, 'text/x-shellscript');

        $slipResponse = $this->post(route('student.fees.submit_offline'), [
            'amount' => 100,
            'slip' => $maliciousSlip,
        ]);

        $slipResponse->assertSessionHasErrors('slip');
    }

    /**
     * SEC-14: HTTP Security Headers are returned on web responses.
     */
    public function test_enterprise_security_headers_are_present()
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeaderMissing('X-XSS-Protection');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Content-Security-Policy');
    }

    /**
     * SEC-15: Cross-tenant graduation tampering via st.not_graduated is strictly blocked.
     */
    public function test_cross_tenant_not_graduated_tampering_is_blocked()
    {
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        $srB = StudentRecord::withoutGlobalScopes()->where('school_id', $this->schoolB->id)->first();
        $this->assertNotNull($srB);

        $response = $this->put(route('st.not_graduated', $srB->id));
        $response->assertStatus(403);
    }

    /**
     * SEC-16: Cross-tenant section update is strictly blocked.
     */
    public function test_cross_tenant_section_update_is_blocked()
    {
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        $classType = \App\Models\ClassType::first();
        $classB = \App\Models\MyClass::create(['name' => 'Class Beta Sec', 'class_type_id' => $classType->id, 'school_id' => $this->schoolB->id]);
        $sectionB = \App\Models\Section::create(['name' => 'B-Section', 'my_class_id' => $classB->id, 'school_id' => $this->schoolB->id]);

        $response = $this->put(route('sections.update', $sectionB->id), [
            'name' => 'Hacked Section',
        ]);
        $response->assertStatus(404);
    }
}
