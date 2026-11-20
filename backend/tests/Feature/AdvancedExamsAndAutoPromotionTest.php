<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\AutoPromotionService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdvancedExamsAndAutoPromotionTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $principal;
    protected User $schoolOwner;
    protected User $accountManager;
    protected MyClass $nurseryClass;
    protected MyClass $primaryClass;
    protected Section $nurserySection;
    protected Section $primarySection;

    protected function setUp(): void
    {
        parent::setUp();

        Qs::clearSettingsCache();
        \App\Models\Setting::withoutGlobalScope(\App\Scopes\SchoolScope::class)->updateOrCreate(['type' => 'current_session', 'school_id' => null], ['description' => '2025-2026']);

        $this->school = School::firstOrCreate(
            ['slug' => 'lumora-exam-promo-test'],
            [
                'name' => 'Lumora Exam & Promotion Academy',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addYear(),
                'current_session' => '2025-2026',
            ]
        );
        $this->school->update(['current_session' => '2025-2026']);

        $this->principal = User::firstOrCreate(
            ['email' => 'principal_promo@lumora.test'],
            [
                'name' => 'Head of School Promo',
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'principal_promo',
                'code' => 'PRIN_PROMO',
            ]
        );

        $this->schoolOwner = User::firstOrCreate(
            ['email' => 'owner_promo@lumora.test'],
            [
                'name' => 'School Owner Promo',
                'user_type' => 'school_owner',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'owner_promo',
                'code' => 'OWN_PROMO',
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['email' => 'am_promo@lumora.test'],
            [
                'name' => 'Account Manager Promo',
                'user_type' => 'account_manager',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'am_promo',
                'code' => 'AM_PROMO',
            ]
        );

        $this->nurseryClass = MyClass::firstOrCreate(
            ['name' => 'Nursery 1 Promo', 'school_id' => $this->school->id],
            ['class_type_id' => 1, 'pipeline_order' => 1]
        );

        $this->primaryClass = MyClass::firstOrCreate(
            ['name' => 'Primary 1 Promo', 'school_id' => $this->school->id],
            ['class_type_id' => 2, 'pipeline_order' => 2]
        );

        $this->nurseryClass->next_class_id = $this->primaryClass->id;
        $this->nurseryClass->save();

        $this->nurserySection = Section::firstOrCreate(
            ['name' => 'A', 'my_class_id' => $this->nurseryClass->id, 'school_id' => $this->school->id],
            ['active' => 1]
        );

        $this->primarySection = Section::firstOrCreate(
            ['name' => 'A', 'my_class_id' => $this->primaryClass->id, 'school_id' => $this->school->id],
            ['active' => 1]
        );
    }

    /**
     * Test 1: Principal & Owner can schedule arbitrary N-exams with flexible assessment components
     */
    public function test_flexible_n_exams_scheduling_and_components()
    {
        $session = Qs::getCurrentSession();

        // Exam 1: Mid-Term Assessment (30 CA + 70 Theory)
        $resp1 = $this->actingAs($this->principal)->post(route('exams.store'), [
            'name' => 'Mid-Term Formative Evaluation',
            'term' => 1,
            'category' => 'mid_term',
            'is_final' => 0,
            'assessment_weight' => 30,
            'theory_weight' => 70,
            'pass_percentage' => 35,
        ]);
        $resp1->assertRedirect();

        // Exam 2: Annual Final Promotion Examination (40 CA + 60 Theory)
        $resp2 = $this->actingAs($this->principal)->post(route('exams.store'), [
            'name' => 'Annual Final Promotion Examination',
            'term' => 3,
            'category' => 'final_exam',
            'is_final' => 1,
            'assessment_weight' => 40,
            'theory_weight' => 60,
            'pass_percentage' => 40,
        ]);
        $resp2->assertRedirect();

        $this->assertDatabaseHas('exams', [
            'name' => 'Mid-Term Formative Evaluation',
            'category' => 'mid_term',
            'is_final' => false,
            'assessment_weight' => 30,
            'theory_weight' => 70,
        ]);

        $this->assertDatabaseHas('exams', [
            'name' => 'Annual Final Promotion Examination',
            'category' => 'final_exam',
            'is_final' => true,
            'assessment_weight' => 40,
            'theory_weight' => 60,
        ]);
    }

    /**
     * Test 2: Classes can have N sections and pipeline progression order
     */
    public function test_classes_can_have_multiple_sections_and_progression_order()
    {
        // Add Section B to Nursery (School Owner authority required by governance policy)
        $respSec = $this->actingAs($this->schoolOwner)->post(route('sections.store'), [
            'name' => 'B',
            'my_class_id' => $this->nurseryClass->id,
            'active' => 1,
        ]);
        $respSec->assertStatus(200);

        // Add Section C to Nursery (School Owner authority required by governance policy)
        $respSecC = $this->actingAs($this->schoolOwner)->post(route('sections.store'), [
            'name' => 'C',
            'my_class_id' => $this->nurseryClass->id,
            'active' => 1,
        ]);
        $respSecC->assertStatus(200);

        $this->assertEquals(3, $this->nurseryClass->sections()->count());

        // Update pipeline progression order
        $respPipeline = $this->actingAs($this->principal)->post(route('principal.academics.promotions.pipeline'), [
            'pipeline' => [
                $this->nurseryClass->id => ['order' => 1, 'next_class_id' => $this->primaryClass->id],
                $this->primaryClass->id => ['order' => 2, 'next_class_id' => null],
            ]
        ]);
        $respPipeline->assertRedirect();

        $this->assertEquals(1, $this->nurseryClass->fresh()->pipeline_order);
        $this->assertEquals($this->primaryClass->id, $this->nurseryClass->fresh()->next_class_id);
    }

    /**
     * Test 3: Auto-promotion engine on final exam result publication
     * Passing students advance to next class; Nursery is vacated; failing students retained.
     */
    public function test_auto_promotion_engine_advances_passing_and_vacates_nursery()
    {
        $session = Qs::getCurrentSession();
        $nextSession = Qs::getNextSession();

        // Create Final Exam
        $finalExam = Exam::create([
            'name' => 'Session Final Promotion Exam',
            'term' => 3,
            'category' => 'final_exam',
            'is_final' => true,
            'assessment_weight' => 40,
            'theory_weight' => 60,
            'pass_percentage' => 33,
            'year' => $session,
            'school_id' => $this->school->id,
        ]);

        // Create Subject
        $subject = Subject::firstOrCreate(
            ['name' => 'English Basics Promo', 'my_class_id' => $this->nurseryClass->id, 'school_id' => $this->school->id],
            ['slug' => 'ENG_BASICS', 'teacher_id' => $this->principal->id]
        );

        // Create Student 1 (Passing Scholar in Nursery)
        $studentUser1 = User::create([
            'name' => 'Passing Toddler',
            'email' => 'pass_toddler@lumora.test',
            'user_type' => 'student',
            'password' => bcrypt('secret'),
            'school_id' => $this->school->id,
        ]);

        $studentRecord1 = StudentRecord::create([
            'user_id' => $studentUser1->id,
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'adm_no' => 'NUR/TEST/001',
            'session' => $session,
            'school_id' => $this->school->id,
        ]);

        Mark::create([
            'student_id' => $studentUser1->id,
            'subject_id' => $subject->id,
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'exam_id' => $finalExam->id,
            'tex1' => 85,
            'year' => $session,
            'school_id' => $this->school->id,
        ]);

        // Create Student 2 (Failing Scholar in Nursery)
        $studentUser2 = User::create([
            'name' => 'Failing Toddler',
            'email' => 'fail_toddler@lumora.test',
            'user_type' => 'student',
            'password' => bcrypt('secret'),
            'school_id' => $this->school->id,
        ]);

        $studentRecord2 = StudentRecord::create([
            'user_id' => $studentUser2->id,
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'adm_no' => 'NUR/TEST/002',
            'session' => $session,
            'school_id' => $this->school->id,
        ]);

        Mark::create([
            'student_id' => $studentUser2->id,
            'subject_id' => $subject->id,
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'exam_id' => $finalExam->id,
            'tex1' => 20, // below 33% threshold
            'year' => $session,
            'school_id' => $this->school->id,
        ]);

        // Trigger Auto-Promotion via Principal Result Release Gate
        $resp = $this->actingAs($this->principal)->post(route('principal.academics.toggle_release'), [
            'exam_id' => $finalExam->id,
            'term' => 'Term 3',
            'trigger_promotions' => 1,
        ]);
        $resp->assertRedirect();

        // Verify Student 1 is promoted to Primary Class in next session
        $this->assertEquals($this->primaryClass->id, $studentRecord1->fresh()->my_class_id);
        $this->assertEquals($nextSession, $studentRecord1->fresh()->session);
        $this->assertEquals('promoted', $studentRecord1->fresh()->promotion_status);

        // Verify Student 2 is retained in Nursery Class for next session
        $this->assertEquals($this->nurseryClass->id, $studentRecord2->fresh()->my_class_id);
        $this->assertEquals($nextSession, $studentRecord2->fresh()->session);
        $this->assertEquals('retained', $studentRecord2->fresh()->promotion_status);
    }

    /**
     * Test 4: Principal Grace Promotion Desk overrides retention
     */
    public function test_principal_can_grant_grace_promotion_with_mandatory_justification()
    {
        $session = Qs::getCurrentSession();
        $nextSession = Qs::getNextSession();

        $studentUser = User::create([
            'name' => 'Borderline Scholar',
            'email' => 'borderline@lumora.test',
            'user_type' => 'student',
            'password' => bcrypt('secret'),
            'school_id' => $this->school->id,
        ]);

        $studentRecord = StudentRecord::create([
            'user_id' => $studentUser->id,
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'adm_no' => 'NUR/GRACE/001',
            'session' => $session,
            'promotion_status' => 'retained',
            'school_id' => $this->school->id,
        ]);

        $resp = $this->actingAs($this->principal)->post(route('principal.academics.promotions.grace'), [
            'student_record_id' => $studentRecord->id,
            'reason' => 'Granted 3-mark grace concession due to extraordinary attendance and sports distinction.',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('flash_success');

        $refreshed = $studentRecord->fresh();
        $this->assertEquals($this->primaryClass->id, $refreshed->my_class_id);
        $this->assertEquals($nextSession, $refreshed->session);
        $this->assertEquals('grace_promoted', $refreshed->promotion_status);
        $this->assertStringContainsString('grace concession', $refreshed->grace_notes);

        $this->assertDatabaseHas('promotions', [
            'student_id' => $studentUser->id,
            'to_class' => $this->primaryClass->id,
            'status' => 'P',
            'promotion_type' => 'grace_override',
        ]);
    }

    /**
     * Test 5: Account Manager Nursery Intake Desk admits toddlers into vacated Nursery
     */
    public function test_account_manager_nursery_intake_admission()
    {
        // Account Manager loads Nursery Intake Desk
        $respDesk = $this->actingAs($this->accountManager)->get(route('account_manager.nursery_intake'));
        $respDesk->assertStatus(200);
        $respDesk->assertSee('Admissions Intake Desk');
        $respDesk->assertSee('Nursery');

        // Account Manager admits a new toddler into Nursery
        $respAdmit = $this->actingAs($this->accountManager)->post(route('account_manager.nursery_intake.admit'), [
            'name' => 'Baby Oliver Vance',
            'gender' => 'Male',
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'parent_name' => 'Mrs. Eleanor Vance',
            'parent_phone' => '+1 (555) 443-8899',
            'medical_alert' => 'Mild lactose sensitivity',
        ]);
        $respAdmit->assertRedirect();
        $respAdmit->assertSessionHas('flash_success');

        $this->assertDatabaseHas('users', [
            'name' => 'Baby Oliver Vance',
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);

        $this->assertDatabaseHas('student_records', [
            'my_class_id' => $this->nurseryClass->id,
            'section_id' => $this->nurserySection->id,
            'emergency_contact_name' => 'Mrs. Eleanor Vance',
            'medical_alert' => 'Mild lactose sensitivity',
        ]);
    }
}
