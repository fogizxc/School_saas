<?php

namespace Tests\Feature;

use App\Models\Lga;
use App\Models\MyClass;
use App\Models\Nationality;
use App\Models\Section;
use App\Models\State;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IndianStateDistrictLocalizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $accountManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'rajiv_admin_test'],
            [
                'name' => 'Rajiv Kapoor',
                'email' => 'rajiv.kapoor.test@school.test',
                'password' => bcrypt('admin123'),
                'user_type' => 'admin',
                'school_id' => 1,
                'code' => 'ADM-TEST-01',
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['username' => 'aakash_am_test'],
            [
                'name' => 'Aakash Verma',
                'email' => 'aakash.verma.test@school.test',
                'password' => bcrypt('manager123'),
                'user_type' => 'account_manager',
                'school_id' => 1,
                'code' => 'AM-TEST-01',
            ]
        );
    }

    public function test_it_has_all_28_indian_states_and_8_union_territories_with_zero_empty_states()
    {
        $states = State::all();
        $this->assertCount(36, $states);

        $expectedStates = [
            'Delhi', 'Maharashtra', 'Karnataka', 'Uttar Pradesh', 'Gujarat',
            'Tamil Nadu', 'West Bengal', 'Punjab', 'Rajasthan', 'Kerala',
            'Haryana', 'Bihar', 'Madhya Pradesh', 'Assam', 'Odisha',
            'Andhra Pradesh', 'Telangana', 'Goa', 'Himachal Pradesh', 'Uttarakhand'
        ];

        foreach ($expectedStates as $expectedState) {
            $state = State::where('name', $expectedState)->first();
            $this->assertNotNull($state, "State '{$expectedState}' should exist in database.");
            $this->assertGreaterThan(0, $state->lgas()->count(), "State '{$expectedState}' must have at least 1 district.");
        }

        // Verify zero states have 0 districts
        foreach ($states as $state) {
            $this->assertGreaterThan(0, $state->lgas()->count(), "State '{$state->name}' has no districts configured.");
        }
    }

    public function test_it_has_indian_as_primary_default_nationality()
    {
        $indian = Nationality::where('name', 'Indian')->first();
        $this->assertNotNull($indian, "Nationality 'Indian' must exist in database.");
        $this->assertEquals(1, $indian->id, "Nationality 'Indian' should be ID 1.");
    }

    public function test_it_returns_districts_via_ajax_endpoint_for_indian_states()
    {
        $delhi = State::where('name', 'Delhi')->first();
        $this->assertNotNull($delhi);

        $response = $this->actingAs($this->admin)->getJson(route('get_lga', $delhi->id));

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);

        $names = collect($data)->pluck('name')->toArray();
        $this->assertTrue(in_array('New Delhi', $names) || in_array('Central Delhi', $names), "Delhi must contain New Delhi or Central Delhi");
    }

    public function test_it_renders_student_admission_page_with_indian_states_and_district_labels()
    {
        $response = $this->actingAs($this->admin)->get(route('students.create'));

        $response->assertStatus(200);
        $response->assertSee('District:');
        $response->assertDontSee('LGA:');
        $response->assertSee('Delhi');
        $response->assertSee('Maharashtra');
        $response->assertSee('Indian');
    }

    public function test_it_admits_student_with_indian_state_and_district()
    {
        $class = MyClass::first() ?: MyClass::create(['name' => 'Grade 9', 'class_type_id' => 1, 'school_id' => 1]);
        $section = Section::where('my_class_id', $class->id)->first() ?: Section::create(['name' => 'A', 'my_class_id' => $class->id, 'school_id' => 1]);

        $maharashtra = State::where('name', 'Maharashtra')->first();
        $pune = Lga::where('name', 'Pune')->where('state_id', $maharashtra->id)->first();
        $indian = Nationality::where('name', 'Indian')->first();

        $studentData = [
            'name' => 'Rohan Deshmukh',
            'gender' => 'Male',
            'dob' => '2011-08-15',
            'nal_id' => $indian->id,
            'state_id' => $maharashtra->id,
            'lga_id' => $pune->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'year_admitted' => '2026',
            'address' => 'Shivajinagar, Pune, Maharashtra',
        ];

        $response = $this->actingAs($this->admin)->post(route('students.store'), $studentData);

        // Verify user and student record were created with Indian state and district
        $createdUser = User::where('name', 'Rohan Deshmukh')->first();
        $this->assertNotNull($createdUser, "Student user should have been created.");
        $this->assertEquals($maharashtra->id, $createdUser->state_id);
        $this->assertEquals($pune->id, $createdUser->lga_id);
        $this->assertEquals('Pune', $createdUser->lga->name);
        $this->assertEquals('Maharashtra', $createdUser->state->name);
    }

    public function test_it_displays_district_in_student_show_page()
    {
        $delhi = State::where('name', 'Delhi')->first();
        $dwarka = Lga::where('name', 'LIKE', '%Dwarka%')->first();

        $student = \App\Services\CentralizedStudentManagementService::createStudent([
            'first_name' => 'Kavya',
            'last_name' => 'Nair',
            'gender' => 'Female',
            'state_id' => $delhi->id,
            'lga_id' => $dwarka->id,
            'school_id' => 1,
            'address' => 'Dwarka Sector 7, New Delhi',
        ]);

        $response = $this->actingAs($this->admin)->get(route('students.show', \App\Helpers\Qs::hash($student['student_record']->id)));

        $response->assertStatus(200);
        $response->assertSee('District');
        $response->assertSee($dwarka->name);
        $response->assertDontSee('>LGA<');
    }

    public function test_it_creates_and_updates_student_via_centralized_service_with_indian_geography()
    {
        $karnataka = State::where('name', 'Karnataka')->first();
        $bengaluru = Lga::where('name', 'LIKE', '%Bengaluru%')->where('state_id', $karnataka->id)->first();

        $student = \App\Services\CentralizedStudentManagementService::createStudent([
            'first_name' => 'Aditya',
            'last_name' => 'Rao',
            'gender' => 'Male',
            'state_id' => $karnataka->id,
            'lga_id' => $bengaluru->id,
            'school_id' => 1,
            'address' => 'Indiranagar, Bengaluru, Karnataka',
        ]);

        $this->assertEquals($karnataka->id, $student['user']->state_id);
        $this->assertEquals($bengaluru->id, $student['user']->lga_id);
        $this->assertEquals(1, $student['user']->nal_id); // Defaulted to Indian

        // Now test update with Delhi and Dwarka
        $delhi = State::where('name', 'Delhi')->first();
        $dwarka = Lga::where('name', 'LIKE', '%Dwarka%')->first();

        $updated = \App\Services\CentralizedStudentManagementService::updateStudent($student['student_record']->id, [
            'state_id' => $delhi->id,
            'lga_id' => $dwarka->id,
            'address' => 'Dwarka Sector 12, New Delhi',
        ]);

        $this->assertEquals($delhi->id, $updated['student_record']->user->state_id);
        $this->assertEquals($dwarka->id, $updated['student_record']->user->lga_id);
    }
}
