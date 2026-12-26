<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\DailyCashHandover;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalHumanAuditRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected MyClass $classA;
    protected Section $sectionA;
    protected User $owner;
    protected User $accountant;
    protected User $teacher;
    protected User $parent;
    protected User $studentUser;
    protected StudentRecord $studentRecord;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $uid = uniqid('qa_');

        $this->school = School::create([
            'name' => 'QA Model Academy ' . $uid,
            'code' => strtoupper(substr($uid, 0, 8)),
            'email' => "admin_{$uid}@qamodel.test",
            'phone' => '9876543210',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'current_session' => '2026-2027',
        ]);

        $classType = ClassType::firstOrCreate(['name' => 'Primary', 'code' => 'PRI']);

        $this->classA = MyClass::withoutGlobalScopes()->create([
            'name' => 'Grade 5 ' . $uid,
            'class_type_id' => $classType->id,
            'school_id' => $this->school->id,
        ]);

        $this->teacher = User::create([
            'name' => 'Priya Nair',
            'email' => "tch_{$uid}@qamodel.test",
            'username' => "tch_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'teacher',
            'code' => 'TCH' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->sectionA = Section::withoutGlobalScopes()->create([
            'name' => 'A',
            'my_class_id' => $this->classA->id,
            'teacher_id' => $this->teacher->id,
            'active' => 1,
            'school_id' => $this->school->id,
        ]);

        $this->owner = User::create([
            'name' => 'Campus Owner',
            'email' => "owner_{$uid}@qamodel.test",
            'username' => "own_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'school_owner',
            'code' => 'OWN' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->accountant = User::create([
            'name' => 'Bursar Clerk',
            'email' => "acc_{$uid}@qamodel.test",
            'username' => "acc_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'accountant',
            'code' => 'ACC' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->parent = User::create([
            'name' => 'Rohan Mehta',
            'email' => "par_{$uid}@qamodel.test",
            'username' => "par_{$uid}",
            'phone' => '9811100022',
            'password' => Hash::make('Password@123!'),
            'user_type' => 'parent',
            'code' => 'PAR' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->studentUser = User::create([
            'name' => 'Aarav Mehta',
            'email' => "stu_{$uid}@qamodel.test",
            'username' => "stu_{$uid}",
            'password' => Hash::make('15052014'),
            'user_type' => 'student',
            'code' => 'STU' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->studentRecord = StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentUser->id,
            'my_parent_id' => $this->parent->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'QA-' . strtoupper(substr($uid, -6)),
            'session' => '2026-2027',
            'school_id' => $this->school->id,
            'father_name' => 'Rohan Mehta',
            'father_phone' => '9811100022',
            'student_status' => 'active',
            'grad' => false,
        ]);

        $this->superAdmin = User::create([
            'name' => 'School Super Admin',
            'email' => "sa_{$uid}@qamodel.test",
            'username' => "sa_{$uid}",
            'password' => Hash::make('Password@123!'),
            'user_type' => 'super_admin',
            'code' => 'SA' . strtoupper(substr($uid, -5)),
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        TenantContext::setSchoolId($this->school->id);
    }

    protected function tearDown(): void
    {
        TenantContext::clearOverride();
        parent::tearDown();
    }

    public function test_owner_cash_handover_ledger_is_idempotent_across_repeated_date_requests()
    {
        $first = $this->actingAs($this->owner)->get('/owner/cash-handover?date=2026-11-28');
        $first->assertStatus(200);

        $second = $this->actingAs($this->owner)->get('/owner/cash-handover?date=2026-11-28');
        $second->assertStatus(200);

        $rows = DailyCashHandover::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->whereDate('handover_date', '2026-11-28')
            ->get();

        $this->assertCount(1, $rows);
    }

    public function test_accountant_student_management_hides_account_manager_only_links_and_resolves_dossier()
    {
        $res = $this->actingAs($this->accountant)->get(route('accountant.student_management'));
        $res->assertStatus(200);
        $res->assertDontSee('/account-manager/credentials', false);
        $res->assertDontSee('/account-manager/id-cards/', false);
        $res->assertDontSee('/account-manager/student-management/', false);
        $res->assertSee('/accountant/student-management', false);

        $dossier = $this->actingAs($this->accountant)
            ->getJson(route('accountant.student_management.dossier', $this->studentRecord->id));
        $dossier->assertStatus(200)->assertJson(['ok' => true]);
    }

    public function test_parent_and_student_pages_avoid_broken_checkout_fallbacks_missing_assets_and_fake_attendance()
    {
        $parentFees = $this->actingAs($this->parent)->get(route('parent.fees'));
        $parentFees->assertStatus(200);
        $parentFees->assertDontSee('/payments/checkout/1', false);
        $parentFees->assertDontSee('student-leo.jpg', false);
        $parentFees->assertDontSee('styles.min.css', false);

        $parentDash = $this->actingAs($this->parent)->get('/parent/dashboard');
        $parentDash->assertStatus(200);
        $parentDash->assertDontSee('/payments/checkout/1', false);
        $parentDash->assertDontSee('student-leo.jpg', false);

        $childrenBefore = $this->actingAs($this->parent)->get(route('my_children'));
        $childrenBefore->assertStatus(200);
        $childrenBefore->assertSee('Not marked yet');
        $childrenBefore->assertDontSee('95% (Excellent)');
        $childrenBefore->assertDontSee('student-leo.jpg', false);
        $childrenBefore->assertDontSee('student-emma.jpg', false);

        StudentDailyAttendance::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'student_record_id' => $this->studentRecord->id,
            'attendance_date' => '2026-11-28',
            'status' => 'present',
            'marked_by' => $this->teacher->id,
        ]);

        $childrenAfter = $this->actingAs($this->parent)->get(route('my_children'));
        $childrenAfter->assertStatus(200);
        $childrenAfter->assertSee('100% (Excellent)');

        $studentFees = $this->actingAs($this->studentUser)->get(route('student.fees'));
        $studentFees->assertStatus(200);
        $studentFees->assertDontSee('/payments/checkout/1', false);
        $studentFees->assertDontSee('styles.min.css', false);
        $studentFees->assertDontSee('student-leo.jpg', false);
    }

    public function test_payments_select_year_handles_empty_year_without_missing_parameter_500()
    {
        $emptyRes = $this->actingAs($this->accountant)->post(route('payments.select_year'), [
            'year' => '',
        ]);
        $emptyRes->assertRedirect(route('payments.index'));

        $validRes = $this->actingAs($this->accountant)->post(route('payments.select_year'), [
            'year' => '2026-2027',
        ]);
        $validRes->assertRedirect(route('payments.show', '2026-2027'));
    }

    public function test_exams_edit_missing_record_and_qs_helpers_are_safe()
    {
        $res = $this->actingAs($this->superAdmin)->get('/exams/99999999/edit');
        $res->assertRedirect(route('exams.index'));

        $settingsMap = Qs::getSettingsMap($this->school->id);
        $this->assertIsArray($settingsMap);

        $urgent = Qs::getActiveUrgentAnnouncement();
        $this->assertNull($urgent);
    }
}
