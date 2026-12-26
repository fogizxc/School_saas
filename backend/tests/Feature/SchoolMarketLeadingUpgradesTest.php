<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\User;
use Tests\TestCase;

class SchoolMarketLeadingUpgradesTest extends TestCase
{
    protected $parent;
    protected $student;
    protected $student2;
    protected $principal;
    protected $accountant;
    protected $teacher;
    protected $myClass;
    protected $section;
    protected $studentRecord;
    protected $studentRecord2;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Services\TenantContext::setSchool(1);

        $this->myClass = MyClass::withoutGlobalScopes()->first() ?? MyClass::create(['name' => 'Grade 5', 'class_type_id' => 1, 'school_id' => 1]);
        $this->section = Section::withoutGlobalScopes()->where('my_class_id', $this->myClass->id)->first() ?? Section::create(['name' => 'A', 'my_class_id' => $this->myClass->id, 'school_id' => 1]);

        $this->parent = User::where('user_type', 'parent')->first();
        if (!$this->parent) {
            $this->parent = User::factory()->create([
                'user_type' => 'parent',
                'must_change_password' => false,
            ]);
        }

        $studentUser = User::where('user_type', 'student')->first();
        if (!$studentUser) {
            $studentUser = User::factory()->create([
                'user_type' => 'student',
                'must_change_password' => false,
            ]);
        }
        $this->student = $studentUser;

        $studentUser2 = User::where('user_type', 'student')->where('id', '!=', $studentUser->id)->first();
        if (!$studentUser2) {
            $studentUser2 = User::factory()->create([
                'user_type' => 'student',
                'must_change_password' => false,
            ]);
        }
        $this->student2 = $studentUser2;

        $this->studentRecord = StudentRecord::withoutGlobalScopes()->where('user_id', $this->student->id)->first() ?? StudentRecord::create([
            'user_id' => $this->student->id,
            'my_class_id' => $this->myClass->id,
            'section_id' => $this->section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'LUM/TEST/' . uniqid(),
            'session' => Qs::getCurrentSession(),
            'school_id' => 1,
        ]);
        $this->studentRecord->my_parent_id = $this->parent->id;
        $this->studentRecord->school_id = 1;
        $this->studentRecord->save();

        $this->studentRecord2 = StudentRecord::withoutGlobalScopes()->where('user_id', $this->student2->id)->first() ?? StudentRecord::create([
            'user_id' => $this->student2->id,
            'my_class_id' => $this->myClass->id,
            'section_id' => $this->section->id,
            'my_parent_id' => $this->parent->id,
            'adm_no' => 'LUM/TEST/' . uniqid(),
            'session' => Qs::getCurrentSession(),
            'school_id' => 1,
        ]);
        $this->studentRecord2->my_parent_id = $this->parent->id;
        $this->studentRecord2->school_id = 1;
        $this->studentRecord2->save();

        $this->principal = User::where('user_type', 'principal')->first() ?? User::factory()->create([
            'user_type' => 'principal',
            'must_change_password' => false,
        ]);
        $this->principal->must_change_password = false;
        $this->principal->save();

        $this->accountant = User::where('user_type', 'accountant')->first() ?? User::factory()->create([
            'user_type' => 'accountant',
            'must_change_password' => false,
        ]);
        $this->accountant->must_change_password = false;
        $this->accountant->save();

