<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\CredentialAuditLog;
use App\Services\SubscriptionService;
use App\Services\CredentialManagementService;
use App\Services\SchoolGovernanceService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchitectureSeparationTest extends TestCase
{
    protected School $school;
    protected User $softwareOwner;
    protected User $accountManager;
    protected User $schoolOwner;
    protected User $teacher;

    protected SubscriptionService $subscriptionService;
    protected CredentialManagementService $credentialService;
    protected SchoolGovernanceService $governanceService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionService = app(SubscriptionService::class);
        $this->credentialService   = app(CredentialManagementService::class);
        $this->governanceService   = app(SchoolGovernanceService::class);

        // Setup base school
        $this->school = School::firstOrCreate(
            ['slug' => 'lumora-architecture-test'],
            [
                'name'                    => 'Lumora Architectural Academy',
                'status'                  => 'active',
                'subscription_plan'       => 'growth',
                'subscription_status'     => 'active',
                'subscription_expires_at' => Carbon::now()->addMonths(6),
                'result_gate_released'    => false,
            ]
        );

        // Setup users
        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'owner.arch@lumora.test'],
            [
                'name'      => 'Platform Arch Architect',
                'username'  => 'arch_owner',
                'user_type' => 'super_admin',
                'password'  => bcrypt('secret123'),
                'code'      => 'ARC-SO-01',
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['email' => 'manager.arch@lumora.test'],
            [
                'name'      => 'Lead Account Operator',
                'username'  => 'arch_acm',
                'user_type' => 'account_manager',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret123'),
                'code'      => 'ARC-AM-01',
            ]
        );

        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'chancellor.arch@lumora.test'],
            [
                'name'      => 'Chancellor Sterling Arch',
                'username'  => 'arch_chancellor',
                'user_type' => 'school_owner',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret123'),
                'code'      => 'ARC-SO-02',
            ]
        );

        $this->teacher = User::firstOrCreate(
            ['email' => 'faculty.arch@lumora.test'],
            [
                'name'      => 'Prof. Gabriel Vance',
                'username'  => 'arch_teacher',
                'user_type' => 'teacher',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret123'),
                'code'      => 'ARC-TC-01',
            ]
        );
    }

    protected function tearDown(): void
    {
        \App\Models\TermResultRelease::where('school_id', $this->school->id)->delete();
        \App\Models\SubscriptionInvoice::where('school_id', $this->school->id)->delete();
        \App\Models\CredentialAuditLog::where('school_id', $this->school->id)->delete();
        User::where('school_id', $this->school->id)->whereNotIn('id', [
            $this->softwareOwner->id,
            $this->accountManager->id,
            $this->schoolOwner->id,
            $this->teacher->id,
        ])->delete();

        parent::tearDown();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. DOMAIN SERVICE: SUBSCRIPTION SERVICE TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_subscription_service_catalog_and_dynamic_calculations()
    {
        $catalog = $this->subscriptionService->getPlanCatalog();
        $this->assertIsArray($catalog);
        $this->assertArrayHasKey('starter', $catalog);
        $this->assertArrayHasKey('growth', $catalog);
        $this->assertArrayHasKey('premium', $catalog);
        $this->assertArrayHasKey('ultimate', $catalog);
        $this->assertArrayHasKey('enterprise', $catalog);

        // Calculation with discounts: 12 months should receive 20% discount
        $calc12 = $this->subscriptionService->calculateRenewal('ultimate', 12);
        $this->assertEquals('ultimate', $calc12['plan']);
        $this->assertEquals(12, $calc12['months']);
        $this->assertEquals(20.0, $calc12['discount_pct']);
        $this->assertLessThan($calc12['base_total'], $calc12['final_amount']);

        // Calculation with 1 month: 0% discount
        $calc1 = $this->subscriptionService->calculateRenewal('starter', 1);
        $this->assertEquals(0.0, $calc1['discount_pct']);
        $this->assertEquals($calc1['base_total'], $calc1['final_amount']);
    }

    public function test_subscription_service_institution_renewal_workflow()
    {
        $invoice = $this->subscriptionService->renewSchoolSubscription(
            $this->school,
            'mega',
            6,
            'upi',
            'TXN-ARCH-RENEW-01',
            $this->schoolOwner
        );

        $this->assertInstanceOf(SubscriptionInvoice::class, $invoice);
        $this->assertEquals('mega', $invoice->plan);
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals('TXN-ARCH-RENEW-01', $invoice->transaction_ref);

        $freshSchool = $this->school->fresh();
        $this->assertEquals('mega', $freshSchool->subscription_plan);
        $this->assertEquals('active', $freshSchool->subscription_status);
        $this->assertTrue($freshSchool->subscription_expires_at->isFuture());
    }

    public function test_subscription_service_financial_velocity_metrics()
    {
        $metrics = $this->subscriptionService->getRevenueMetrics();
        $this->assertArrayHasKey('current_month_mrr', $metrics);
        $this->assertArrayHasKey('last_month_mrr', $metrics);
        $this->assertArrayHasKey('total_revenue_ltm', $metrics);
        $this->assertArrayHasKey('annualized_arr', $metrics);
        $this->assertArrayHasKey('monthly_velocity', $metrics);
        $this->assertIsArray($metrics['monthly_velocity']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. DOMAIN SERVICE: CREDENTIAL MANAGEMENT SERVICE TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_credential_service_cadre_census()
    {
        $census = $this->credentialService->getCadreCensus($this->school->id);
        $this->assertArrayHasKey('total_managed', $census);
        $this->assertArrayHasKey('breakdown', $census);
        $this->assertArrayHasKey('students', $census);
        $this->assertArrayHasKey('teachers', $census);
        $this->assertGreaterThanOrEqual(1, $census['teachers']);
    }

    public function test_credential_service_single_creation_and_force_reset()
    {
        // 1. Single Credential
        $targetUser = $this->credentialService->createCredential([
            'name'      => 'Evelyn Student',
            'email'     => 'evelyn_' . time() . '@lumora.test',
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'password'  => 'evelynPass123',
        ], $this->accountManager, $this->school->id);

        $this->assertInstanceOf(User::class, $targetUser);
        $this->assertEquals('student', $targetUser->user_type);
        $this->assertEquals($this->school->id, $targetUser->school_id);

        // 2. Emergency Force Reset
        $resetResult = $this->credentialService->forceResetPassword($targetUser, $this->accountManager);
        $this->assertTrue($resetResult['ok']);
        $this->assertNotEmpty($resetResult['temp_password']);
        $this->assertEquals($targetUser->id, $resetResult['user_id']);

        // 3. Security Boundary: Account Manager CANNOT reset Software Owner or School Owner
        $this->assertFalse($this->credentialService->canManage($this->accountManager, $this->softwareOwner));
        $this->assertFalse($this->credentialService->canManage($this->accountManager, $this->schoolOwner));
        $this->assertTrue($this->credentialService->canManage($this->softwareOwner, $this->schoolOwner));
    }

    public function test_credential_service_bulk_creation_bounded()
    {
        $bulk = $this->credentialService->bulkCreateCredentials(
            $this->school->id,
            'student',
            3,
            'Cadet Arch',
            $this->accountManager
        );

        $this->assertTrue($bulk['ok']);
        $this->assertEquals(3, $bulk['count']);
        $this->assertCount(3, $bulk['created']);
        $this->assertStringContainsString('Cadet Arch', $bulk['created'][0]['name']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. DOMAIN SERVICE: SCHOOL GOVERNANCE SERVICE TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_governance_service_telemetry_and_result_gate()
    {
        $telemetry = $this->governanceService->getGovernanceTelemetry($this->school);
        $this->assertEquals($this->school->id, $telemetry['school_id']);
        $this->assertArrayHasKey('governance_health_score', $telemetry);
        $this->assertArrayHasKey('operating_runway_months', $telemetry);
        $this->assertArrayHasKey('utilization_rate', $telemetry);

        // Toggle result gate release
        $this->governanceService->toggleResultGate($this->school, true, $this->schoolOwner);
        $telemetryAfterRelease = $this->governanceService->getGovernanceTelemetry($this->school);
        $this->assertTrue($telemetryAfterRelease['result_gate_released']);

        // Lock result gate
        $this->governanceService->toggleResultGate($this->school, false, $this->schoolOwner);
        $telemetryAfterLock = $this->governanceService->getGovernanceTelemetry($this->school);
        $this->assertFalse($telemetryAfterLock['result_gate_released']);
    }

    public function test_governance_service_suspension_and_reactivation()
    {
        $this->governanceService->suspendSchool($this->school, $this->softwareOwner, 'Billing compliance');
        $this->assertEquals('suspended', $this->school->fresh()->status);
        $this->assertEquals('canceled', $this->school->fresh()->subscription_status);

        $this->governanceService->activateSchool($this->school, $this->softwareOwner);
        $this->assertEquals('active', $this->school->fresh()->status);
        $this->assertEquals('active', $this->school->fresh()->subscription_status);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. REST API V1 INTEGRATION TESTS
    // ─────────────────────────────────────────────────────────────────────────

    public function test_api_v1_subscription_catalog_endpoint()
    {
        $this->actingAs($this->schoolOwner);

        $response = $this->getJson('/api/v1/subscriptions/catalog');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'ok',
            'data' => [
                'catalog',
                'active_rates',
                'capacity_caps',
            ],
        ]);
        $response->assertJsonPath('ok', true);
    }

    public function test_api_v1_subscription_calculate_endpoint()
    {
        $this->actingAs($this->schoolOwner);

        $response = $this->postJson('/api/v1/subscriptions/calculate', [
            'plan'   => 'ultimate',
            'months' => 12,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('ok', true);
        $response->assertJsonPath('data.discount_pct', 20);
    }

    public function test_api_v1_credentials_census_and_batch_endpoints()
    {
        $this->actingAs($this->accountManager);

        // Census API
        $censusRes = $this->getJson('/api/v1/credentials/census?school_id=' . $this->school->id);
        $censusRes->assertStatus(200);
        $censusRes->assertJsonPath('ok', true);

        // Batch API
        $batchRes = $this->postJson('/api/v1/credentials/batch', [
            'school_id'   => $this->school->id,
            'user_type'   => 'student',
            'count'       => 2,
            'name_prefix' => 'Api Scholar',
        ]);

        $batchRes->assertStatus(201);
        $batchRes->assertJsonPath('ok', true);
        $batchRes->assertJsonPath('data.count', 2);
    }

    public function test_api_v1_school_telemetry_and_result_gate_endpoints()
    {
        $this->actingAs($this->schoolOwner);

        // Telemetry API
        $resTelemetry = $this->getJson("/api/v1/schools/{$this->school->id}/telemetry");
        $resTelemetry->assertStatus(200);
        $resTelemetry->assertJsonPath('ok', true);
        $resTelemetry->assertJsonStructure([
            'ok',
            'data' => [
                'school_id',
                'governance_health_score',
                'operating_runway_months',
            ],
        ]);

        // Result Gate Toggle API
        $resGate = $this->postJson("/api/v1/schools/{$this->school->id}/result-gate", [
            'release' => true,
        ]);
        $resGate->assertStatus(200);
        $resGate->assertJsonPath('ok', true);
        $resGate->assertJsonPath('data.result_gate_released', true);
    }
}
