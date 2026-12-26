<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Book;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PromotionEcosystemEnhancementsTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $principal;
    protected User $accountant;
    protected User $accountManager;
    protected User $studentUser;
    protected User $parentUser;
    protected StudentRecord $studentRecord;
    protected MyClass $class1;
    protected MyClass $class2;
    protected Section $secA;
    protected Section $secB;
    protected Exam $exam;
    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        Qs::clearSettingsCache();
        \App\Models\Setting::updateOrCreate(['type' => 'current_session'], ['description' => '2025-2026']);

        $this->school = School::firstOrCreate(
            ['slug' => 'lumora-promo-eco-test'],
            [
                'name' => 'Lumora Promo Ecosystem Academy',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addYear(),
                'current_session' => '2025-2026',
            ]
        );
        $this->school->update(['current_session' => '2025-2026']);
        \App\Services\TenantContext::setSchool($this->school);
        \App\Models\Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $this->school->id, 'type' => 'current_session'],
            ['description' => '2025-2026']
        );
        Qs::clearSettingsCache();

        $this->principal = User::firstOrCreate(
            ['email' => 'principal_eco@lumora.test'],
            [
                'name' => 'Principal Eco Leader',
                'user_type' => 'principal',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'principal_eco',
                'code' => 'PRIN_ECO',
            ]
        );

        $this->accountant = User::firstOrCreate(
            ['email' => 'accountant_eco@lumora.test'],
            [
                'name' => 'Chief Accountant Eco',
                'user_type' => 'accountant',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'accountant_eco',
                'code' => 'ACC_ECO',
            ]
        );

        $this->accountManager = User::firstOrCreate(
            ['email' => 'am_eco@lumora.test'],
            [
                'name' => 'Account Manager Eco',
                'user_type' => 'account_manager',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'am_eco',
                'code' => 'AM_ECO',
            ]
        );

        $this->parentUser = User::firstOrCreate(
            ['email' => 'parent_eco@lumora.test'],
            [
                'name' => 'Parent Eleanor Eco',
                'user_type' => 'parent',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'parent_eco',
                'code' => 'PAR_ECO',
            ]
        );

        $this->studentUser = User::firstOrCreate(
            ['email' => 'student_eco@lumora.test'],
            [
                'name' => 'Scholar Liam Eco',
                'user_type' => 'student',
                'school_id' => $this->school->id,
                'password' => bcrypt('secret'),
                'username' => 'student_eco',
                'code' => 'STU_ECO',
            ]
        );

        $this->class1 = MyClass::firstOrCreate(
            ['name' => 'Grade 5 Eco', 'school_id' => $this->school->id],
            ['class_type_id' => 1, 'pipeline_order' => 1]
        );

        $this->class2 = MyClass::firstOrCreate(
            ['name' => 'Grade 6 Eco', 'school_id' => $this->school->id],
            ['class_type_id' => 1, 'pipeline_order' => 2]
        );

        $this->class1->next_class_id = $this->class2->id;
        $this->class1->save();

        $this->secA = Section::firstOrCreate(
            ['name' => 'A', 'my_class_id' => $this->class1->id],
            ['active' => 1, 'school_id' => $this->school->id]
        );

        $this->secB = Section::firstOrCreate(
            ['name' => 'B', 'my_class_id' => $this->class1->id],
            ['active' => 1, 'school_id' => $this->school->id]
        );

        $this->studentRecord = StudentRecord::firstOrCreate(
            ['user_id' => $this->studentUser->id],
            [
                'my_class_id' => $this->class1->id,
                'section_id' => $this->secA->id,
                'my_parent_id' => $this->parentUser->id,
                'adm_no' => 'ADM/ECO/991',
                'session' => '2025-2026',
                'school_id' => $this->school->id,
                'year_admitted' => '2025',
                'grad' => 0,
                'promotion_status' => 'regular',
            ]
        );

        $this->exam = Exam::firstOrCreate(
            ['name' => 'Annual Final Exam Eco', 'year' => '2025-2026', 'school_id' => $this->school->id],
            [
                'term' => 3,
                'is_final' => true,
                'pass_percentage' => 33,
                'theory_weight' => 70,
                'assessment_weight' => 30,
            ]
        );

        $this->subject = Subject::firstOrCreate(
            ['slug' => 'math-eco', 'school_id' => $this->school->id],
            [
                'name' => 'Mathematics Eco',
                'my_class_id' => $this->class1->id,
                'teacher_id' => $this->principal->id,
            ]
        );
    }

    /**
     * Deliverable 1: Automated Fee Schedule Rollover (Accountant Desk)
     */
    public function test_accountant_annual_fee_schedule_rollover_desk_and_execution()
    {
        $this->actingAs($this->accountant);

        // 1. View Fee Rollover Desk
        $resp = $this->get(route('accountant.fee_rollover'));
        $resp->assertStatus(200);
        $resp->assertSee('One-Click Annual Fee Schedule Rollover');

        // Create base fee for class 2
        $payment = Payment::firstOrCreate(
            ['title' => 'Tuition Fee Grade 6', 'my_class_id' => $this->class2->id, 'year' => '2025-2026'],
            ['amount' => 1200, 'ref_no' => 'PAY/2025/TEST6', 'school_id' => $this->school->id]
        );

        // Simulate promoted student in next session
        $this->studentRecord->update([
            'my_class_id' => $this->class2->id,
            'session' => '2026-2027',
        ]);

        // 2. Execute Rollover
        $postResp = $this->post(route('accountant.fee_rollover.execute'), [
            'target_session' => '2026-2027',
        ]);
        $postResp->assertRedirect();
        $postResp->assertSessionHas('flash_success');

        // 3. Verify PaymentRecord automatically created for promoted student in new session
        $pr = PaymentRecord::where('student_id', $this->studentUser->id)
            ->where('year', '2026-2027')
            ->first();

        $this->assertNotNull($pr, "Expected PaymentRecord generated for promoted scholar in 2026-2027.");
        $this->assertEquals(1200, $pr->balance);
        $this->assertEquals('pending', $pr->status);
    }

    /**
     * Deliverable 2: Smart Section Auto-Balancing (Principal Desk)
     */
    public function test_principal_smart_section_auto_balancing_academic_and_gender()
    {
        $this->actingAs($this->principal);

        // Create 2 additional students in Class 1
        $s2 = User::create([
            'name' => 'Scholar Maria Eco',
            'email' => 'maria.eco@lumora.test',
            'gender' => 'Female',
            'user_type' => 'student',
            'password' => bcrypt('secret'),
            'school_id' => $this->school->id,
        ]);
        StudentRecord::create([
            'user_id' => $s2->id,
            'my_class_id' => $this->class1->id,
            'section_id' => $this->secA->id,
            'adm_no' => 'ADM/ECO/992',
            'session' => '2025-2026',
            'school_id' => $this->school->id,
            'year_admitted' => '2025',
            'grad' => 0,
        ]);

        // 1. Balance via Academic Snake Draft
        $resp = $this->post(route('principal.academics.sections.balance'), [
            'my_class_id' => $this->class1->id,
            'strategy' => 'academic_snake',
            'max_capacity' => 30,
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('flash_success');

        // 2. Balance via Gender Parity
        $resp2 = $this->post(route('principal.academics.sections.balance'), [
            'my_class_id' => $this->class1->id,
            'strategy' => 'gender',
            'max_capacity' => 30,
        ]);
        $resp2->assertRedirect();
        $resp2->assertSessionHas('flash_success');
    }

    /**
     * Deliverable 3: Closed-Loop Compartment / Supplementary Re-Exam Workflow
     */
    public function test_principal_closed_loop_compartment_re_exam_evaluation()
    {
        $this->actingAs($this->principal);

        // Fail candidate initially
        $this->studentRecord->update([
            'promotion_status' => 'compartment_pending',
        ]);

        // Evaluate passing re-exam (Score = 65%)
        $resp = $this->post(route('principal.academics.promotions.re_exam'), [
            'student_record_id' => $this->studentRecord->id,
            'score' => 65.0,
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('flash_success');

        $this->studentRecord->refresh();
        $this->assertEquals('promoted_compartment', $this->studentRecord->promotion_status);
        $this->assertEquals($this->class2->id, $this->studentRecord->my_class_id);
        $this->assertEquals(65.0, $this->studentRecord->compartment_score);

        // Verify Promotion ledger has compartment certificate code
        $promo = Promotion::where('student_id', $this->studentUser->id)->latest()->first();
        $this->assertNotNull($promo);
        $this->assertEquals('compartment_passed', $promo->promotion_type);
        $this->assertStringStartsWith('COMP-', $promo->promotion_code);
    }

    /**
     * Deliverable 4: Principal Bell Curve Radar & Grade Inflation Sentinel
     */
    public function test_principal_bell_curve_radar_and_moderation_scaling()
    {
        $this->actingAs($this->principal);

        // Record a mark
        Mark::create([
            'student_id' => $this->studentUser->id,
            'my_class_id' => $this->class1->id,
            'section_id' => $this->secA->id,
            'subject_id' => $this->subject->id,
            'exam_id' => $this->exam->id,
            'tex1' => 45.0,
            'exm' => 30.0,
            'year' => '2025-2026',
            'school_id' => $this->school->id,
        ]);

        // View Moderation Radar
        $resp = $this->get(route('principal.academics.moderation_radar'));
        $resp->assertStatus(200);
        $resp->assertSee('Bell Curve Radar');

        // Apply Moderation Scaling (+3.5 marks)
        $scaleResp = $this->post(route('principal.academics.moderation_radar.scale'), [
            'exam_id' => $this->exam->id,
            'subject_id' => $this->subject->id,
            'scaling_factor' => 3.5,
        ]);
        $scaleResp->assertRedirect();
        $scaleResp->assertSessionHas('flash_success');

        $mark = Mark::where('student_id', $this->studentUser->id)
            ->where('subject_id', $this->subject->id)
            ->first();
        $this->assertEquals(48.5, $mark->tex1);
    }

    /**
     * Deliverable 5: Digital Annual Promotion Certificate & Public Verification
     */
    public function test_digital_annual_promotion_certificate_and_public_verification()
    {
        $promoCode = 'PROM-LUMORA99';

        Promotion::create([
            'student_id' => $this->studentUser->id,
            'from_class' => $this->class1->id,
            'to_class' => $this->class2->id,
            'from_section' => $this->secA->id,
            'to_section' => $this->secB->id,
            'grad' => 0,
            'from_session' => '2025-2026',
            'to_session' => '2026-2027',
            'status' => 'P',
            'promotion_type' => 'regular',
            'promotion_code' => $promoCode,
            'certificate_issued_at' => now(),
            'authorized_by' => $this->principal->id,
            'school_id' => $this->school->id,
        ]);

        // Principal View
        $this->actingAs($this->principal);
        $resp = $this->get(route('principal.certificates.promotion', $promoCode));
        $resp->assertStatus(200);
        $resp->assertSee('Certificate of Academic Advancement');
        $resp->assertSee($promoCode);

        // Public Verification without Authentication
        auth()->logout();
        $pubResp = $this->get(route('promotions.verify_public', $promoCode));
        $pubResp->assertStatus(200);
        $pubResp->assertSee('Certificate of Academic Advancement');
        $pubResp->assertSee($this->studentUser->name);
        $pubResp->assertSee('OFFICIALLY PROMOTED');
    }

    /**
     * Deliverable 6: "Welcome to Next Grade" Transition Kit
     */
    public function test_student_and_parent_welcome_to_next_grade_transition_kit()
    {
        Promotion::create([
            'student_id' => $this->studentUser->id,
            'from_class' => $this->class1->id,
            'to_class' => $this->class2->id,
            'from_section' => $this->secA->id,
            'to_section' => $this->secB->id,
            'grad' => 0,
            'from_session' => '2025-2026',
            'to_session' => '2026-2027',
            'status' => 'P',
            'promotion_type' => 'regular',
            'promotion_code' => 'PROM-KIT-' . uniqid(),
            'certificate_issued_at' => now(),
            'authorized_by' => $this->principal->id,
            'school_id' => $this->school->id,
        ]);

        Book::create([
            'name' => 'Advanced Calculus & Analytical Geometry',
            'my_class_id' => $this->class2->id,
            'author' => 'Dr. Euler',
            'school_id' => $this->school->id,
            'total_copies' => 15,
        ]);

        // Student View
        $this->actingAs($this->studentUser);
        $sResp = $this->get(route('student.transition_kit'));
        $sResp->assertStatus(200);
        $sResp->assertSee('Welcome to Your Next Grade');
        $sResp->assertSee('Prescribed Library Booklist');

        $sCert = $this->get(route('student.promotion_certificate'));
        $sCert->assertStatus(200);

        // Parent View
        $this->actingAs($this->parentUser);
        $pResp = $this->get(route('parent.transition_kit', $this->studentRecord->id));
        $pResp->assertStatus(200);
        $pResp->assertSee('Transition Kit');

        $pCert = $this->get(route('parent.promotion_certificate', $this->studentRecord->id));
        $pCert->assertStatus(200);
    }

    /**
     * Deliverable 7: Nursery Toddler Health & Immunization Passport (Account Manager Intake)
     */
    public function test_account_manager_toddler_health_and_immunization_passport()
    {
        $this->actingAs($this->accountManager);

        $deskResp = $this->get(route('account_manager.nursery_intake'));
        $deskResp->assertStatus(200);
        $deskResp->assertSee('Admissions Intake Desk');

        $admitResp = $this->post(route('account_manager.nursery_intake.admit'), [
            'name' => 'Toddler Arthur Pendelton',
            'gender' => 'Male',
            'my_class_id' => $this->class1->id,
            'section_id' => $this->secA->id,
            'parent_name' => 'Lady Guinevere Pendelton',
            'parent_phone' => '+1 (555) 992-1049',
            'medical_alert' => 'Nut allergy; carries auto-injector',
            'dietary_restrictions' => 'Vegetarian & Nut-free',
            'authorized_pickup_info' => 'Lady Guinevere (Mother), Sir Lancelot (Uncle)',
            'immunization_checklist' => ['Polio (OPV/IPV)', 'MMR', 'BCG', 'Hepatitis B'],
        ]);

        $admitResp->assertRedirect();
        $admitResp->assertSessionHas('flash_success');

        $toddler = StudentRecord::whereHas('user', fn($q) => $q->where('name', 'Toddler Arthur Pendelton'))->first();
        $this->assertNotNull($toddler, "Expected toddler student record created.");
        $this->assertEquals('Vegetarian & Nut-free', $toddler->dietary_restrictions);
        $this->assertStringContainsString('Polio', $toddler->immunization_checklist);
        $this->assertStringContainsString('Sir Lancelot', $toddler->authorized_pickup_info);
    }

    /**
     * Deliverable 8: Multi-Year Cumulative Academic Transcript Studio
     */
    public function test_principal_multi_year_cumulative_academic_transcript_studio()
    {
        $this->actingAs($this->principal);

        // Record marks in session 1
        Mark::create([
            'student_id' => $this->studentUser->id,
            'my_class_id' => $this->class1->id,
            'section_id' => $this->secA->id,
            'subject_id' => $this->subject->id,
            'exam_id' => $this->exam->id,
            'tex1' => 88.0,
            'year' => '2024-2025',
            'school_id' => $this->school->id,
        ]);

        // Record marks in session 2
        Mark::create([
            'student_id' => $this->studentUser->id,
            'my_class_id' => $this->class2->id,
            'section_id' => $this->secB->id,
            'subject_id' => $this->subject->id,
            'exam_id' => $this->exam->id,
            'tex1' => 92.0,
            'year' => '2025-2026',
            'school_id' => $this->school->id,
        ]);

        $resp = $this->get(route('principal.transcripts.student', $this->studentRecord->id));
        $resp->assertStatus(200);
        $resp->assertSee('Cumulative Academic Transcript');
        $resp->assertSee('Cumulative GPA');
        $resp->assertSee('TRANS-');
    }
}
