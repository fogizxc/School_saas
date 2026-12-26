<?php

namespace Tests\Feature;

use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SoftwareOwnerAndAccountManagerTest extends TestCase
{
    use DatabaseTransactions;

    protected $softwareOwner;
    protected $accountManager;
    protected $schoolOwner;
    protected $teacher;
    protected $student;
    protected $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::first();
        if (!$this->school) {
            $this->school = School::create([
                'name' => 'Lumora Test Academy',
                'slug' => 'lumora-test-academy',
                'code' => 'LUM-TEST',
                'email' => 'admin@lumoratest.edu',
                'status' => 'active',
                'subscription_plan' => 'growth',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addDays(60),
            ]);
        }

        // Software Owner (super_admin)
        $this->softwareOwner = User::where('user_type', 'super_admin')->first();
        if (!$this->softwareOwner) {
            $this->softwareOwner = User::create([
                'name' => 'Platform Software Owner',
                'username' => 'software_owner_test',
                'email' => 'owner@platform.lumora.edu',
                'user_type' => 'super_admin',
                'password' => bcrypt('password123'),
                'code' => 'SWO-001',
            ]);
        }

        // Account Manager
        $this->accountManager = User::where('user_type', 'account_manager')->first();
        if (!$this->accountManager) {
            $this->accountManager = User::create([
                'name' => 'Jane Account Manager',
                'username' => 'account_mgr_test',
                'email' => 'acm_test@lumora.edu',
                'user_type' => 'account_manager',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'ACM-001',
            ]);
        }

        // School Owner
        $this->schoolOwner = User::where('user_type', 'school_owner')->first();
        if (!$this->schoolOwner) {
            $this->schoolOwner = User::create([
                'name' => 'Sir Arthur Sterling',
                'username' => 'proprietor_test',
                'email' => 'owner_test@lumoratest.edu',
                'user_type' => 'school_owner',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'OWN-TEST',
            ]);
        }
        $this->schoolOwner->school_id = $this->school->id;
        $this->schoolOwner->save();

        // Teacher
        $this->teacher = User::where('user_type', 'teacher')->first();
        if (!$this->teacher) {
            $this->teacher = User::create([
                'name' => 'Professor David',
                'username' => 'teacher_test',
                'email' => 'teacher_test@lumoratest.edu',
                'user_type' => 'teacher',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'TCH-TEST',
            ]);
        }

        // Student
        $this->student = User::where('user_type', 'student')->first();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SOFTWARE OWNER TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_software_owner_dashboard_loads_with_metrics_and_revenue()
    {
        $this->actingAs($this->softwareOwner);

        $response = $this->get(route('software_owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Platform Command Centre');
        $response->assertSee('Organizations');
        $response->assertSee('Subscriptions');
        $response->assertSee('Revenue');
    }

    public function test_software_owner_organizations_page_and_filtering()
    {
        $this->actingAs($this->softwareOwner);

        $response = $this->get(route('software_owner.organizations', ['search' => $this->school->name]));

        $response->assertStatus(200);
        $response->assertSee('Organizations');
        $response->assertSee($this->school->name);
    }

    public function test_software_owner_can_suspend_and_activate_school()
    {
        $this->actingAs($this->softwareOwner);

        // Suspend
        $resSuspend = $this->post(route('software_owner.schools.suspend', $this->school->id));
        $resSuspend->assertSessionHas('flash_success');
        $this->assertEquals('suspended', $this->school->fresh()->status);

        // Activate
        $resActivate = $this->post(route('software_owner.schools.activate', $this->school->id));
        $resActivate->assertSessionHas('flash_success');
        $this->assertEquals('active', $this->school->fresh()->status);
    }

    public function test_software_owner_subscriptions_management_and_create_invoice()
    {
        $this->actingAs($this->softwareOwner);

        $response = $this->get(route('software_owner.subscriptions'));
        $response->assertStatus(200);
        $response->assertSee('Subscription Management');

        // Create subscription invoice
        $postData = [
            'school_id' => $this->school->id,
            'plan' => 'premium',
            'months' => 3,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'TXN-SWO-999',
            'billing_period_start' => Carbon::now()->toDateString(),
            'notes' => 'Custom subscription invoice from Software Owner',
        ];

        $resInvoice = $this->post(route('software_owner.subscriptions.invoice'), $postData);
        $resInvoice->assertSessionHas('flash_success');

        $invoice = SubscriptionInvoice::where('transaction_ref', 'TXN-SWO-999')->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('premium', $invoice->plan);
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals('premium', $this->school->fresh()->subscription_plan);
    }

    public function test_software_owner_can_mark_invoice_paid_and_overdue()
    {
        $this->actingAs($this->softwareOwner);

        $invoice = SubscriptionInvoice::create([
            'school_id' => $this->school->id,
            'invoice_number' => 'LUM-TEST-INV-1',
            'plan' => 'growth',
            'amount' => 4999.00,
            'currency' => 'INR',
            'status' => 'pending',
            'billing_period_start' => Carbon::now(),
            'billing_period_end' => Carbon::now()->addMonth(),
        ]);

        // Mark paid
        $resPaid = $this->post(route('software_owner.subscriptions.paid', $invoice->id));
        $resPaid->assertSessionHas('flash_success');
        $this->assertEquals('paid', $invoice->fresh()->status);

        // Mark overdue
        $resOverdue = $this->post(route('software_owner.subscriptions.overdue', $invoice->id));
        $resOverdue->assertSessionHas('flash_success');
        $this->assertEquals('overdue', $invoice->fresh()->status);
    }

    public function test_software_owner_can_create_and_manage_account_managers()
    {
        $this->actingAs($this->softwareOwner);

        $response = $this->get(route('software_owner.account_managers'));
        $response->assertStatus(200);
        $response->assertSee('Account Managers');

        // Create new Account Manager
        $newEmail = 'acm_' . time() . '@platform.lumora.edu';
        $postData = [
            'name' => 'Michael Scott',
            'email' => $newEmail,
            'phone' => '9876543210',
            'school_id' => $this->school->id,
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ];

        $resCreate = $this->post(route('software_owner.account_managers.create'), $postData);
        $resCreate->assertSessionHas('flash_success');

        $createdManager = User::where('email', $newEmail)->first();
        $this->assertNotNull($createdManager);
        $this->assertEquals('account_manager', $createdManager->user_type);

        // Reset password
        $resReset = $this->post(route('software_owner.account_managers.reset_password', $createdManager->id), [
            'password' => 'newsecret999',
            'password_confirmation' => 'newsecret999',
        ]);
        $resReset->assertSessionHas('flash_success');

        // Toggle status
        $resToggle = $this->post(route('software_owner.account_managers.toggle', $createdManager->id));
        $resToggle->assertSessionHas('flash_success');
    }

    public function test_software_owner_revenue_analytics_and_audit_log()
    {
        $this->actingAs($this->softwareOwner);

        $resRevenue = $this->get(route('software_owner.revenue'));
        $resRevenue->assertStatus(200);
        $resRevenue->assertSee('Revenue Analytics');

        $resAudit = $this->get(route('software_owner.audit_log'));
        $resAudit->assertStatus(200);
        $resAudit->assertSee('Platform Audit Log');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ACCOUNT MANAGER TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_account_manager_dashboard_loads_with_managed_roles_metrics()
    {
        $this->actingAs($this->accountManager);

        $response = $this->get(route('account_manager.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Credential Operations');
        $response->assertSee('Manage Credentials');
        $response->assertSee('Audit Log');
    }

    public function test_account_manager_can_view_and_filter_credentials()
    {
        $this->actingAs($this->accountManager);

        $response = $this->get(route('account_manager.credentials'));

        $response->assertStatus(200);
        $response->assertSee('Manage Credentials');
    }

    public function test_account_manager_can_create_credentials_for_school_roles()
    {
        $this->actingAs($this->accountManager);

        $email = 'new_teacher_' . time() . '@lumoratest.edu';
        $postData = [
            'school_id' => $this->school->id,
            'user_type' => 'teacher',
            'name' => 'Alice Teacher',
            'email' => $email,
            'phone' => '9988776655',
            'password' => 'temporaryPass123',
            'password_confirmation' => 'temporaryPass123',
        ];

        $res = $this->post(route('account_manager.credentials.create'), $postData);
        $res->assertSessionHas('flash_success');

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertEquals('teacher', $user->user_type);
        $this->assertTrue((bool)$user->must_change_password);

        // Check audit log — bypass school scope since account manager may differ in school_id
        $log = CredentialAuditLog::withoutGlobalScopes()->where('target_user_id', $user->id)->first();
        $this->assertNotNull($log);
        $this->assertEquals('created', $log->action);
    }

    public function test_account_manager_can_reset_password_for_school_user()
    {
        $this->actingAs($this->accountManager);

        $res = $this->post(route('account_manager.credentials.reset_password', $this->teacher->id), [
            'password' => 'brandNewPass123',
            'password_confirmation' => 'brandNewPass123',
        ]);

        $res->assertSessionHas('flash_success');
        $this->assertTrue((bool)$this->teacher->fresh()->must_change_password);
    }

    public function test_account_manager_can_force_reset_and_bulk_create_credentials()
    {
        $this->actingAs($this->accountManager);

        // Force reset
        $resForce = $this->post(route('account_manager.credentials.force_reset', $this->teacher->id));
        $resForce->assertJson(['ok' => true]);

        // Bulk create
        $bulkPrefix = 'batchstu' . rand(100, 999);
        $resBulk = $this->post(route('account_manager.credentials.bulk_create'), [
            'school_id' => $this->school->id,
            'user_type' => 'student',
            'count' => 3,
            'name_prefix' => $bulkPrefix,
        ]);

        $resBulk->assertJson(['ok' => true]);
        $this->assertCount(3, $resBulk->json('created'));
    }

    public function test_account_manager_strictly_cannot_reset_software_owner()
    {
        $this->actingAs($this->accountManager);

        $res = $this->post(route('account_manager.credentials.reset_password', $this->softwareOwner->id), [
            'password' => 'hackedPassword123',
            'password_confirmation' => 'hackedPassword123',
        ]);

        $res->assertSessionHas('flash_danger');
    }

    public function test_account_manager_strictly_cannot_reset_other_account_managers()
    {
        $this->actingAs($this->accountManager);

        $otherManager = User::create([
            'name' => 'Other Manager',
            'email' => 'other_acm_' . time() . '@lumora.edu',
            'user_type' => 'account_manager',
            'password' => bcrypt('password123'),
            'code' => 'ACM-999',
        ]);

        $res = $this->post(route('account_manager.credentials.reset_password', $otherManager->id), [
            'password' => 'hackedPassword123',
            'password_confirmation' => 'hackedPassword123',
        ]);

        $res->assertSessionHas('flash_danger');
    }

    public function test_software_owner_can_create_and_manage_school_owners()
    {
        $this->actingAs($this->softwareOwner);

        $soEmail = 'proprietor_' . time() . '@institution.test';
        $resCreate = $this->post(route('software_owner.school_owners.create'), [
            'name'                  => 'Chancellor David Sterling',
            'email'                 => $soEmail,
            'phone'                 => '9988771122',
            'school_id'             => $this->school->id,
            'password'              => 'sterlingPass123',
            'password_confirmation' => 'sterlingPass123',
        ]);
        $resCreate->assertSessionHas('flash_success');

        $createdSO = User::where('email', $soEmail)->first();
        $this->assertNotNull($createdSO);
        $this->assertEquals('school_owner', $createdSO->user_type);
        $this->assertEquals($this->school->id, $createdSO->school_id);

        // Reset password
        $resReset = $this->post(route('software_owner.school_owners.reset_password', $createdSO->id), [
            'password'              => 'newSterling999',
            'password_confirmation' => 'newSterling999',
        ]);
        $resReset->assertSessionHas('flash_success');

        // Toggle status
        $resToggle = $this->post(route('software_owner.school_owners.toggle', $createdSO->id));
        $resToggle->assertSessionHas('flash_success');
    }

    public function test_account_manager_strictly_cannot_reset_school_owner()
    {
        $this->actingAs($this->accountManager);

        $res = $this->post(route('account_manager.credentials.reset_password', $this->schoolOwner->id), [
            'password'              => 'hijackAttempt123',
            'password_confirmation' => 'hijackAttempt123',
        ]);

        $res->assertSessionHas('flash_danger');
    }

    public function test_non_authorized_user_cannot_access_software_owner_or_account_manager()
    {
        $this->actingAs($this->teacher);

        $resSWO = $this->get(route('software_owner.dashboard'));
        $this->assertTrue(in_array($resSWO->getStatusCode(), [302, 403]));

        $resACM = $this->get(route('account_manager.dashboard'));
        $this->assertTrue(in_array($resACM->getStatusCode(), [302, 403]));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SCHOOL OWNER SUBSCRIPTION & RENEWAL SYNCHRONIZATION TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_school_owner_can_view_subscription_page_and_renew_license()
    {
        $this->actingAs($this->schoolOwner);

        $resPage = $this->get(route('owner.subscription'));
        $resPage->assertStatus(200);
        $resPage->assertSee('CURRENT PLAN');
        $resPage->assertSee('Institutional License');
        $resPage->assertSee('Subscription Billing Ledger');

        // Renew subscription for 12 months under ultimate tier
        $renewData = [
            'plan' => 'ultimate',
            'months' => 12,
            'payment_method' => 'card',
            'transaction_ref' => 'CARD-CHANCELLOR-2026',
        ];

        $resRenew = $this->post(route('owner.subscription.renew'), $renewData);
        $resRenew->assertRedirect(route('owner.subscription'));
        $resRenew->assertSessionHas('flash_success');

        $school = $this->school->fresh();
        $this->assertEquals('ultimate', $school->subscription_plan);
        $this->assertEquals('active', $school->subscription_status);
        $this->assertTrue($school->subscription_expires_at->isFuture());

        // Verify invoice was generated
        $inv = SubscriptionInvoice::where('transaction_ref', 'CARD-CHANCELLOR-2026')->first();
        $this->assertNotNull($inv);
        $this->assertEquals('ultimate', $inv->plan);
        $this->assertEquals('paid', $inv->status);
        $this->assertEquals($this->schoolOwner->id, $inv->renewed_by);
    }

    public function test_school_owner_renewal_syncs_to_software_owner_panel()
    {
        // 1. School Owner renews license
        $this->actingAs($this->schoolOwner);
        $this->post(route('owner.subscription.renew'), [
            'plan' => 'enterprise',
            'months' => 6,
            'payment_method' => 'upi',
            'transaction_ref' => 'UPI-SYNC-CHECK-001',
        ]);

        // 2. Software Owner views subscriptions and revenue
        $this->actingAs($this->softwareOwner);

        $resSubs = $this->get(route('software_owner.subscriptions'));
        $resSubs->assertStatus(200);
        $resSubs->assertSee('UPI-SYNC-CHECK-001');
        $resSubs->assertSee('Enterprise');

        $resRev = $this->get(route('software_owner.revenue'));
        $resRev->assertStatus(200);
    }

    public function test_bulk_creation_strictly_rejects_non_students()
    {
        $this->actingAs($this->accountManager);

        $res = $this->post(route('account_manager.credentials.bulk_create'), [
            'school_id' => $this->school->id,
            'user_type' => 'teacher',
            'count' => 3,
            'name_prefix' => 'BadBulkTeacher',
        ]);

        $res->assertSessionHasErrors(['user_type']);
    }

    public function test_bulk_creation_enrolls_students_in_specified_class()
    {
        $this->actingAs($this->accountManager);

        $class = \App\Models\MyClass::firstOrCreate(
            ['name' => 'Grade 8 Alpha', 'school_id' => $this->school->id],
            ['class_type_id' => 1]
        );

        $res = $this->post(route('account_manager.credentials.bulk_create'), [
            'school_id' => $this->school->id,
            'user_type' => 'student',
            'class_id' => $class->id,
            'count' => 2,
            'name_prefix' => 'AlphaCadet',
        ]);

        $res->assertJson(['ok' => true]);
        $data = $res->json();
        $this->assertEquals(2, $data['count']);
        $this->assertEquals('Grade 8 Alpha', $data['class_name']);

        $studentId = $data['created'][0]['id'];
        $sr = \App\Models\StudentRecord::withoutGlobalScopes()->where('user_id', $studentId)->first();
        $this->assertNotNull($sr);
        $this->assertEquals($class->id, $sr->my_class_id);
        $this->assertNotNull($sr->adm_no);
    }
}
