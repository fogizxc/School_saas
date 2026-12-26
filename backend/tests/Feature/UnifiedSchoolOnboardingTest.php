<?php

namespace Tests\Feature;

use App\Mail\SchoolOnboardingCredentialsMail;
use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\State;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UnifiedSchoolOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $softwareOwner;
    protected User $superAdmin;
    protected State $delhiState;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $password = Hash::make('lumora123');

        // Create or get Software Owner
        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'test_owner_swo@lumoracluster.com'],
            [
                'name'                 => 'Test Software Owner',
                'username'             => 'test_swo_' . rand(100, 999),
                'password'             => $password,
                'user_type'            => 'software_owner',
                'school_id'            => null,
                'code'                 => 'SWO-TEST',
                'must_change_password' => false,
            ]
        );

        // Create or get Super Admin
        $this->superAdmin = User::firstOrCreate(
            ['email' => 'test_sa_unified@lumoracluster.com'],
            [
                'name'                 => 'Test Super Admin',
                'username'             => 'test_sa_' . rand(100, 999),
                'password'             => $password,
                'user_type'            => 'super_admin',
                'school_id'            => null,
                'code'                 => 'SA-TEST',
                'must_change_password' => false,
            ]
        );

        // Ensure Delhi state exists
        $this->delhiState = State::firstOrCreate(
            ['name' => 'Delhi'],
            ['id' => 10]
        );
    }

    public function test_onboarding_form_loads_successfully_with_indian_states_for_software_owner()
    {
        $response = $this->actingAs($this->softwareOwner)
                         ->get(route('software_owner.onboard'));

        $response->assertStatus(200);
        $response->assertSee('Unified Institution Onboarding');
        $response->assertSee('Part 1: Educational Institution Profile');
        $response->assertSee('Part 2: School Owner');
        $response->assertSee('Part 3: Account Manager');
        $response->assertSee('Delhi');
    }

    public function test_onboarding_form_loads_successfully_for_super_admin()
    {
        $response = $this->actingAs($this->superAdmin)
                         ->get(route('super_admin.schools.create'));

        $response->assertStatus(200);
        $response->assertSee('Unified Institution Onboarding');
        $response->assertSee('Part 1: Educational Institution Profile');
        $response->assertSee('Part 2: School Owner');
        $response->assertSee('Part 3: Account Manager');
    }

    public function test_unauthorized_user_cannot_access_onboard_form()
    {
        $teacher = User::firstOrCreate(
            ['email' => 'test_teacher_unauth@example.com'],
            [
                'name' => 'Test Teacher',
                'username' => 'test_teacher_unauth',
                'password' => Hash::make('password'),
                'user_type' => 'teacher',
                'school_id' => 1,
            ]
        );

        $response = $this->actingAs($teacher)
                         ->get(route('software_owner.onboard'));

        $response->assertRedirect(route('login'));

        $jsonResponse = $this->actingAs($teacher)
                             ->getJson(route('software_owner.onboard'));
        $jsonResponse->assertStatus(403);
    }

    public function test_unified_onboarding_provisions_school_and_dual_credentials_in_one_form()
    {
        $uniqueSuffix = rand(1000, 9999);
        $schoolCode   = 'DIC-' . $uniqueSuffix;
        $ownerEmail   = 'owner_' . $uniqueSuffix . '@dicdelhi.edu.in';
        $managerEmail = 'bursar_' . $uniqueSuffix . '@dicdelhi.edu.in';

        $payload = [
            'school_name'              => 'Delhi International Collegiate ' . $uniqueSuffix,
            'school_code'              => $schoolCode,
            'affiliation_board'        => 'CBSE',
            'affiliation_code'         => 'CBSE/AFF/' . $uniqueSuffix,
            'school_type'              => 'Co-Educational',
            'school_email'             => 'admin_' . $uniqueSuffix . '@dicdelhi.edu.in',
            'school_phone'             => '+91 11 2789' . $uniqueSuffix,
            'whatsapp_phone'           => '91987654' . $uniqueSuffix,
            'address'                  => 'Plot 42, Institutional Area, Sector 14, Rohini',
            'state_id'                 => $this->delhiState->id,
            'city'                     => 'New Delhi',
            'postal_code'              => '110085',
            'established_year'         => 2012,
            'current_session'          => '2026-2027',
            'subscription_plan'        => 'premium',
            'subscription_months'      => 12,

            // School Owner
            'school_owner_name'        => 'Dr. Vikramaditya Singhania',
            'school_owner_email'       => $ownerEmail,
            'school_owner_phone'       => '987654' . $uniqueSuffix,
            'school_owner_username'    => 'vikram_' . $uniqueSuffix,
            'school_owner_password'    => 'Sovereign#Pass99',

            // Account Manager
            'account_manager_name'     => 'Rajesh Kumar Verma',
            'account_manager_email'    => $managerEmail,
            'account_manager_phone'    => '981234' . $uniqueSuffix,
            'account_manager_username' => 'rajesh_' . $uniqueSuffix,
            'account_manager_password' => 'Bursar#Vault42',
        ];

        $response = $this->actingAs($this->softwareOwner)
                         ->post(route('software_owner.onboard.store'), $payload);

        $response->assertStatus(200);
        $response->assertSee('Delhi International Collegiate ' . $uniqueSuffix);
        $response->assertSee('Dr. Vikramaditya Singhania');
        $response->assertSee('Rajesh Kumar Verma');
        $response->assertSee($ownerEmail);
        $response->assertSee($managerEmail);
        $response->assertSee('Sovereign#Pass99');
        $response->assertSee('Bursar#Vault42');
        $response->assertSee('Official Institutional Credentials Email Dispatch');

        // Verify Database: School Record
        $school = School::where('code', $schoolCode)->first();
        $this->assertNotNull($school);
        $this->assertEquals('Delhi International Collegiate ' . $uniqueSuffix, $school->name);
        $this->assertEquals('Delhi', $school->state);
        $this->assertEquals('premium', $school->subscription_plan);
        $this->assertEquals('active', $school->status);

        // Verify Database: School Owner User
        $owner = User::where('email', $ownerEmail)->first();
        $this->assertNotNull($owner);
        $this->assertEquals('school_owner', $owner->user_type);
        $this->assertEquals($school->id, $owner->school_id);
        $this->assertTrue(Hash::check('Sovereign#Pass99', $owner->password));

        // Verify Database: Account Manager User
        $manager = User::where('email', $managerEmail)->first();
        $this->assertNotNull($manager);
        $this->assertEquals('account_manager', $manager->user_type);
        $this->assertEquals($school->id, $manager->school_id);
        $this->assertTrue(Hash::check('Bursar#Vault42', $manager->password));

        // Verify Audit Logs
        $ownerAudit = CredentialAuditLog::where('target_user_id', $owner->id)->first();
        $this->assertNotNull($ownerAudit);
        $this->assertEquals('created', $ownerAudit->action);

        $managerAudit = CredentialAuditLog::where('target_user_id', $manager->id)->first();
        $this->assertNotNull($managerAudit);
        $this->assertEquals('created', $managerAudit->action);

        // Verify Mail Sent
        Mail::assertSent(SchoolOnboardingCredentialsMail::class, function ($mail) use ($ownerEmail) {
            return $mail->hasTo($ownerEmail);
        });
    }

    public function test_validation_prevents_duplicate_owner_and_manager_emails()
    {
        $payload = [
            'school_name'              => 'Duplicate Email Test School',
            'school_email'             => 'admin@school.com',
            'school_phone'             => '9876543210',
            'address'                  => 'Street 1',
            'state_id'                 => $this->delhiState->id,
            'city'                     => 'Delhi',
            'postal_code'              => '110001',
            'current_session'          => '2026-2027',
            'subscription_plan'        => 'standard',
            'subscription_months'      => 12,

            // Same email for both
            'school_owner_name'        => 'Owner Name',
            'school_owner_email'       => 'shared@school.com',
            'school_owner_phone'       => '9876543210',

            'account_manager_name'     => 'Manager Name',
            'account_manager_email'    => 'shared@school.com',
            'account_manager_phone'    => '9876543211',
        ];

        $response = $this->actingAs($this->softwareOwner)
                         ->post(route('software_owner.onboard.store'), $payload);

        $response->assertSessionHasErrors(['account_manager_email']);
    }

    public function test_super_admin_schools_create_endpoint_provisions_with_dual_credentials()
    {
        $uniqueSuffix = rand(1000, 9999);
        $ownerEmail   = 'owner_sa_' . $uniqueSuffix . '@testschool.edu.in';
        $managerEmail = 'bursar_sa_' . $uniqueSuffix . '@testschool.edu.in';

        $payload = [
            'school_name'              => 'SuperAdmin Managed Academy ' . $uniqueSuffix,
            'affiliation_board'        => 'ICSE',
            'school_email'             => 'admin_sa_' . $uniqueSuffix . '@testschool.edu.in',
            'school_phone'             => '+91 11 2000' . $uniqueSuffix,
            'address'                  => 'Road 5, Vasant Vihar',
            'state_id'                 => $this->delhiState->id,
            'city'                     => 'New Delhi',
            'postal_code'              => '110057',
            'current_session'          => '2026-2027',
            'subscription_plan'        => 'enterprise',
            'subscription_months'      => 24,

            // School Owner
            'school_owner_name'        => 'Prof. Alok Mukherjee',
            'school_owner_email'       => $ownerEmail,
            'school_owner_phone'       => '987650' . $uniqueSuffix,

            // Account Manager
            'account_manager_name'     => 'Sunita Sharma',
            'account_manager_email'    => $managerEmail,
            'account_manager_phone'    => '981230' . $uniqueSuffix,
        ];

        $response = $this->actingAs($this->superAdmin)
                         ->post(route('super_admin.schools.store'), $payload);

        $response->assertStatus(200);
        $response->assertSee('SuperAdmin Managed Academy ' . $uniqueSuffix);
        $response->assertSee('Prof. Alok Mukherjee');
        $response->assertSee('Sunita Sharma');

        // Confirm users exist
        $this->assertDatabaseHas('users', [
            'email'     => $ownerEmail,
            'user_type' => 'school_owner',
        ]);
        $this->assertDatabaseHas('users', [
            'email'     => $managerEmail,
            'user_type' => 'account_manager',
        ]);
    }

    public function test_software_owner_can_upload_school_logo_during_onboarding()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $uniqueSuffix = rand(1000, 9999);
        $schoolCode   = 'LOGO-' . $uniqueSuffix;
        $logoFile     = \Illuminate\Http\UploadedFile::fake()->image('school_crest.png', 400, 400);

        $payload = [
            'school_name'              => 'Logo Tested Academy ' . $uniqueSuffix,
            'school_code'              => $schoolCode,
            'school_email'             => 'admin_' . $uniqueSuffix . '@logotest.edu.in',
            'school_phone'             => '+91 11 2000' . $uniqueSuffix,
            'address'                  => 'MG Road, Delhi',
            'state_id'                 => $this->delhiState->id,
            'city'                     => 'Delhi',
            'postal_code'              => '110001',
            'current_session'          => '2026-2027',
            'subscription_plan'        => 'standard',
            'subscription_months'      => 12,
            'logo'                     => $logoFile,

            'school_owner_name'        => 'Owner Logo',
            'school_owner_email'       => 'owner_' . $uniqueSuffix . '@logotest.edu.in',
            'school_owner_phone'       => '987650' . $uniqueSuffix,

            'account_manager_name'     => 'Manager Logo',
            'account_manager_email'    => 'manager_' . $uniqueSuffix . '@logotest.edu.in',
            'account_manager_phone'    => '981230' . $uniqueSuffix,
        ];

        $response = $this->actingAs($this->softwareOwner)
                         ->post(route('software_owner.onboard.store'), $payload);

        $response->assertStatus(200);

        $school = School::where('code', $schoolCode)->first();
        $this->assertNotNull($school);
        $this->assertNotNull($school->logo);
        $this->assertStringContainsString('schools/' . $school->id, $school->logo);
    }

    public function test_tenant_school_owner_cannot_upload_or_change_school_logo()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        // Create a test school
        $school = School::create([
            'name'                    => 'Restricted Brand School',
            'code'                    => 'RBS-' . rand(100, 999),
            'email'                   => 'info@rbs.test',
            'phone'                   => '9876543210',
            'status'                  => 'active',
            'subscription_plan'       => 'standard',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session'         => '2026-2027',
            'logo'                    => 'http://localhost/original_crest.png',
        ]);

        $schoolOwner = User::create([
            'name'                 => 'Tenant Owner',
            'email'                => 'tenant_owner_' . rand(100, 999) . '@rbs.test',
            'username'             => 'tenant_owner_' . rand(100, 999),
            'password'             => Hash::make('password'),
            'user_type'            => 'school_owner',
            'school_id'            => $school->id,
            'must_change_password' => false,
        ]);

        $tamperFile = \Illuminate\Http\UploadedFile::fake()->image('tampered_crest.png', 300, 300);

        $response = $this->actingAs($schoolOwner)
                         ->put(route('school.settings.update'), [
                             'name'            => $school->name,
                             'current_session' => $school->current_session,
                             'logo'            => $tamperFile,
                         ]);

        // Must be rejected with 403 Forbidden
        $response->assertStatus(403);

        // Logo remains original
        $school->refresh();
        $this->assertEquals('http://localhost/original_crest.png', $school->logo);
    }

    public function test_tenant_school_owner_cannot_remove_school_logo()
    {
        $school = School::create([
            'name'                    => 'Immutable Logo Academy',
            'code'                    => 'ILA-' . rand(100, 999),
            'email'                   => 'info@ila.test',
            'phone'                   => '9876543210',
            'status'                  => 'active',
            'subscription_plan'       => 'standard',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session'         => '2026-2027',
            'logo'                    => 'http://localhost/original_crest.png',
        ]);

        $schoolOwner = User::create([
            'name'                 => 'Tenant Owner 2',
            'email'                => 'tenant_owner2_' . rand(100, 999) . '@ila.test',
            'username'             => 'tenant_owner2_' . rand(100, 999),
            'password'             => Hash::make('password'),
            'user_type'            => 'school_owner',
            'school_id'            => $school->id,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($schoolOwner)
                         ->post(route('school.settings.logo.remove'));

        // Must be rejected with 403 Forbidden
        $response->assertStatus(403);

        $school->refresh();
        $this->assertEquals('http://localhost/original_crest.png', $school->logo);
    }

    public function test_school_logo_url_resolves_reliably_without_broken_links_for_logged_in_school_users()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $logoPath = 'schools/999/school_999_logo.png';
        \Illuminate\Support\Facades\Storage::disk('public')->put($logoPath, 'dummy_image_data');

        $school = School::create([
            'name'                    => 'Logo Test Academy',
            'code'                    => 'LTA-999',
            'email'                   => 'info@lta.test',
            'phone'                   => '9876543210',
            'status'                  => 'active',
            'subscription_plan'       => 'standard',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
            'current_session'         => '2026-2027',
            'logo'                    => '/storage/' . $logoPath,
        ]);

        $schoolOwner = User::create([
            'name'                 => 'Logo Test Owner',
            'email'                => 'owner_logo_test@lta.test',
            'username'             => 'owner_logo_test',
            'password'             => Hash::make('password'),
            'user_type'            => 'school_owner',
            'school_id'            => $school->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($schoolOwner);
        \App\Services\TenantContext::setSchool($school);

        $url = \App\Helpers\Qs::getSchoolLogoUrl();
        $this->assertEquals('/storage/' . $logoPath, $url);

        // Also test when school has full URL with different host/port
        $school->update(['logo' => 'http://localhost:8000/storage/' . $logoPath]);
        $urlFromFull = \App\Helpers\Qs::getSchoolLogoUrl($school);
        $this->assertEquals('/storage/' . $logoPath, $urlFromFull);

        // Test fallback when logo file does not exist
        $school->update(['logo' => '/storage/schools/999/non_existent.png']);
        $fallbackUrl = \App\Helpers\Qs::getSchoolLogoUrl($school);
        $this->assertStringContainsString('lumora-badge-square-light.png', $fallbackUrl);
    }
}
