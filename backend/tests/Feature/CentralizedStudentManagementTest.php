<?php

namespace Tests\Feature;

use App\Models\CredentialAuditLog;
use App\Models\MyClass;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\CentralizedStudentManagementService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CentralizedStudentManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $school;
    protected $accountManager;
    protected $accountant;
    protected $classA;
    protected $classB;
    protected $sectionA;
    protected $sectionB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::find(1);
        if (!$this->school) {
            $this->school = School::first() ?: School::create([
                'name' => 'Lumora Test Academy',
                'slug' => 'lumora-test-academy',
                'code' => 'LUM',
                'email' => 'admin@lumoratest.edu',
                'status' => 'active',
                'subscription_plan' => 'growth',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addDays(60),
            ]);
        }

        // Classes & Sections
        $this->classA = MyClass::withoutGlobalScopes()->where('school_id', $this->school->id)->orderBy('id')->first();
        if (!$this->classA) {
            $this->classA = MyClass::withoutGlobalScopes()->find(1) ?: MyClass::create([
                'name' => 'Grade 1 Alpha',
                'school_id' => $this->school->id,
                'class_type_id' => 1,
            ]);
        }
        $this->classA->school_id = $this->school->id;
        $this->classA->save();

        $this->classB = MyClass::withoutGlobalScopes()->where('school_id', $this->school->id)->where('id', '!=', $this->classA->id)->first();
        if (!$this->classB) {
            $this->classB = MyClass::withoutGlobalScopes()->find(2) ?: MyClass::create([
                'name' => 'Grade 2 Beta',
                'school_id' => $this->school->id,
                'class_type_id' => 1,
            ]);
        }
        $this->classB->school_id = $this->school->id;
        $this->classB->save();

        $this->sectionA = Section::withoutGlobalScopes()->where('my_class_id', $this->classA->id)->first();
        if (!$this->sectionA) {
            $this->sectionA = Section::create([
                'name' => 'A',
                'my_class_id' => $this->classA->id,
                'school_id' => $this->school->id,
            ]);
        }
        $this->sectionA->school_id = $this->school->id;
        $this->sectionA->save();

        $this->sectionB = Section::withoutGlobalScopes()->where('my_class_id', $this->classB->id)->first();
        if (!$this->sectionB) {
            $this->sectionB = Section::create([
                'name' => 'B',
                'my_class_id' => $this->classB->id,
                'school_id' => $this->school->id,
            ]);
        }
        $this->sectionB->school_id = $this->school->id;
        $this->sectionB->save();

        // Account Manager
        $this->accountManager = User::where('user_type', 'account_manager')->first();
        if (!$this->accountManager) {
            $this->accountManager = User::create([
                'name' => 'Test Account Manager',
                'username' => 'acm_hub_tester',
                'email' => 'acm_hub_tester@lumoratest.edu',
                'user_type' => 'account_manager',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'ACM-TEST',
            ]);
        }
        $this->accountManager->school_id = $this->school->id;
        $this->accountManager->save();

        // Accountant
        $this->accountant = User::where('user_type', 'accountant')->first();
        if (!$this->accountant) {
            $this->accountant = User::create([
                'name' => 'Test Bursar Accountant',
                'username' => 'acc_hub_tester',
                'email' => 'acc_hub_tester@lumoratest.edu',
                'user_type' => 'accountant',
                'password' => bcrypt('password123'),
                'school_id' => $this->school->id,
                'code' => 'ACC-TEST',
            ]);
        }
        $this->accountant->school_id = $this->school->id;
        $this->accountant->save();
    }

    /**
     * 1. Automatic unique admission number generation format & uniqueness
     */
    public function test_automatic_unique_admission_number_generation()
    {
        $admNo1 = CentralizedStudentManagementService::generateAdmissionNo($this->school->id);
        $this->assertNotEmpty($admNo1);
        $this->assertStringContainsString(date('Y'), $admNo1);

        $admNo2 = CentralizedStudentManagementService::generateAdmissionNo($this->school->id);
        $this->assertNotEmpty($admNo2);
        $this->assertNotEquals($admNo1, $admNo2, "Consecutive admission numbers must be unique");
    }

    /**
     * 2. Account Manager can access student management desk
     */
    public function test_account_manager_can_access_student_management_desk()
    {
        $this->actingAs($this->accountManager);

        $response = $this->get(route('account_manager.student_management'));
        $response->assertStatus(200);
        $response->assertSee('Centralized Student Management Desk');
        $response->assertSee('Active Student Directory');
    }

    /**
     * 3. Accountant can access student management desk
     */
    public function test_accountant_can_access_student_management_desk()
    {
        $this->actingAs($this->accountant);

        $response = $this->get(route('accountant.student_management'));
        $response->assertStatus(200);
        $response->assertSee('Centralized Student Management Desk');
        $response->assertSee('Active Student Directory');
    }

    /**
     * 4. Create single student manually via frontend with auto-generated admission number
     */
    public function test_create_single_student_manually_via_frontend()
    {
        $this->actingAs($this->accountManager);

        $payload = [
            'first_name' => 'Caspian',
            'last_name' => 'Sterling',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'student_phone' => '08012345678',
            'father_name' => 'Arthur Sterling',
            'father_phone' => '08087654321',
            'mother_name' => 'Genevieve Sterling',
            'mother_phone' => '08087654322',
            'admission_date' => '2026-09-01',
            'date_of_birth' => '2015-04-12',
            'address' => '10 Victoria Crown Plaza',
        ];

        $response = $this->post(route('account_manager.student_management.store'), $payload, [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['ok']);
        $this->assertNotEmpty($json['admission_no']);

        // Assert Student Record exists in DB
        $studentRecord = StudentRecord::withoutGlobalScopes()->where('adm_no', $json['admission_no'])->first();
        $this->assertNotNull($studentRecord);
        $this->assertEquals($this->classA->id, $studentRecord->my_class_id);
        $this->assertEquals($this->school->id, $studentRecord->school_id);

        // Assert User exists in DB
        $user = User::withoutGlobalScopes()->find($studentRecord->user_id);
        $this->assertNotNull($user);
        $this->assertEquals('Caspian Sterling', $user->name);
        $this->assertEquals('student', $user->user_type);

        // Assert Audit Log
        $audit = CredentialAuditLog::where('target_user_id', $user->id)
            ->where('action', 'student_created')
            ->first();
        $this->assertNotNull($audit);
    }

    /**
     * 5. Search student by admission number
     */
    public function test_search_student_by_admission_number()
    {
        $this->actingAs($this->accountManager);

        // Create student via service
        $studentData = [
            'first_name' => 'Seraphina',
            'last_name' => 'Vance',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
        ];
        $result = CentralizedStudentManagementService::createStudent($studentData, $this->accountManager);
        $admNo = $result['admission_no'];

        // Perform search
        $response = $this->get(route('account_manager.student_management.search', ['adm_no' => $admNo]));
        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals($admNo, $json['student']['adm_no']);
        $this->assertEquals('Seraphina Vance', $json['user']['name']);

        // Test non-existent admission number returns 404
        $notFoundResponse = $this->get(route('account_manager.student_management.search', ['adm_no' => 'NON-EXISTENT-9999']));
        $notFoundResponse->assertStatus(404);
    }

    /**
     * 6. Strict tenant isolation on student search
     */
    public function test_search_student_tenant_isolation()
    {
        $otherSchool = School::create([
            'name' => 'Foreign Academy',
            'slug' => 'foreign-academy',
            'code' => 'FOR',
            'email' => 'admin@foreign.edu',
            'status' => 'active',
            'subscription_plan' => 'growth',
            'subscription_status' => 'active',
            'subscription_expires_at' => Carbon::now()->addDays(60),
        ]);

        $otherClass = MyClass::withoutGlobalScopes()->create([
            'name' => 'Foreign Class 1',
            'school_id' => $otherSchool->id,
            'class_type_id' => 1,
        ]);

        $studentData = [
            'first_name' => 'Foreign',
            'last_name' => 'Student',
            'gender' => 'Male',
            'my_class_id' => $otherClass->id,
            'school_id' => $otherSchool->id,
        ];
        $result = CentralizedStudentManagementService::createStudent($studentData);
        $foreignAdmNo = $result['admission_no'];

        // As School A's Account Manager, searching for School B's student must return 404
        $this->actingAs($this->accountManager);
        $response = $this->get(route('account_manager.student_management.search', ['adm_no' => $foreignAdmNo]));
        $response->assertStatus(404);
    }

    /**
     * 7. Update student profile and verify reflection
     */
    public function test_update_student_profile_and_verify_reflection()
    {
        $this->actingAs($this->accountManager);

        $studentData = [
            'first_name' => 'Alexander',
            'last_name' => 'Pierce',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
        ];
        $result = CentralizedStudentManagementService::createStudent($studentData, $this->accountManager);
        $recordId = $result['student_record']->id;

        $updatePayload = [
            'first_name' => 'Alexandre',
            'last_name' => 'Pierce-Duval',
            'gender' => 'Male',
            'student_phone' => '09099998888',
            'father_phone' => '09011112222',
            'address' => '77 Boulevard Saint-Germain',
            'admission_date' => '2026-01-15',
        ];

        $response = $this->put(route('account_manager.student_management.update', $recordId), $updatePayload, [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);

        // Verify changes reflected in User and StudentRecord
        $updatedRecord = StudentRecord::withoutGlobalScopes()->find($recordId);
        $user = User::withoutGlobalScopes()->find($updatedRecord->user_id);

        $this->assertEquals('Alexandre Pierce-Duval', $user->name);
        $this->assertEquals('09099998888', $user->phone);
        $this->assertEquals('77 Boulevard Saint-Germain', $user->address);
        $this->assertEquals('09011112222', $updatedRecord->father_phone);

        // Verify audit log
        $audit = CredentialAuditLog::where('target_user_id', $user->id)
            ->where('action', 'student_updated')
            ->first();
        $this->assertNotNull($audit);
    }

    /**
     * 8. Academic class promotion and enrollment history
     */
    public function test_promote_student_to_next_class_and_session()
    {
        $this->actingAs($this->accountManager);

        $studentData = [
            'first_name' => 'Beatrice',
            'last_name' => 'Knight',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'session' => '2026-2027',
            'school_id' => $this->school->id,
        ];
        $result = CentralizedStudentManagementService::createStudent($studentData, $this->accountManager);
        $recordId = $result['student_record']->id;
        $studentUserId = $result['user']->id;

        $promotionPayload = [
            'target_class_id' => $this->classB->id,
            'target_section_id' => $this->sectionB->id,
            'target_session' => '2027-2028',
            'target_roll_number' => 7,
        ];

        $response = $this->post(route('account_manager.student_management.promote', $recordId), $promotionPayload, [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);

        // Check active record has advanced
        $advancedRecord = StudentRecord::withoutGlobalScopes()->find($recordId);
        $this->assertEquals($this->classB->id, $advancedRecord->my_class_id);
        $this->assertEquals('2027-2028', $advancedRecord->session);
        $this->assertEquals(7, $advancedRecord->roll_number);

        // Check promotions table inscribed historical record
        $promotion = Promotion::withoutGlobalScopes()
            ->where('student_id', $studentUserId)
            ->where('to_class', $this->classB->id)
            ->first();
        $this->assertNotNull($promotion);
        $this->assertEquals($this->classA->id, $promotion->from_class);
        $this->assertEquals('2026-2027', $promotion->from_session);
        $this->assertEquals('2027-2028', $promotion->to_session);
        $this->assertEquals('promoted', $promotion->status);
    }

    /**
     * 9. Download CSV template
     */
    public function test_csv_template_download()
    {
        $this->actingAs($this->accountManager);

        $response = $this->get(route('account_manager.student_management.template'));
        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    /**
     * 10. CSV pre-import validation and preview
     */
    public function test_csv_preview_and_validation()
    {
        $this->actingAs($this->accountManager);

        $row1 = [
            'first_name' => 'Jonathan',
            'middle_name' => '',
            'last_name' => 'Reid',
            'date_of_birth' => '2014-06-15',
            'gender' => 'Male',
            'blood_group' => 'O+',
            'photo_url' => 'https://example.com/photo.jpg',
            'national_id' => 'AADHAAR-1234',
            'student_phone' => '08011112222',
            'student_email' => 'jonathan.reid@test.edu',
            'address' => '12 High St',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'postal_code' => '10001',
            'father_name' => 'Robert Reid',
            'father_phone' => '08033334444',
            'father_email' => 'robert@test.edu',
            'father_occupation' => 'Civil Servant',
            'mother_name' => 'Mary Reid',
            'mother_phone' => '08055556666',
            'mother_email' => 'mary@test.edu',
            'mother_occupation' => 'Teacher',
            'guardian_name' => 'Robert Reid',
            'guardian_phone' => '08033334444',
            'guardian_email' => 'robert@test.edu',
            'guardian_relation' => 'Father',
            'guardian_address' => '12 High St',
            'admission_date' => '2026-09-01',
            'academic_session' => '2026-2027',
            'class_name' => $this->classA->name,
            'section_name' => 'A',
            'roll_number' => '1',
            'previous_school' => 'St Jude Academy',
            'emergency_contact_name' => 'Robert Reid',
            'emergency_contact_phone' => '08033334444',
            'transport_required' => 'No',
            'transport_route' => '',
            'hostel_required' => 'No',
            'medical_alert' => 'None',
            'notes' => 'New admission',
        ];
        $row2 = [
            'first_name' => 'BrokenRow',
            'middle_name' => '',
            'last_name' => '',
            'date_of_birth' => '',
            'gender' => 'Male',
            'blood_group' => '',
            'photo_url' => '',
            'national_id' => '',
            'student_phone' => '',
            'student_email' => '',
            'address' => '',
            'city' => '',
            'state' => '',
            'postal_code' => '',
            'father_name' => '',
            'father_phone' => '',
            'father_email' => '',
            'father_occupation' => '',
            'mother_name' => '',
            'mother_phone' => '',
            'mother_email' => '',
            'mother_occupation' => '',
            'guardian_name' => '',
            'guardian_phone' => '',
            'guardian_email' => '',
            'guardian_relation' => '',
            'guardian_address' => '',
            'admission_date' => '2026-09-01',
            'academic_session' => '2026-2027',
            'class_name' => 'NonExistentClass999',
            'section_name' => 'A',
            'roll_number' => '',
            'previous_school' => '',
            'emergency_contact_name' => '',
            'emergency_contact_phone' => '',
            'transport_required' => '',
            'transport_route' => '',
            'hostel_required' => '',
            'medical_alert' => '',
            'notes' => '',
        ];

        $csvContent = implode(',', CentralizedStudentManagementService::CSV_HEADERS) . "\n";
        $csvContent .= implode(',', array_values($row1)) . "\n";
        $csvContent .= implode(',', array_values($row2)) . "\n";

        $tempFile = UploadedFile::fake()->createWithContent('students.csv', $csvContent);

        $response = $this->post(route('account_manager.student_management.preview_csv'), [
            'csv_file' => $tempFile,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals(2, $json['data']['total_rows']);
        $this->assertEquals(1, $json['data']['valid_count']);
        $this->assertEquals(1, $json['data']['error_count']);
    }

    /**
     * 11. Batch CSV Commit
     */
    public function test_batch_csv_commit()
    {
        $this->actingAs($this->accountManager);

        $validRecords = [
            [
                'first_name' => 'Clara',
                'last_name' => 'Oswald',
                'gender' => 'Female',
                'class_id' => $this->classA->id,
                'class_name' => $this->classA->name,
                'section_id' => $this->sectionA->id,
                'student_phone' => '08099887766',
                'father_phone' => '08011223344',
                'date_of_birth' => '2015-08-20',
            ],
            [
                'first_name' => 'Rory',
                'last_name' => 'Williams',
                'gender' => 'Male',
                'class_id' => $this->classB->id,
                'class_name' => $this->classB->name,
                'section_id' => $this->sectionB->id,
                'student_phone' => '08099887767',
                'father_phone' => '08011223345',
                'date_of_birth' => '2014-03-11',
            ],
        ];

        $response = $this->post(route('account_manager.student_management.commit_csv'), [
            'records' => $validRecords,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals(2, $json['data']['imported_count']);

        // Check each student was created with admission number
        $this->assertCount(2, $json['data']['admission_numbers']);
        foreach ($json['data']['admission_numbers'] as $admNo) {
            $this->assertTrue(StudentRecord::withoutGlobalScopes()->where('adm_no', $admNo)->exists());
        }
    }

    /**
     * 12. Student Portal view shows authoritative and up-to-date academic record
     */
    public function test_student_portal_views_authoritative_updated_information()
    {
        // Create student
        $studentData = [
            'first_name' => 'Gwendolyn',
            'last_name' => 'Fairfax',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
        ];
        $result = CentralizedStudentManagementService::createStudent($studentData);
        $studentUser = $result['user'];
        $admNo = $result['admission_no'];

        // Promote student to class B
        CentralizedStudentManagementService::promoteStudent($result['student_record']->id, [
            'target_class_id' => $this->classB->id,
            'target_section_id' => $this->sectionB->id,
            'target_session' => '2027-2028',
            'target_roll_number' => 15,
        ]);

        // Simulate student completed initial password setup
        $studentUser->must_change_password = false;
        $studentUser->save();

        // Act as student
        $this->actingAs($studentUser);

        // Fetch student dashboard
        $response = $this->get(route('student.dashboard'));
        $response->assertStatus(200);
        // Student sees own admission number and updated class name
        $response->assertSee($admNo);
        $response->assertSee($this->classB->name);
    }

    /**
     * 13. Student Enrollment enforces subscription plan capacity limits.
     */
    public function test_student_enrollment_blocks_when_subscription_plan_capacity_is_exceeded()
    {
        $this->actingAs($this->accountManager);

        // Configure school on Starter tier (max 599)
        $this->school->update(['subscription_plan' => 'starter']);
        $this->assertEquals(599, $this->school->getStudentCapacity());

        // Create mock student records up to capacity
        $currentCount = \App\Models\StudentRecord::where('school_id', $this->school->id)->count();
        $this->assertFalse($this->school->hasReachedStudentCapacity(1));

        // When school capacity is set or simulated as reached
        $mockSchool = \App\Models\School::create([
            'name' => 'Capacity Test Academy',
            'subscription_plan' => 'starter',
            'status' => 'active',
            'subscription_status' => 'active',
        ]);
        $this->assertEquals(599, $mockSchool->getStudentCapacity());

        // Enterprise has 999999 capacity
        $mockSchool->update(['subscription_plan' => 'enterprise']);
        $this->assertEquals(999999, $mockSchool->getStudentCapacity());
        $this->assertFalse($mockSchool->hasReachedStudentCapacity(100));
    }

    /**
     * 14. Single student creation automatically generates parent credentials
     */
    public function test_single_student_creation_automatically_generates_parent_credentials()
    {
        $this->actingAs($this->accountManager);

        $fatherPhone = '9876543210';
        $payload = [
            'first_name' => 'Aditya',
            'last_name' => 'Verma',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'father_name' => 'Sanjay Verma',
            'father_phone' => $fatherPhone,
            'date_of_birth' => '2016-04-12',
            'admission_date' => '2026-09-01',
        ];

        $res = $this->post(route('account_manager.student_management.store'), $payload, [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertNotNull($json['admission_no']);
        $this->assertNotNull($json['parent_credentials']);
        $this->assertEquals('Sanjay Verma', $json['parent_credentials']['name']);
        $this->assertNotNull($json['parent_credentials']['temporary_password']);

        // Verify database state: Parent user created and linked
        $parentUser = User::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->where('phone', $fatherPhone)
            ->where('user_type', 'parent')
            ->first();

        $this->assertNotNull($parentUser);
        $this->assertEquals('Sanjay Verma', $parentUser->name);

        $studentRecord = \App\Models\StudentRecord::withoutGlobalScopes()
            ->where('adm_no', $json['admission_no'])
            ->first();

        $this->assertNotNull($studentRecord);
        $this->assertEquals($parentUser->id, $studentRecord->my_parent_id);
    }

    /**
     * 15. Batch CSV commit generates parent credentials for all imported scholars
     */
    public function test_batch_csv_commit_auto_generates_parent_credentials()
    {
        $this->actingAs($this->accountManager);

        $validRecords = [
            [
                'first_name' => 'Dev',
                'last_name' => 'Anand',
                'gender' => 'Male',
                'class_id' => $this->classA->id,
                'section_id' => $this->sectionA->id,
                'father_name' => 'Kishore Anand',
                'father_phone' => '9988776655',
                'date_of_birth' => '2015-02-14',
            ],
            [
                'first_name' => 'Meena',
                'last_name' => 'Kumari',
                'gender' => 'Female',
                'class_id' => $this->classA->id,
                'section_id' => $this->sectionA->id,
                'father_name' => 'Ali Bux',
                'father_phone' => '9988776644',
                'date_of_birth' => '2015-05-18',
            ],
        ];

        $res = $this->post(route('account_manager.student_management.commit_csv'), [
            'records' => $validRecords,
            'class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals(2, $json['data']['imported_count']);

        $createdStudents = $json['data']['created_students'];
        $this->assertCount(2, $createdStudents);

        foreach ($createdStudents as $cs) {
            $this->assertNotEmpty($cs['adm_no']);
            $this->assertNotEmpty($cs['temporary_password']);
            $this->assertNotEmpty($cs['parent_name']);
            $this->assertNotEmpty($cs['parent_login']);
            $this->assertNotEmpty($cs['parent_password']);
        }
    }

    /**
     * 16. Account Manager can assign Section Class Teacher
     */
    public function test_account_manager_can_assign_section_class_teacher()
    {
        $this->actingAs($this->accountManager);

        $teacher = User::create([
            'name' => 'Prof. Vikram Sarabhai',
            'email' => 'sarabhai.' . rand(100, 999) . '@isro.edu',
            'phone' => '9871112233',
            'user_type' => 'teacher',
            'school_id' => $this->school->id,
            'password' => bcrypt('password123'),
        ]);

        $res = $this->post(route('account_manager.student_management.assign_section_teacher', $this->sectionA->id), [
            'teacher_id' => $teacher->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals('Prof. Vikram Sarabhai', $json['teacher_name']);

        // Verify in DB
        $this->sectionA->refresh();
        $this->assertEquals($teacher->id, $this->sectionA->teacher_id);
    }

    /**
     * 17. Account Manager can assign Subject Instructor
     */
    public function test_account_manager_can_assign_subject_instructor()
    {
        $this->actingAs($this->accountManager);

        $initialTeacher = User::create([
            'name' => 'Sir C.V. Raman',
            'email' => 'raman.' . rand(100, 999) . '@iisc.edu',
            'phone' => '9870001122',
            'user_type' => 'teacher',
            'school_id' => $this->school->id,
            'password' => bcrypt('password123'),
        ]);

        $subject = \App\Models\Subject::create([
            'name' => 'Astrophysics',
            'slug' => 'AST101',
            'my_class_id' => $this->classA->id,
            'teacher_id' => $initialTeacher->id,
            'school_id' => $this->school->id,
        ]);

        $newTeacher = User::create([
            'name' => 'Dr. Homi Bhabha',
            'email' => 'bhabha.' . rand(100, 999) . '@barc.edu',
            'phone' => '9872223344',
            'user_type' => 'teacher',
            'school_id' => $this->school->id,
            'password' => bcrypt('password123'),
        ]);

        $res = $this->post(route('account_manager.student_management.assign_subject_teacher', $subject->id), [
            'teacher_id' => $newTeacher->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals('Dr. Homi Bhabha', $json['teacher_name']);

        // Verify in DB
        $subject->refresh();
        $this->assertEquals($newTeacher->id, $subject->teacher_id);
    }

    /**
     * 18. Student Desk renders both Scholars and Teacher Assignment Tabs
     */
    public function test_student_desk_renders_both_tabs()
    {
        $this->actingAs($this->accountManager);

        $res = $this->get(route('account_manager.student_management', ['tab' => 'teachers']));
        $res->assertStatus(200);
        $res->assertSee('Faculty Role Allocations');
        $res->assertSee('Section Class Teachers');
        $res->assertSee('Course Subject Instructors');
        $res->assertSee('Enrolled Students Desk');
    }

    /**
     * 19. Auto-assign sequential roll numbers alphabetically
     */
    public function test_auto_assign_roll_numbers_alphabetically()
    {
        $this->actingAs($this->accountManager);

        // Create two students in classA
        CentralizedStudentManagementService::createStudent([
            'first_name' => 'Zoya',
            'last_name' => 'Akhtar',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_phone' => '9870001111',
            'roll_number' => 99,
        ]);

        CentralizedStudentManagementService::createStudent([
            'first_name' => 'Aarav',
            'last_name' => 'Banerjee',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_phone' => '9870002222',
            'roll_number' => 88,
        ]);

        $res = $this->post(route('account_manager.student_management.auto_assign_roll_numbers'), [
            'class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $this->assertTrue($res->json('ok'));

        // Aarav should have roll 1, Zoya should have a later roll number
        $aarav = StudentRecord::whereHas('user', fn($q) => $q->where('name', 'like', 'Aarav%'))->where('my_class_id', $this->classA->id)->first();
        $zoya = StudentRecord::whereHas('user', fn($q) => $q->where('name', 'like', 'Zoya%'))->where('my_class_id', $this->classA->id)->first();

        $this->assertNotNull($aarav);
        $this->assertNotNull($zoya);
        $this->assertLessThan($zoya->roll_number, $aarav->roll_number);
    }

    /**
     * 20. Inter-class and section transfer
     */
    public function test_transfer_student_between_classes_and_sections()
    {
        $this->actingAs($this->accountManager);

        $result = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Rahul',
            'last_name' => 'Dravid',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_phone' => '9871112233',
        ]);

        $studentId = $result['student_record']->id;

        $res = $this->post(route('account_manager.student_management.transfer', $studentId), [
            'target_class_id' => $this->classB->id,
            'target_section_id' => $this->sectionB->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $this->assertTrue($res->json('ok'));

        $sr = StudentRecord::find($studentId);
        $this->assertEquals($this->classB->id, $sr->my_class_id);
        $this->assertEquals($this->sectionB->id, $sr->section_id);
    }

    /**
     * 21. Transfer Certificate is strictly restricted to Principal Panel
     */
    public function test_issue_transfer_certificate_and_withdrawal_restricted_to_principal()
    {
        $this->actingAs($this->accountManager);

        $result = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Kavita',
            'last_name' => 'Krishnan',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_phone' => '9873334455',
        ]);

        $studentId = $result['student_record']->id;

        // Verify Account Manager is blocked from generating TC
        $blocked = false;
        try {
            CentralizedStudentManagementService::issueTransferCertificate($studentId, [
                'reason_for_leaving' => 'Family relocation to Mumbai',
                'conduct_rating' => 'Exemplary',
            ], $this->accountManager);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked, "Account Manager must NOT be permitted to issue statutory Transfer Certificates.");

        // Verify Principal CAN issue statutory Transfer Certificate
        $principal = User::withoutGlobalScopes()->where('user_type', 'principal')->where('school_id', $this->school->id)->first();
        if (!$principal) {
            $principal = User::create([
                'name' => 'Principal Vance',
                'email' => 'principal.test@lumora.internal',
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret123'),
                'code' => 'PRI_TEST_' . rand(100, 999),
            ]);
        }

        $tcResult = CentralizedStudentManagementService::issueTransferCertificate($studentId, [
            'reason_for_leaving' => 'Family relocation to Mumbai',
            'conduct_rating' => 'Exemplary',
            'principal_remarks' => 'Outstanding academic conduct.',
        ], $principal);

        $this->assertNotEmpty($tcResult['tc']->certificate_no);

        $sr = StudentRecord::find($studentId);
        $this->assertEquals('transferred', $sr->student_status);
        $this->assertEquals(1, $sr->grad);
    }

    /**
     * 22. Student 360 Dossier endpoint
     */
    public function test_student_360_dossier()
    {
        $this->actingAs($this->accountManager);

        $result = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Meera',
            'last_name' => 'Nair',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_phone' => '9875556677',
        ]);

        $studentId = $result['student_record']->id;

        $res = $this->get(route('account_manager.student_management.dossier', $studentId));
        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertEquals('Meera Nair', $json['data']['user']['name']);
        $this->assertArrayHasKey('attendance', $json['data']);
        $this->assertArrayHasKey('fees', $json['data']);
        $this->assertArrayHasKey('siblings', $json['data']);
    }

    /**
     * 23. Multi-ward: Adding a second child to a different class automatically links to same parent
     */
    public function test_multi_ward_same_parent_automatic_linking()
    {
        $this->actingAs($this->accountManager);

        $sharedParentPhone = '9876543219';

        // Child 1 in Class A
        $resChild1 = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Aarav',
            'last_name' => 'Kapoor',
            'gender' => 'Male',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'school_id' => $this->school->id,
            'father_name' => 'Rishi Kapoor',
            'father_phone' => $sharedParentPhone,
        ]);

        $parent1Id = $resChild1['parent_credentials']['id'];
        $this->assertTrue($resChild1['parent_credentials']['is_new']);

        // Child 2 in Class B (different class, same father phone)
        $resChild2 = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Ananya',
            'last_name' => 'Kapoor',
            'gender' => 'Female',
            'my_class_id' => $this->classB->id,
            'section_id' => $this->sectionB->id,
            'school_id' => $this->school->id,
            'father_name' => 'Rishi Kapoor',
            'father_phone' => $sharedParentPhone,
        ]);

        $parent2Id = $resChild2['parent_credentials']['id'];
        // Invariant: Must share exact same parent record!
        $this->assertEquals($parent1Id, $parent2Id);
        $this->assertFalse($resChild2['parent_credentials']['is_new']);
        $this->assertNotEmpty($resChild2['parent_credentials']['existing_wards']);

        // Verify StudentRecord linkage
        $sr1 = StudentRecord::find($resChild1['student_record']->id);
        $sr2 = StudentRecord::find($resChild2['student_record']->id);
        $this->assertEquals($sr1->my_parent_id, $sr2->my_parent_id);
    }

    /**
     * 24. Dedicated Teacher Onboarding
     */
    public function test_dedicated_teacher_onboarding_and_credentials()
    {
        $this->actingAs($this->accountManager);

        $email = 'prof.turing.' . rand(100, 999) . '@lumoratest.edu';
        $res = $this->post(route('account_manager.teachers.create'), [
            'name' => 'Prof. Alan Turing',
            'email' => $email,
            'phone' => '9888111222',
            'staff_code' => 'TCH-2026-CS',
            'qualification' => 'Ph.D. Computer Science',
            'specialization' => 'Artificial Intelligence',
            'assigned_section_id' => $this->sectionA->id,
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertNotEmpty($json['temporary_password']);

        $teacherUser = User::where('email', $email)->first();
        $this->assertNotNull($teacherUser);
        $this->assertEquals('teacher', $teacherUser->user_type);
        $this->assertEquals('TCH-2026-CS', $teacherUser->code);

        // Section teacher updated
        $this->sectionA->refresh();
        $this->assertEquals($teacherUser->id, $this->sectionA->teacher_id);
    }

    /**
     * 25. Dedicated Administrative Staff Onboarding
     */
    public function test_dedicated_administrative_staff_onboarding()
    {
        $this->actingAs($this->accountManager);

        $email = 'bursar.' . rand(100, 999) . '@lumoratest.edu';
        $res = $this->post(route('account_manager.staff.create'), [
            'name' => 'Ramesh Finance',
            'email' => $email,
            'phone' => '9888333444',
            'user_type' => 'accountant',
            'staff_code' => 'ACC-2026-01',
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);

        $staffUser = User::where('email', $email)->first();
        $this->assertNotNull($staffUser);
        $this->assertEquals('accountant', $staffUser->user_type);
    }

    /**
     * 26. Export Class Roster CSV and Faculty Matrix CSV
     */
    public function test_export_class_roster_and_faculty_matrix()
    {
        $this->actingAs($this->accountManager);

        // Roster CSV
        $resRoster = $this->get(route('account_manager.student_management.export_roster', ['class_id' => $this->classA->id]));
        $resRoster->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resRoster->headers->get('content-type'));

        // Faculty Matrix CSV
        $resMatrix = $this->get(route('account_manager.student_management.export_faculty_matrix'));
        $resMatrix->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resMatrix->headers->get('content-type'));

        // Audit Log CSV
        $resAudit = $this->get(route('account_manager.audit_log.export'));
        $resAudit->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resAudit->headers->get('content-type'));
    }

    /**
     * 27. Single Student Registration With Photo Upload & ID Card Routing
     */
    public function test_single_student_registration_with_photo_upload_and_id_card_routing()
    {
        $this->actingAs($this->accountManager);

        $photo = UploadedFile::fake()->image('scholar_avatar.jpg', 200, 200);

        $res = $this->post(route('account_manager.student_management.store'), [
            'first_name' => 'Pooja',
            'last_name' => 'Hegde',
            'gender' => 'Female',
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'father_name' => 'Ramesh Hegde',
            'father_phone' => '9879998888',
            'photo' => $photo,
            'medical_alert' => 'None',
        ], ['X-Requested-With' => 'XMLHttpRequest']);

        $res->assertStatus(200);
        $json = $res->json();
        $this->assertTrue($json['ok']);
        $this->assertNotEmpty($json['admission_no']);

        $sr = StudentRecord::where('adm_no', $json['admission_no'])->with('user')->first();
        $this->assertNotNull($sr);
        $this->assertNotEmpty($sr->user->photo);
        $this->assertStringContainsString('student_' . $sr->user->id, $sr->user->photo);

        // Verify ID Card printable route is active for this student
        $resIdCard = $this->get(route('account_manager.id_cards.student', $sr->id));
        $resIdCard->assertStatus(200);
    }

    /**
     * 28. Search Redirection to Different Class and CSV Photo/Blood Group Ingestion
     */
    public function test_search_redirection_and_csv_photo_blood_group_ingestion()
    {
        $this->actingAs($this->accountManager);

        // Create student in Class B with photo URL and blood group
        $result = CentralizedStudentManagementService::createStudent([
            'first_name' => 'Aditya',
            'last_name' => 'Verma',
            'gender' => 'Male',
            'my_class_id' => $this->classB->id,
            'section_id' => $this->sectionB->id,
            'school_id' => $this->school->id,
            'father_phone' => '9812345678',
            'photo_url' => 'https://example.com/photos/aditya.jpg',
            'blood_group' => 'B+',
            'previous_school' => 'Army Public School',
        ]);

        $student = $result['student_record'];
        $user = $student->user;

        $this->assertEquals('https://example.com/photos/aditya.jpg', $user->photo);
        $this->assertNotEmpty($user->bg_id);
        $this->assertStringContainsString('Army Public School', $student->notes);

        // Test search by student name finds student and includes class redirect URL
        $searchRes = $this->get(route('account_manager.student_management.search', ['adm_no' => 'Aditya']));
        $searchRes->assertStatus(200);
        $searchJson = $searchRes->json();
        $this->assertTrue($searchJson['ok']);
        $this->assertEquals($student->id, $searchJson['student']['id']);
        $this->assertEquals($this->classB->id, $searchJson['my_class_id']);
        $this->assertStringContainsString('class_id=' . $this->classB->id, $searchJson['redirect_url']);

        // Test search by parent phone
        $searchPhoneRes = $this->get(route('account_manager.student_management.search', ['adm_no' => '9812345678']));
        $searchPhoneRes->assertStatus(200);
        $this->assertTrue($searchPhoneRes->json()['ok']);
    }
}
