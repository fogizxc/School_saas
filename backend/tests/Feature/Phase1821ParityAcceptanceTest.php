<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1821ParityAcceptanceTest extends TestCase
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
            ['id' => 1],
            ['name' => 'Lumora Academy Alpha', 'code' => 'LUM-A', 'is_active' => true]
        );

        $defaultPassword = Hash::make('password123');

        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'parity_owner@lumora.test'],
            ['name' => 'Software Owner', 'user_type' => 'software_owner', 'school_id' => null, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->accountManager = User::firstOrCreate(
            ['email' => 'parity_accmgr@lumora.test'],
            ['name' => 'Account Manager', 'user_type' => 'account_manager', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'parity_schowner@lumora.test'],
            ['name' => 'School Owner', 'user_type' => 'school_owner', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->principal = User::firstOrCreate(
            ['email' => 'parity_principal@lumora.test'],
            ['name' => 'Principal', 'user_type' => 'principal', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->teacher = User::firstOrCreate(
            ['email' => 'parity_teacher@lumora.test'],
            ['name' => 'Teacher', 'user_type' => 'teacher', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->accountant = User::firstOrCreate(
            ['email' => 'parity_accountant@lumora.test'],
            ['name' => 'Accountant', 'user_type' => 'accountant', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->librarian = User::firstOrCreate(
            ['email' => 'parity_librarian@lumora.test'],
            ['name' => 'Librarian', 'user_type' => 'librarian', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->student = User::firstOrCreate(
            ['email' => 'parity_student@lumora.test'],
            ['name' => 'Student', 'user_type' => 'student', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );

        $this->parent = User::firstOrCreate(
            ['email' => 'parity_parent@lumora.test'],
            ['name' => 'Parent', 'user_type' => 'parent', 'school_id' => $this->school->id, 'password' => $defaultPassword, 'api_token' => Str::random(60)]
        );
    }

    public function test_all_nine_sovereign_portal_identities_are_valid()
    {
        $this->assertEquals('software_owner', $this->softwareOwner->user_type);
        $this->assertEquals('account_manager', $this->accountManager->user_type);
        $this->assertEquals('school_owner', $this->schoolOwner->user_type);
        $this->assertEquals('principal', $this->principal->user_type);
        $this->assertEquals('teacher', $this->teacher->user_type);
        $this->assertEquals('accountant', $this->accountant->user_type);
        $this->assertEquals('librarian', $this->librarian->user_type);
        $this->assertEquals('student', $this->student->user_type);
        $this->assertEquals('parent', $this->parent->user_type);
    }

    public function test_frontend_sdk_endpoints_and_compatibility_aliases()
    {
        // 1. Software Owner via direct alias (/api/v1/software-owner/dashboard)
        $resp = $this->actingAs($this->softwareOwner, 'api')
            ->getJson('/api/v1/software-owner/dashboard');
        $resp->assertStatus(200);

        // 2. Account Manager via direct alias (/api/v1/account-manager/intake)
        $resp = $this->actingAs($this->accountManager, 'api')
            ->getJson('/api/v1/account-manager/intake');
        $resp->assertStatus(200);

        // 3. Mobile / Web direct sync alias (/api/v1/sync)
        $resp = $this->getJson('/api/v1/sync');
        $resp->assertStatus(200);

        // 4. Student report card alias (/api/v1/student/report-card)
        $resp = $this->actingAs($this->student, 'api')
            ->getJson('/api/v1/student/report-card');
        $resp->assertStatus(200);
    }

    public function test_cross_role_access_boundaries_and_denials()
    {
        // Student cannot access accountant payment endpoints
        $resp = $this->actingAs($this->student, 'api')
            ->getJson('/api/v1/accountant/payments');
        $resp->assertStatus(403);

        // Teacher cannot access software owner revenue analytics
        $resp = $this->actingAs($this->teacher, 'api')
            ->getJson('/api/v1/platform/revenue');
        $resp->assertStatus(403);

        // Accountant cannot access principal promotions hub
        $resp = $this->actingAs($this->accountant, 'api')
            ->getJson('/api/v1/principal/promotions');
        $resp->assertStatus(403);
    }
}
