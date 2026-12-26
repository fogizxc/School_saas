<?php

namespace Tests\Feature;

use App\Models\School;
use App\User;
use App\Helpers\Qs;
use Tests\TestCase;

class PanelConsolidationTest extends TestCase
{
    protected School $school;
    protected User $softwareOwner;
    protected User $schoolOwner;
    protected User $principal;
    protected User $teacher;
    protected User $student;
    protected User $parent;
    protected User $accountant;
    protected User $accountManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::firstOrCreate(
            ['slug' => 'lumora-consolidation-test'],
            [
                'name'                    => 'Lumora Consolidation Academy',
                'status'                  => 'active',
                'subscription_plan'       => 'premium',
                'subscription_status'     => 'active',
                'subscription_expires_at' => now()->addYear(),
            ]
        );

        $this->softwareOwner = User::firstOrCreate(
            ['email' => 'swo_test@lumora.test'],
            [
                'name'      => 'Software Owner Test',
                'user_type' => 'super_admin',
                'password'  => bcrypt('secret'),
                'username'  => 'swo_test',
                'code'      => 'SWO_TEST',
            ]
        );

        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'owner_test@lumora.test'],
            [
                'name'      => 'School Owner Test',
                'user_type' => 'school_owner',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'owner_test',
                'code'      => 'OWNER_TEST',
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['email' => 'am_test@lumora.test'],
            [
                'name'      => 'Account Manager Test',
                'user_type' => 'account_manager',
                'password'  => bcrypt('secret'),
                'username'  => 'am_test',
                'code'      => 'AM_TEST',
            ]
        );

        $this->principal = User::firstOrCreate(
            ['email' => 'principal_test@lumora.test'],
            [
                'name'      => 'Principal Test',
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'prin_test',
                'code'      => 'PRIN_TEST',
            ]
        );

        $this->teacher = User::firstOrCreate(
            ['email' => 'teacher_test@lumora.test'],
            [
                'name'      => 'Teacher Test',
                'user_type' => 'teacher',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'teach_test',
                'code'      => 'TEACH_TEST',
            ]
        );

        $this->accountant = User::firstOrCreate(
            ['email' => 'accountant_test@lumora.test'],
            [
                'name'      => 'Accountant Test',
                'user_type' => 'accountant',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'acct_test',
                'code'      => 'ACCT_TEST',
            ]
        );

        $this->student = User::firstOrCreate(
            ['email' => 'student_test@lumora.test'],
            [
                'name'      => 'Student Test',
                'user_type' => 'student',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'stud_test',
                'code'      => 'STUD_TEST',
            ]
        );
    }

    public function test_software_owner_absorbs_super_admin_and_redirects_to_software_owner_dashboard()
    {
        $response = $this->actingAs($this->softwareOwner)->get('/dashboard');
        $response->assertRedirect(route('software_owner.dashboard'));

        $dashResponse = $this->actingAs($this->softwareOwner)->get(route('software_owner.dashboard'));
        $dashResponse->assertStatus(200);

        // Software Owner can access Platform Settings directly
        $settingsResponse = $this->actingAs($this->softwareOwner)->get(route('settings'));
        $settingsResponse->assertStatus(200);

        // Software Owner can access Multi-School Directory
        $schoolsResponse = $this->actingAs($this->softwareOwner)->get(route('super_admin.schools.index'));
        $schoolsResponse->assertStatus(200);
    }

    public function test_school_owner_absorbs_school_admin_and_redirects_to_owner_dashboard()
    {
        $response = $this->actingAs($this->schoolOwner)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Owner Dashboard');

        // Student admissions are exclusively managed by Account Manager; School Owner manages classes & settings
        $admitResponse = $this->actingAs($this->schoolOwner)->get(route('students.create'));
        $admitResponse->assertRedirect(route('owner.dashboard'));

        // School Owner can access class levels
        $classesResponse = $this->actingAs($this->schoolOwner)->get(route('classes.index'));
        $classesResponse->assertStatus(200);

        // School Owner can access school settings
        $settingsResponse = $this->actingAs($this->schoolOwner)->get(route('school.settings'));
        $settingsResponse->assertStatus(200);
    }

    public function test_legacy_admin_user_is_treated_as_school_owner()
    {
        $legacyAdmin = User::firstOrCreate(
            ['email' => 'legacy_admin@lumora.test'],
            [
                'name'      => 'Legacy Admin User',
                'user_type' => 'admin',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'legacy_admin',
                'code'      => 'LEGACY_ADM',
            ]
        );

        $this->actingAs($legacyAdmin);
        $this->assertTrue(Qs::userIsSchoolOwner());

        // Visiting /dashboard renders School Owner dashboard
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Owner Dashboard');
    }

    public function test_all_operational_portals_accessible_by_respective_cadres()
    {
        // 1. Software Owner
        $this->actingAs($this->softwareOwner)->get(route('software_owner.dashboard'))->assertStatus(200);

        // 2. Account Manager
        $this->actingAs($this->accountManager)->get(route('account_manager.dashboard'))->assertStatus(200);

        // 3. School Owner
        $this->actingAs($this->schoolOwner)->get(route('owner.dashboard'))->assertStatus(200);

        // 4. Principal
        $this->actingAs($this->principal)->get(route('principal.dashboard'))->assertStatus(200);

        // 5. Teacher
        $this->actingAs($this->teacher)->get(route('teacher.dashboard'))->assertStatus(200);

        // 6. Accountant
        $this->actingAs($this->accountant)->get(route('accountant.dashboard'))->assertStatus(200);
    }

    public function test_librarian_portal_and_circulation_workflow()
    {
        $librarian = User::firstOrCreate(
            ['email' => 'librarian_test@lumora.test'],
            [
                'name'      => 'Chief Librarian Fox',
                'user_type' => 'librarian',
                'school_id' => $this->school->id,
                'password'  => bcrypt('secret'),
                'username'  => 'lib_fox',
                'code'      => 'LIB_FOX',
            ]
        );

        // 1. Dashboard redirects & loads
        $dash = $this->actingAs($librarian)->get('/dashboard');
        $dash->assertRedirect(route('librarian.dashboard'));

        $response = $this->actingAs($librarian)->get(route('librarian.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Library & Media Desk');

        // 2. Books catalog
        $books = $this->actingAs($librarian)->get(route('librarian.books'));
        $books->assertStatus(200);

        // 3. Add new book
        $store = $this->actingAs($librarian)->post(route('librarian.books.store'), [
            'name'         => 'Advanced Quantum Computing 2026',
            'author'       => 'Dr. Richard Feynman',
            'book_type'    => 'Computer Science',
            'location'     => 'Shelf Q-01',
            'total_copies' => 10,
        ]);
        $store->assertSessionHas('flash_success');

        // 4. Circulation desk
        $circ = $this->actingAs($librarian)->get(route('librarian.circulation'));
        $circ->assertStatus(200);

        // 5. Unauthorized access check: student cannot access librarian desk
        $unauth = $this->actingAs($this->student)->get(route('librarian.dashboard'));
        $unauth->assertRedirect(route('dashboard'));
    }

    public function test_principal_has_direct_academic_management_clearance()
    {
        // Principal is authorized on school academic operations
        $this->actingAs($this->principal)->get(route('classes.index'))->assertStatus(200);
        $this->actingAs($this->principal)->get(route('subjects.index'))->assertStatus(200);
        $this->actingAs($this->principal)->get(route('tt.index'))->assertStatus(200);
        $this->actingAs($this->principal)->get(route('exams.index'))->assertStatus(200);
        $this->actingAs($this->principal)->get(route('grades.index'))->assertStatus(200);
    }

    public function test_school_owner_can_delete_school_records_without_super_admin()
    {
        \App\Services\TenantContext::setSchoolId($this->school->id);

        $dorm = \App\Models\Dorm::create([
            'name' => 'Oak House ' . uniqid(),
            'description' => 'Boarding facility',
            'school_id' => $this->school->id,
        ]);

        $this->actingAs($this->schoolOwner);
        $response = $this->delete(route('dorms.destroy', $dorm->id));
        $response->assertStatus(302);
        $response->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('dorms', ['id' => $dorm->id]);
    }
}
