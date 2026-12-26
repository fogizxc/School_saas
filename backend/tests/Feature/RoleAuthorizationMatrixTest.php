<?php

namespace Tests\Feature;

use App\Models\School;
use App\Services\AuthorizationPolicyService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoleAuthorizationMatrixTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $softwareOwner;
    protected User $schoolOwner;
    protected User $bursar;
    protected User $teacher;
    protected User $student;
    protected User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'Matrix Academy ' . uniqid(),
            'slug' => 'matrix-acad-' . uniqid(),
            'status' => 'active',
        ]);

        $this->softwareOwner = User::create([
            'name' => 'SaaS Software Owner',
            'email' => 'sw_owner_' . uniqid() . '@platform.test',
            'user_type' => 'software_owner',
            'password' => bcrypt('password'),
            'school_id' => null,
            'must_change_password' => false,
        ]);

        $this->schoolOwner = User::create([
            'name' => 'School Owner Chairman',
            'email' => 'sch_owner_' . uniqid() . '@school.test',
            'user_type' => 'school_owner',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'must_change_password' => false,
        ]);

        $this->bursar = User::create([
            'name' => 'Bursar Financial Lead',
            'email' => 'bursar_' . uniqid() . '@school.test',
            'user_type' => 'accountant',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'must_change_password' => false,
        ]);

        $this->teacher = User::create([
            'name' => 'Senior Teacher',
            'email' => 'teacher_' . uniqid() . '@school.test',
            'user_type' => 'teacher',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'must_change_password' => false,
        ]);

        $this->student = User::create([
            'name' => 'Student Scholar',
            'email' => 'student_' . uniqid() . '@school.test',
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'must_change_password' => false,
        ]);

        $this->parent = User::create([
            'name' => 'Parent Guardian',
            'email' => 'parent_' . uniqid() . '@school.test',
            'user_type' => 'parent',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'must_change_password' => false,
        ]);
    }

    /**
     * Test: School Owner has sole authority to manage classes and fee structures.
     */
    public function test_school_owner_has_sole_class_and_fee_structure_authority()
    {
        // Positive
        $this->assertTrue(AuthorizationPolicyService::canManageClasses($this->schoolOwner));
        $this->assertTrue(AuthorizationPolicyService::canManageFeeStructure($this->schoolOwner));

        // Negative: Software Owner MUST NOT manage school classes or fee structures
        $this->assertFalse(AuthorizationPolicyService::canManageClasses($this->softwareOwner));
        $this->assertFalse(AuthorizationPolicyService::canManageFeeStructure($this->softwareOwner));

        // Negative: Bursar MUST NOT manage school classes or fee structures
        $this->assertFalse(AuthorizationPolicyService::canManageClasses($this->bursar));
        $this->assertFalse(AuthorizationPolicyService::canManageFeeStructure($this->bursar));

        // Negative: Teacher, Student, Parent
        $this->assertFalse(AuthorizationPolicyService::canManageClasses($this->teacher));
        $this->assertFalse(AuthorizationPolicyService::canManageClasses($this->student));
        $this->assertFalse(AuthorizationPolicyService::canManageClasses($this->parent));
    }

    /**
     * Test: Bursar holds independent authority to publish instalments and collect payments.
     */
    public function test_bursar_has_publishing_and_collection_authority()
    {
        // Positive: Bursar can publish instalments and collect payments
        $this->assertTrue(AuthorizationPolicyService::canPublishFeeInstalments($this->bursar));
        $this->assertTrue(AuthorizationPolicyService::canCollectPayments($this->bursar));
        $this->assertTrue(AuthorizationPolicyService::canSettlePlatformCommission($this->bursar));

        // Negative: Teachers cannot collect payments or publish instalments
        $this->assertFalse(AuthorizationPolicyService::canPublishFeeInstalments($this->teacher));
        $this->assertFalse(AuthorizationPolicyService::canCollectPayments($this->teacher));

        // Negative: Students and Parents cannot collect payments
        $this->assertFalse(AuthorizationPolicyService::canCollectPayments($this->student));
        $this->assertFalse(AuthorizationPolicyService::canCollectPayments($this->parent));
    }

    /**
     * Test: Software Owner alone configures platform commission rates.
     */
    public function test_software_owner_alone_configures_platform_commission()
    {
        // Positive
        $this->assertTrue(AuthorizationPolicyService::canConfigurePlatformCommission($this->softwareOwner));

        // Negative: School Owner and Bursar cannot configure platform-wide commission
        $this->assertFalse(AuthorizationPolicyService::canConfigurePlatformCommission($this->schoolOwner));
        $this->assertFalse(AuthorizationPolicyService::canConfigurePlatformCommission($this->bursar));
    }

    /**
     * Test: Role normalization and aliases.
     */
    public function test_role_normalization_and_aliases()
    {
        $this->assertEquals('software_owner', AuthorizationPolicyService::normalizeRole('super_admin'));
        $this->assertEquals('software_owner', AuthorizationPolicyService::normalizeRole('software_owner'));
        $this->assertEquals('school_owner', AuthorizationPolicyService::normalizeRole('admin'));
        $this->assertEquals('school_owner', AuthorizationPolicyService::normalizeRole('school_owner'));
        $this->assertEquals('accountant', AuthorizationPolicyService::normalizeRole('accountant'));
    }
}
