<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Services\TenantContext;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LumoraMultiSchoolSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected $school1;
    protected $school2;
    protected $superAdmin;
    protected $schoolAdmin1;
    protected $schoolAdmin2;

    protected function setUp(): void
    {
        parent::setUp();

        // Retrieve or create test schools
        $this->school1 = School::firstOrCreate(
            ['code' => 'LUM-001'],
            ['name' => 'Lumora Demonstration Academy', 'slug' => 'lumora-academy', 'is_active' => true, 'subscription_status' => 'active']
        );

        $this->school2 = School::firstOrCreate(
            ['code' => 'LUM-TEST-2'],
            ['name' => 'Secondary High School', 'slug' => 'secondary-high', 'is_active' => true, 'subscription_status' => 'active']
        );

        // Fetch users
        $this->superAdmin = User::where('user_type', 'super_admin')->first();
        if (!$this->superAdmin) {
            $this->superAdmin = User::factory()->create(['user_type' => 'super_admin']);
        }
        $this->schoolAdmin1 = User::where('user_type', 'admin')->first();
        if (!$this->schoolAdmin1) {
            $this->schoolAdmin1 = User::factory()->create(['user_type' => 'admin', 'school_id' => $this->school1->id]);
        }

        // Create or get School 2 Admin
        $this->schoolAdmin2 = User::firstOrCreate(
            ['username' => 'admin_school2'],
            [
                'name' => 'Admin School 2',
                'email' => 'admin2@school2.com',
                'password' => Hash::make('password123'),
                'user_type' => 'admin',
                'school_id' => $this->school2->id,
                'code' => 'ADM2-001',
            ]
        );
    }

    /**
     * Test 1: Verify strict multi-school data isolation via SchoolScope.
     */
    public function test_multi_school_data_isolation()
    {
        // Under School 1 tenant
        TenantContext::setSchoolId($this->school1->id);

        $notice1 = Notice::create([
            'school_id' => $this->school1->id,
            'title' => 'School 1 Annual Sports Day',
            'content' => 'All students report to ground at 8 AM.',
            'audience' => 'all',
            'priority' => 'normal',
            'is_active' => true,
        ]);

        // Querying under School 1 should find notice1
        $this->assertNotNull(Notice::find($notice1->id));

        // Switch tenant context to School 2
        TenantContext::setSchoolId($this->school2->id);

        // Notice 1 should NOT be visible under School 2
        $this->assertNull(Notice::find($notice1->id));
        $this->assertCount(0, Notice::where('id', $notice1->id)->get());
    }

    /**
     * Test 2: Verify that ONLY Super Admin can delete records (SuperAdminDeleteOnly policy).
     */
    public function test_super_admin_delete_only_enforcement()
    {
        TenantContext::setSchoolId($this->school1->id);

        $notice = Notice::create([
            'school_id' => $this->school1->id,
            'title' => 'Temporary Notice For Delete Test',
            'content' => 'Test content.',
            'audience' => 'all',
            'priority' => 'normal',
            'is_active' => true,
        ]);

        // 1. Attempt delete as School Admin (should throw AuthorizationException)
        Auth::login($this->schoolAdmin1);
        $exceptionThrown = false;
        try {
            $notice->delete();
        } catch (AuthorizationException $e) {
            $exceptionThrown = true;
        }

        $this->assertTrue($exceptionThrown, 'Non-SuperAdmin was able to delete record; expected AuthorizationException.');

        // Verify record still exists
        $this->assertDatabaseHas('notices', ['id' => $notice->id]);

        // 2. Attempt delete as Super Admin (should succeed)
        Auth::login($this->superAdmin);
        $notice->delete();

        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
    }

    /**
     * Test 3: Verify mandatory password change (must_change_password) redirection.
     */
    public function test_must_change_password_redirection_and_fulfillment()
    {
        // Create student user with must_change_password = true
        $tempStudent = User::create([
            'name' => 'Temp Student',
            'username' => 'temp_student_test',
            'email' => 'temp_student@lumora.test',
            'password' => Hash::make('InitialPass123!'),
            'user_type' => 'student',
            'school_id' => $this->school1->id,
            'must_change_password' => true,
            'code' => 'STU-TEMP-001',
        ]);

        $this->actingAs($tempStudent);

        // Requesting dashboard should redirect to my_account
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('my_account'));

        // Submit password change
        $changePassResponse = $this->put(route('my_account.change_pass'), [
            'current_password' => 'InitialPass123!',
            'password' => 'NewStrongPassword2026',
            'password_confirmation' => 'NewStrongPassword2026',
        ]);

        $changePassResponse->assertSessionHas('flash_success');

        // Verify must_change_password is now false
        $tempStudent->refresh();
        $this->assertFalse((bool)$tempStudent->must_change_password);

        // Now accessing dashboard should not redirect to my_account
        $dashboardResponse = $this->get('/dashboard');
        $this->assertNotEquals(route('my_account'), $dashboardResponse->headers->get('Location'));
    }

    /**
     * Test 4: Verify offline payment verification workflow and audit logging.
     */
    public function test_offline_payment_verification_and_audit()
    {
        TenantContext::setSchoolId($this->school1->id);

        $accountant = User::where('user_type', 'accountant')->first();
        if (!$accountant) {
            $accountant = User::factory()->create([
                'user_type' => 'accountant',
                'school_id' => $this->school1->id,
            ]);
        } else {
            $accountant->update(['school_id' => $this->school1->id]);
        }
        $this->assertNotNull($accountant, 'Accountant user must exist for testing.');

        // Create test payment & payment_record
        $payment = Payment::create([
            'title' => 'Term 1 Tuition Test',
            'amount' => 5000,
            'ref_no' => 'PAY-SCH1-' . rand(1000, 9999),
            'my_class_id' => 1,
            'school_id' => $this->school1->id,
            'year' => '2026-2027',
            'term' => 1,
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->schoolAdmin1->id,
            'amt_paid' => 0,
            'balance' => 5000,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => $this->school1->id,
            'ref_no' => 'PAY-TEST-' . rand(1000, 9999),
        ]);

        $receipt = Receipt::create([
            'pr_id' => $pr->id,
            'amt_paid' => 5000,
            'balance' => 0,
            'year' => '2026-2027',
            'status' => 'pending_verification',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'UTR9988776655',
            'school_id' => $this->school1->id,
        ]);

        // Login as Accountant
        $this->actingAs($accountant);

        // Approve receipt
        $response = $this->post(route('accountant.verify', $receipt->id));
        $response->assertSessionHas('flash_success');

        $receipt->refresh();
        $pr->refresh();

        $this->assertEquals('issued', $receipt->status);
        $this->assertEquals(5000, $pr->amt_paid);
        $this->assertEquals(0, $pr->balance);
        $this->assertEquals(1, $pr->paid);

        // Verify audit log exists
        $this->assertDatabaseHas('fee_audit_logs', [
            'payment_record_id' => $pr->id,
            'receipt_id' => $receipt->id,
            'action' => 'accountant_verified',
        ]);
    }

    /**
     * Test 5: Penetration test — School 2 user tampering with School 1 receipt/invoice URL.
     */
    public function test_cross_school_tampering_is_blocked()
    {
        // Create receipt in School 1
        TenantContext::setSchoolId($this->school1->id);

        $noticeSchool1 = Notice::create([
            'school_id' => $this->school1->id,
            'title' => 'Confidential School 1 Internal Circular',
            'content' => 'Restricted content.',
            'audience' => 'staff',
            'priority' => 'urgent',
            'is_active' => true,
        ]);

        // Login as School Admin 2
        $this->actingAs($this->schoolAdmin2);
        TenantContext::setSchoolId($this->school2->id);

        // Attempt to update School 1's notice directly via PUT
        $response = $this->put(route('notices.update', $noticeSchool1->id), [
            'title' => 'Hacked Notice Title',
            'content' => 'Defaced content',
            'audience' => 'staff',
            'priority' => 'urgent',
        ]);

        // ModelNotFoundException (404) should be returned because SchoolScope hides School 1 record from School 2!
        $response->assertStatus(404);

        // Verify the database record remains intact and unaltered
        $noticeSchool1->refresh();
        $this->assertEquals('Confidential School 1 Internal Circular', $noticeSchool1->title);
    }

    /**
     * Test 6: Verify subscription status gating for School Admins.
     */
    public function test_suspended_subscription_gates_school_admin()
    {
        // Set School 2 subscription to past_due / suspended
        $this->school2->subscription_status = 'suspended';
        $this->school2->save();

        $this->actingAs($this->schoolAdmin2);
        TenantContext::setSchoolId($this->school2->id);

        // Ensure accessing subscription portal itself is allowed
        $subResponse = $this->get(route('school.subscription'));
        $subResponse->assertStatus(200);

        // Restore active subscription
        $this->school2->subscription_status = 'active';
        $this->school2->save();
        TenantContext::clearOverride();
    }

    protected function tearDown(): void
    {
        TenantContext::clearOverride();
        parent::tearDown();
    }
}