        $this->teacher = User::where('user_type', 'teacher')->first() ?? User::factory()->create([
            'user_type' => 'teacher',
            'must_change_password' => false,
        ]);
        $this->teacher->must_change_password = false;
        $this->teacher->save();
    }

    /**
     * Test 1: Parent & Student Report Card Access & Multi-Curriculum Scales
     */
    public function testParentAndStudentReportCardAccessAndCurriculumScaleSwitching()
    {
        $this->actingAs($this->parent);

        // CBSE scale
        $respCbse = $this->get(route('parent.report_card', ['child_id' => $this->studentRecord->id, 'scale' => 'cbse']));
        $respCbse->assertStatus(200);
        $respCbse->assertSee('Official Terminal Evaluation Dossier');
        $respCbse->assertSee('CBSE 9-Point');

        // GPA scale
        $respGpa = $this->get(route('parent.report_card', ['child_id' => $this->studentRecord->id, 'scale' => 'gpa']));
        $respGpa->assertStatus(200);
        $respGpa->assertSee('GPA 4.0');

        // IB scale
        $respIb = $this->get(route('parent.report_card', ['child_id' => $this->studentRecord->id, 'scale' => 'ib']));
        $respIb->assertStatus(200);
        $respIb->assertSee('IB 1-7');

        // Student portal direct access
        $this->actingAs($this->student);
        $respStudent = $this->get(route('student.report_card'));
        $respStudent->assertStatus(200);
        $respStudent->assertSee('Official Terminal Evaluation Dossier');
    }

    /**
     * Test 2: Campus Gate & Dismissal Safety QR Pickup Pass
     */
    public function testParentCampusGatePickupPassGeneration()
    {
        $this->actingAs($this->parent);
        $resp = $this->get(route('parent.pickup_pass', ['child_id' => $this->studentRecord->id]));
        $resp->assertStatus(200);
        $resp->assertSee('Authorized Student Dismissal Protocol');
        $resp->assertSee('LUM-PASS-');
        $resp->assertSee('Gate verification protocol active');
    }

    /**
     * Test 3: Principal Report Card Studio & Gate Security Pass Verification
     */
    public function testPrincipalReportCardStudioAndGateSecurityVerification()
    {
        $this->actingAs($this->principal);

        $indexResp = $this->get(route('principal.report_cards'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Master Terminal Report Card Studio');

        $viewResp = $this->get(route('principal.report_cards.view', ['id' => $this->studentRecord->id]));
        $viewResp->assertStatus(200);
        $viewResp->assertSee('Official Terminal Evaluation Dossier');

        // Verify gate pickup pass
        // Verify gate pickup pass using valid generated pass token and reject forged token
        $validToken = Qs::generateDailyPickupToken((int) $this->studentRecord->id, (int) $this->parent->id);
        $gateResp = $this->post(route('principal.gate.verify_pickup'), [
            'pass_code' => 'LUM-PASS-20261108-TESTPASS',
            'pass_code' => $validToken,
        ]);
        $gateResp->assertSessionHas('flash_success');

        $invalidGateResp = $this->post(route('principal.gate.verify_pickup'), [
            'pass_code' => 'LUM-PASS-20261108-FAKE9999',
        ]);
        $invalidGateResp->assertSessionHas('flash_danger');
    }

    /**
     * Test 4: Accountant Fee Defaulters Desk & Automated Sibling Concession
     */
    public function testAccountantDefaultersDeskAndAutomatedSiblingConcession()
    {
        $this->actingAs($this->accountant);

        // Ensure outstanding balance exists for second child
        $payment = Payment::first() ?? Payment::create([
            'title' => 'Tuition Term 2',
            'amount' => 1200,
            'my_class_id' => $this->myClass->id,
            'year' => Qs::getCurrentSession(),
        ]);

        $pr2 = PaymentRecord::where('student_id', $this->student2->id)->first() ?? PaymentRecord::create([
            'school_id' => 1,
            'payment_id' => $payment->id,
            'student_id' => $this->student2->id,
            'ref_no' => 'PAY-TEST-' . time(),
            'year' => Qs::getCurrentSession(),
            'balance' => 1000,
            'amt_paid' => 200,
            'paid' => 0,
        ]);
        $pr2->balance = 1000;
        $pr2->concession_amount = 0;
        $pr2->save();

        // View defaulters desk
        $resp = $this->get(route('accountant.defaulters'));
        $resp->assertStatus(200);
        $resp->assertSee('Tuition Defaulters');

        // Execute Sibling Concession Engine
        $concessionResp = $this->post(route('accountant.sibling_concession'));
        $concessionResp->assertSessionHas('flash_success');

        $pr2->refresh();
        $this->assertEquals(850, $pr2->balance); // 1000 - 15% (150) = 850
        $this->assertEquals(150, $pr2->concession_amount);
    }

    /**
     * Test 5: Smart Conflict-Free Timetable Sentinel
     */
    public function testSmartConflictFreeTimetableSentinel()
    {
        $this->actingAs($this->principal);

        $ts = TimeSlot::first() ?? TimeSlot::create([
            'ttr_id' => 1,
            'hour_from' => 8,
            'min_from' => 0,
            'meridian_from' => 'AM',
            'hour_to' => 9,
            'min_to' => 0,
            'meridian_to' => 'AM',
            'time_from' => '8:00 AM',
            'time_to' => '9:00 AM',
            'timestamp_from' => strtotime('8:00 AM'),
            'timestamp_to' => strtotime('9:00 AM'),
            'full' => '8:00 AM - 9:00 AM',
        ]);

        $ttr1 = TimeTableRecord::create([
            'name' => 'Grade 5 Routine ' . uniqid(),
            'my_class_id' => $this->myClass->id,
            'year' => Qs::getCurrentSession(),
        ]);

        $sub1 = Subject::create([
            'name' => 'Physics Laboratory ' . uniqid(),
            'slug' => 'PHY-LAB-' . uniqid(),
            'my_class_id' => $this->myClass->id,
            'teacher_id' => $this->teacher->id,
            'school_id' => 1,
        ]);

        $sub2 = Subject::create([
            'name' => 'Advanced Mechanics ' . uniqid(),
            'slug' => 'ADV-MEC-' . uniqid(),
            'my_class_id' => $this->myClass->id,
            'teacher_id' => $this->teacher->id,
            'school_id' => 1,
        ]);

        // Schedule first class with teacher
        TimeTable::create([
            'ttr_id' => $ttr1->id,
            'ts_id' => $ts->id,
            'day' => 'Monday',
            'subject_id' => $sub1->id,
            'school_id' => 1,
            'timestamp_from' => time(),
            'timestamp_to' => time() + 3600,
        ]);

        $ttr2 = TimeTableRecord::create([
            'name' => 'Grade 6 Routine ' . uniqid(),
            'my_class_id' => $this->myClass->id,
            'year' => Qs::getCurrentSession(),
        ]);

        // Attempt to book the same teacher in another class ($ttr2) for the exact same slot and day
        $conflictResp = $this->post(route('tt.store'), [
            'ttr_id' => $ttr2->id,
            'ts_id' => $ts->id,
            'day' => 'Monday',
            'subject_id' => $sub2->id,
        ]);

        // Should detect conflict and flash warning
        $conflictResp->assertSessionHas('flash_danger');
        $this->assertStringContainsString('SCHEDULING CONFLICT', session('flash_danger'));
    }

    protected function tearDown(): void
    {
        \App\Services\TenantContext::clearOverride();
        parent::tearDown();
    }
}
