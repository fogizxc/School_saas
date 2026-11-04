<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRequest;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Repositories\PaymentRepo;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ComprehensiveQualityAndEndpointsVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected $schoolA;
    protected $schoolB;
    protected $softwareOwner;
    protected $schoolOwnerA;
    protected $schoolOwnerB;
    protected $principalA;
    protected $librarianA;
    protected $teacherA;
    protected $teacherB;
    protected $studentA;
    protected $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        // School A
        $this->schoolA = School::find(1);
        if (!$this->schoolA) {
            $this->schoolA = School::create([
                'name' => 'School Alpha',
                'slug' => 'school-alpha',
                'code' => 'SCH-A',
                'email' => 'admin@schoola.edu',
                'status' => 'active',
                'subscription_plan' => 'growth',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addDays(90),
            ]);
        }

        // School B
        $this->schoolB = School::find(2);
        if (!$this->schoolB) {
            $this->schoolB = School::create([
                'name' => 'School Beta',
                'slug' => 'school-beta',
                'code' => 'SCH-B',
                'email' => 'admin@schoolb.edu',
                'status' => 'active',
                'subscription_plan' => 'growth',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addDays(90),
            ]);
        }

        // Software Owner
        $this->softwareOwner = User::where('user_type', 'super_admin')->first();
        if (!$this->softwareOwner) {
            $this->softwareOwner = User::create([
                'name' => 'Platform Software Owner',
                'username' => 'sw_owner_verify',
                'email' => 'swowner_verify@platform.edu',
                'user_type' => 'super_admin',
                'password' => bcrypt('password123'),
                'code' => 'SWO-VERIFY',
            ]);
        }

        // School Owner A
        $this->schoolOwnerA = User::where('user_type', 'school_owner')->where('school_id', $this->schoolA->id)->first();
        if (!$this->schoolOwnerA) {
            $this->schoolOwnerA = User::create([
                'name' => 'School Owner Alpha',
                'username' => 'owner_alpha_verify',
                'email' => 'owner_alpha_verify@schoola.edu',
                'user_type' => 'school_owner',
                'school_id' => $this->schoolA->id,
                'password' => bcrypt('password123'),
                'code' => 'OWN-A',
            ]);
        }

        // School Owner B
        $this->schoolOwnerB = User::where('user_type', 'school_owner')->where('school_id', $this->schoolB->id)->first();
        if (!$this->schoolOwnerB) {
            $this->schoolOwnerB = User::create([
                'name' => 'School Owner Beta',
                'username' => 'owner_beta_verify',
                'email' => 'owner_beta_verify@schoolb.edu',
                'user_type' => 'school_owner',
                'school_id' => $this->schoolB->id,
                'password' => bcrypt('password123'),
                'code' => 'OWN-B',
            ]);
        }

        // Principal A
        $this->principalA = User::where('user_type', 'admin')->where('school_id', $this->schoolA->id)->first();
        if (!$this->principalA) {
            $this->principalA = User::create([
                'name' => 'Principal Alpha',
                'username' => 'principal_alpha_verify',
                'email' => 'principal_alpha_verify@schoola.edu',
                'user_type' => 'admin',
                'school_id' => $this->schoolA->id,
                'password' => bcrypt('password123'),
                'code' => 'PRN-A',
            ]);
        }

        // Librarian A
        $this->librarianA = User::where('user_type', 'librarian')->where('school_id', $this->schoolA->id)->first();
        if (!$this->librarianA) {
            $this->librarianA = User::create([
                'name' => 'Librarian Alpha',
                'username' => 'librarian_alpha_verify',
                'email' => 'librarian_alpha_verify@schoola.edu',
                'user_type' => 'librarian',
                'school_id' => $this->schoolA->id,
                'password' => bcrypt('password123'),
                'code' => 'LIB-A',
            ]);
        }

        // Teacher A & B
        $this->teacherA = User::create([
            'name' => 'Teacher Alpha ' . uniqid(),
            'username' => 'teach_a_' . uniqid(),
            'email' => 'teach_a_' . uniqid() . '@schoola.edu',
            'user_type' => 'teacher',
            'school_id' => $this->schoolA->id,
            'password' => bcrypt('password123'),
            'code' => 'TCH-A-' . uniqid(),
        ]);

        $this->teacherB = User::create([
            'name' => 'Teacher Beta ' . uniqid(),
            'username' => 'teach_b_' . uniqid(),
            'email' => 'teach_b_' . uniqid() . '@schoolb.edu',
            'user_type' => 'teacher',
            'school_id' => $this->schoolB->id,
            'password' => bcrypt('password123'),
            'code' => 'TCH-B-' . uniqid(),
        ]);

        // Student A & B
        $this->studentA = User::create([
            'name' => 'Student Alpha ' . uniqid(),
            'username' => 'stu_a_' . uniqid(),
            'email' => 'stu_a_' . uniqid() . '@schoola.edu',
            'user_type' => 'student',
            'gender' => 'Male',
            'school_id' => $this->schoolA->id,
            'password' => bcrypt('password123'),
            'code' => 'STU-A-' . uniqid(),
        ]);

        $this->studentB = User::create([
            'name' => 'Student Beta ' . uniqid(),
            'username' => 'stu_b_' . uniqid(),
            'email' => 'stu_b_' . uniqid() . '@schoolb.edu',
            'user_type' => 'student',
            'gender' => 'Female',
            'school_id' => $this->schoolB->id,
            'password' => bcrypt('password123'),
            'code' => 'STU-B-' . uniqid(),
        ]);
    }

    /**
     * Point 6: Verify public registration is disabled.
     */
    public function test_public_registration_is_disabled()
    {
        $response = $this->get('/register');
        $response->assertStatus(404);
    }

    /**
     * Point 7: Verify public certificate verification endpoint is accessible without authentication.
     */
    public function test_public_certificate_verification_accessible_without_auth()
    {
        // Calling verify route without auth should hit the controller and not redirect to /login
        $response = $this->get('/certificates/verify/NONEXISTENT_CODE_XYZ');
        // Nonexistent certificate returns 404 view, not 302 login redirect!
        $response->assertStatus(404);
    }

    /**
     * Verify subscription public catalog and calculate endpoints.
     */
    public function test_subscription_catalog_and_calculate_endpoints()
    {
        $catalogRes = $this->getJson('/api/v1/subscriptions/catalog');
        $catalogRes->assertStatus(200);
        $catalogRes->assertJsonPath('ok', true);
        $this->assertArrayHasKey('catalog', $catalogRes->json());

        $calcRes = $this->postJson('/api/v1/subscriptions/calculate', [
            'plan' => 'growth',
            'months' => 12,
        ]);
        $calcRes->assertStatus(200);
        $calcRes->assertJsonPath('ok', true);
    }

    /**
     * Point 1: School Governance API endpoints authorization.
     */
    public function test_school_governance_api_access_control()
    {
        // 1. Unprivileged student calling suspend => 403
        $this->actingAs($this->studentA);
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/suspend", [
            'reason' => 'Unauthorized attempt',
        ]);
        $res->assertStatus(403);

        // 2. School owner of School A calling suspend on School A => 403 (only software_owner / super_admin can suspend schools)
        $this->actingAs($this->schoolOwnerA);
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/suspend", [
            'reason' => 'Self suspend attempt',
        ]);
        $res->assertStatus(403);

        // 3. Software Owner calling suspend on School A => 200
        $this->actingAs($this->softwareOwner);
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/suspend", [
            'reason' => 'Administrative suspension audit test',
        ]);
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);
        $this->assertEquals('suspended', $this->schoolA->fresh()->status);

        // 4. Software Owner calling activate on School A => 200
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/activate");
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);
        $this->assertEquals('active', $this->schoolA->fresh()->status);

        // 5. School Owner B trying to toggle result-gate on School A => 403 Forbidden!
        $this->actingAs($this->schoolOwnerB);
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/result-gate", [
            'release' => true,
        ]);
        $res->assertStatus(403);

        // 6. School Owner A toggling result-gate on School A => 200 OK
        $this->actingAs($this->schoolOwnerA);
        $res = $this->postJson("/api/v1/schools/{$this->schoolA->id}/result-gate", [
            'release' => true,
        ]);
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);

        // 7. School Owner B trying to read telemetry of School A => 403 Forbidden!
        $this->actingAs($this->schoolOwnerB);
        $res = $this->getJson("/api/v1/schools/{$this->schoolA->id}/telemetry");
        $res->assertStatus(403);

        // 8. School Owner A reading telemetry of School A => 200 OK
        $this->actingAs($this->schoolOwnerA);
        $res = $this->getJson("/api/v1/schools/{$this->schoolA->id}/telemetry");
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);
    }

    /**
     * Point 2: Credential Management API endpoints authorization.
     */
    public function test_credential_api_access_control()
    {
        // Student attempting to access census => 403
        $this->actingAs($this->studentA);
        $res = $this->getJson('/api/v1/credentials/census');
        $res->assertStatus(403);

        // Student attempting to reset password => 403
        $res = $this->postJson("/api/v1/credentials/{$this->teacherA->id}/reset-password");
        $res->assertStatus(403);

        // Student attempting to toggle status => 403
        $res = $this->postJson("/api/v1/credentials/{$this->teacherA->id}/toggle-status");
        $res->assertStatus(403);

        // Teacher attempting to access census => 403
        $this->actingAs($this->teacherA);
        $res = $this->getJson('/api/v1/credentials/census');
        $res->assertStatus(403);

        // School Owner A accessing census => 200
        $this->actingAs($this->schoolOwnerA);
        $res = $this->getJson('/api/v1/credentials/census');
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);

        // School Owner A cannot manage user of School B => 403
        $res = $this->postJson("/api/v1/credentials/{$this->teacherB->id}/reset-password");
        $res->assertStatus(403);
    }

    /**
     * Point 9: Subscription API revenue and storeInvoice endpoints authorization.
     */
    public function test_subscription_api_access_control()
    {
        // 1. Student accessing revenue => 403
        $this->actingAs($this->studentA);
        $res = $this->getJson('/api/v1/subscriptions/revenue');
        $res->assertStatus(403);

        // 2. School Owner accessing platform wide revenue => 403
        $this->actingAs($this->schoolOwnerA);
        $res = $this->getJson('/api/v1/subscriptions/revenue');
        $res->assertStatus(403);

        // 3. Software Owner accessing revenue => 200
        $this->actingAs($this->softwareOwner);
        $res = $this->getJson('/api/v1/subscriptions/revenue');
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);

        // 4. School Owner attempting to store a platform invoice => 403
        $this->actingAs($this->schoolOwnerA);
        $res = $this->postJson('/api/v1/subscriptions/invoices', [
            'school_id' => $this->schoolA->id,
            'plan' => 'growth',
            'months' => 6,
        ]);
        $res->assertStatus(403);

        // 5. Software Owner storing an invoice => 201
        $this->actingAs($this->softwareOwner);
        $res = $this->postJson('/api/v1/subscriptions/invoices', [
            'school_id' => $this->schoolA->id,
            'plan' => 'growth',
            'months' => 6,
            'payment_method' => 'wire',
            'transaction_ref' => 'REF-VERIFY-123',
        ]);
        $res->assertStatus(201);
        $res->assertJsonPath('ok', true);

        // 6. Student attempting to renew subscription => 403
        $this->actingAs($this->studentA);
        $res = $this->postJson('/api/v1/subscriptions/renew', [
            'plan' => 'growth',
            'months' => 3,
        ]);
        $res->assertStatus(403);

        // 7. School Owner renewing subscription => 200
        TenantContext::setSchoolId($this->schoolA->id);
        $this->actingAs($this->schoolOwnerA);
        $res = $this->postJson('/api/v1/subscriptions/renew', [
            'plan' => 'growth',
            'months' => 3,
            'payment_method' => 'card',
            'transaction_ref' => 'TXN-RENEW-VERIFY',
        ]);
        $res->assertStatus(200);
        $res->assertJsonPath('ok', true);
    }

    /**
     * Point 3: Timetable record destroy route is protected by teamSA middleware.
     */
    public function test_timetable_destroy_route_is_protected()
    {
        // Student attempting to delete timetable record => 403 or redirect to login via teamSA
        $this->actingAs($this->studentA);
        $response = $this->delete('/timetables/records/9999');
        $this->assertTrue(in_array($response->status(), [403, 302]));
        if ($response->status() === 302) {
            $response->assertRedirect(route('login'));
        }
    }

    /**
     * Point 5: PaymentRepo::getAllMyReceipts queries receipts instead of payment_records.
     */
    public function test_payment_repo_get_all_my_receipts_operates_without_sql_crash()
    {
        TenantContext::setSchoolId($this->schoolA->id);
        $repo = app(PaymentRepo::class);

        // Calling getAllMyReceipts with a test pr_id should return an Eloquent Collection and NOT throw SQL Unknown column 'pr_id'
        $receipts = $repo->getAllMyReceipts(99999);
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $receipts);
    }

    /**
     * Point 4 & Point 10: Multi-tenant isolation in Librarian circulation and Principal communications.
     */
    public function test_multitenant_isolation_in_librarian_and_principal()
    {
        // 1. Librarian of School A at circulation desk
        TenantContext::setSchoolId($this->schoolA->id);
        $this->actingAs($this->librarianA);

        $response = $this->get('/librarian/circulation');
        $response->assertStatus(200);
        $studentsInView = $response->viewData('students');

        // Must include studentA (School A) and MUST NOT include studentB (School B)
        $this->assertTrue($studentsInView->contains('id', $this->studentA->id));
        $this->assertFalse($studentsInView->contains('id', $this->studentB->id));

        // 2. Librarian of School A attempting to issue book to studentB (School B) => blocked!
        $book = Book::firstOrCreate(
            ['name' => 'Isolation Test Book', 'school_id' => $this->schoolA->id],
            ['total_copies' => 5, 'issued_copies' => 0]
        );

        $issueRes = $this->post('/librarian/circulation/issue', [
            'book_id' => $book->id,
            'user_id' => $this->studentB->id,
            'duration_days' => 14,
        ]);
        $issueRes->assertSessionHas('flash_danger');
        $this->assertEquals(0, BookRequest::where('user_id', $this->studentB->id)->where('book_id', $book->id)->count());

        // 3. Principal of School A at communications desk
        $this->actingAs($this->principalA);
        $commRes = $this->get('/principal/communications');
        $commRes->assertStatus(200);
        $teachersInView = $commRes->viewData('teachers');

        // Must include teacherA and MUST NOT include teacherB
        $this->assertTrue($teachersInView->contains('id', $this->teacherA->id));
        $this->assertFalse($teachersInView->contains('id', $this->teacherB->id));
    }

    /**
     * Multiple round-trip endpoint verification across panels.
     */
    public function test_multiple_roundtrip_verification_across_panels()
    {
        TenantContext::setSchoolId($this->schoolA->id);

        // Round 1: Principal Dashboard & Subpages
        $this->actingAs($this->principalA);
        $this->get('/principal/dashboard')->assertStatus(200);
        $this->get('/principal/academics')->assertStatus(200);
        $this->get('/principal/communications')->assertStatus(200);
        $this->get('/principal/approvals')->assertStatus(200);
        $this->get('/principal/discipline')->assertStatus(200);

        // Round 2: School Owner Dashboard & Subpages
        $this->actingAs($this->schoolOwnerA);
        $this->get('/owner/dashboard')->assertStatus(200);
        $this->get('/owner/finances')->assertStatus(200);
        $this->get('/owner/academics')->assertStatus(200);
        $this->get('/owner/directives')->assertStatus(200);
        $this->get('/owner/faculty')->assertStatus(200);
        $this->get('/owner/subscription')->assertStatus(200);

        // Round 3: Librarian Dashboard & Subpages
        $this->actingAs($this->librarianA);
        $this->get('/librarian/dashboard')->assertStatus(200);
        $this->get('/librarian/books')->assertStatus(200);
        $this->get('/librarian/circulation')->assertStatus(200);

        // Round 4: Software Owner Platform Cockpit
        $this->actingAs($this->softwareOwner);
        $this->get('/software-owner/dashboard')->assertStatus(200);
        $this->get('/software-owner/organizations')->assertStatus(200);
        $this->get('/software-owner/subscriptions')->assertStatus(200);
        $this->get('/software-owner/account-managers')->assertStatus(200);
    }
}
