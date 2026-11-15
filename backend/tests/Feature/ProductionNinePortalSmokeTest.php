<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionNinePortalSmokeTest extends TestCase
{
    private School $schoolA;
    private School $schoolB;
    private User $softwareOwner;
    private User $accountManager;
    private User $schoolOwner;
    private User $principal;
    private User $teacher;
    private User $accountant;
    private User $librarian;
    private User $student;
    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Establish Sovereign Institutions
        $this->schoolA = School::where('code', 'LUM-A')->first() ?: School::create([
            'name' => 'Lumora Academy Alpha', 'code' => 'LUM-A', 'status' => 'active'
        ]);

        $this->schoolB = School::where('code', 'LUM-B')->first() ?: School::create([
            'name' => 'Lumora Academy Beta', 'code' => 'LUM-B', 'status' => 'active'
        ]);

        $defaultPassword = Hash::make('password123');

        // Portal 1: Software Owner (SaaS Administrative Layer)
        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'owner@lumoracluster.com'],
            ['name' => 'SaaS Software Owner', 'user_type' => 'software_owner', 'school_id' => null, 'password' => $defaultPassword]
        );

        // Portal 2: Account Manager (Institutional Relations)
        $this->accountManager = User::firstOrCreate(
            ['email' => 'manager@lumora.test'],
            ['name' => 'Operations Account Manager', 'user_type' => 'account_manager', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 3: School Owner (Institutional Chancellor)
        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'owner@school.test'],
            ['name' => 'Chancellor Arthur', 'user_type' => 'school_owner', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 4: Principal (Academic Provost)
        $this->principal = User::firstOrCreate(
            ['email' => 'principal@school.test'],
            ['name' => 'Dr. Eleanor Vance', 'user_type' => 'principal', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 5: Teacher (Faculty)
        $this->teacher = User::firstOrCreate(
            ['email' => 'teacher@school.test'],
            ['name' => 'Teacher Chike', 'user_type' => 'teacher', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 6: Accountant (Bursar / Financial Officer)
        $this->accountant = User::firstOrCreate(
            ['email' => 'accountant@school.test'],
            ['name' => 'Accountant Jeff', 'user_type' => 'accountant', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 7: Librarian (Curator)
        $this->librarian = User::firstOrCreate(
            ['email' => 'librarian@school.test'],
            ['name' => 'Clara Bennett', 'user_type' => 'librarian', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 8: Student (Scholar)
        $this->student = User::firstOrCreate(
            ['email' => 'student@school.test'],
            ['name' => 'Amina Bello', 'user_type' => 'student', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );

        // Portal 9: Parent (Guardian)
        $this->parent = User::firstOrCreate(
            ['email' => 'parent@school.test'],
            ['name' => 'Mrs. Folake Bello', 'user_type' => 'parent', 'school_id' => $this->schoolA->id, 'password' => $defaultPassword]
        );
    }

    /** @test */
    public function test_portal_1_software_owner_smoke_verification()
    {
        $response = $this->actingAs($this->softwareOwner)->get('/software-owner/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->softwareOwner);

        // Verify SaaS Administrative layer CANNOT tamper with student records
        $response = $this->actingAs($this->softwareOwner)->get('/teacher/gradebook');
        $this->assertNotEquals(200, $response->getStatusCode());
    }

    /** @test */
    public function test_portal_2_account_manager_smoke_verification()
    {
        $response = $this->actingAs($this->accountManager)->get('/account-manager/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->accountManager);
    }

    /** @test */
    public function test_portal_3_school_owner_smoke_verification()
    {
        $response = $this->actingAs($this->schoolOwner)->get('/owner/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->schoolOwner);
    }

    /** @test */
    public function test_portal_4_principal_smoke_verification()
    {
        $response = $this->actingAs($this->principal)->get('/principal/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->principal);
    }

    /** @test */
    public function test_portal_5_teacher_smoke_verification()
    {
        $response = $this->actingAs($this->teacher)->get('/teacher/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->teacher);
    }

    /** @test */
    public function test_portal_6_accountant_smoke_verification()
    {
        $response = $this->actingAs($this->accountant)->get('/accountant/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->accountant);
    }

    /** @test */
    public function test_portal_7_librarian_smoke_verification()
    {
        $response = $this->actingAs($this->librarian)->get('/librarian/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->librarian);
    }

    /** @test */
    public function test_portal_8_student_smoke_verification()
    {
        $response = $this->actingAs($this->student)->get('/student/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->student);
    }

    /** @test */
    public function test_portal_9_parent_smoke_verification()
    {
        $response = $this->actingAs($this->parent)->get('/parent/dashboard');
        $response->assertStatus(200);
        $this->assertAuthenticatedAs($this->parent);
    }

    /** @test */
    public function test_authentication_and_logout_cycle_invalidates_session()
    {
        $response = $this->actingAs($this->principal)->get('/logout');
        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
