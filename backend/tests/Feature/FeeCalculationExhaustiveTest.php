<?php

namespace Tests\Feature;

use App\Models\ClassFeeStructure;
use App\Models\ClassFeeStructureItem;
use App\Models\ClassType;
use App\Models\FeeComponent;
use App\Models\FeeStructureInstalment;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeeCalculationExhaustiveTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $owner;
    protected User $accountant;
    protected MyClass $class;
    protected Section $section;
    protected ClassType $classType;
    protected FeeCalculationEngineService $calcEngine;
    protected BursarFeePublishingService $publishingService;

    // Components
    protected FeeComponent $compTuition;
    protected FeeComponent $compExam;
    protected FeeComponent $compDevLevy;
    protected FeeComponent $compAdmission;
    protected FeeComponent $compRobotics;
    protected FeeComponent $compTransport;
    protected FeeComponent $compHostel;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'contacts' => [['input' => '+919876543210', 'wa_id' => '919876543210']],
                'messages' => [['id' => 'wamid.HBgLMTIzNDU2Nzg5MA==']],
            ], 200),
        ]);

        $this->school = School::create([
            'name' => 'Exhaustive Academy ' . Str::random(4),
            'slug' => 'exhaustive-acad-' . Str::random(6),
            'code' => 'EXA-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => 'META-PHONE-EXA',
            'whatsapp_waba_id' => 'META-WABA-EXA',
            'whatsapp_access_token' => 'secret_token_exa',
            'whatsapp_sender_phone' => '+919876543210',
            'daily_late_fine' => 100.00,
            'late_fine_enabled' => true,
        ]);

        TenantContext::setSchool($this->school);

        $this->classType = ClassType::firstOrCreate(
            ['code' => 'PRI'],
            ['name' => 'Primary']
        );

        $this->owner = User::create([
            'name' => 'Owner Exhaustive',
            'email' => 'owner_exa_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->school->id,
            'code' => 'EXO-' . Str::random(6),
        ]);

        $this->accountant = User::create([
            'name' => 'Bursar Exhaustive',
            'email' => 'bursar_exa_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'accountant',
            'school_id' => $this->school->id,
            'code' => 'EXB-' . Str::random(6),
        ]);

        $this->class = MyClass::create([
            'name' => 'Grade 8 Alpha',
            'class_type_id' => $this->classType->id,
            'school_id' => $this->school->id,
        ]);

        $this->section = Section::create([
            'name' => 'Section A',
            'my_class_id' => $this->class->id,
            'teacher_id' => null,
            'school_id' => $this->school->id,
        ]);

        // Fee Components
        $this->compTuition = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Academic Tuition',
            'code' => 'TUI_' . Str::random(4),
            'category' => 'tuition',
            'billing_type' => 'recurring',
            'requirement_type' => 'mandatory',
            'default_amount' => 10000.00,
            'is_active' => true,
        ]);

        $this->compExam = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Termly Examination Fee',
            'code' => 'EXM_' . Str::random(4),
            'category' => 'examination',
            'billing_type' => 'recurring',
            'requirement_type' => 'mandatory',
            'default_amount' => 2000.00,
            'is_active' => true,
        ]);

        $this->compDevLevy = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Infrastructure & Development Levy',
            'code' => 'DEV_' . Str::random(4),
            'category' => 'development',
            'billing_type' => 'annual_one_time',
            'requirement_type' => 'mandatory',
            'default_amount' => 5000.00,
            'is_active' => true,
        ]);

        $this->compAdmission = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'New Admission Fee',
            'code' => 'ADM_' . Str::random(4),
            'category' => 'admission',
            'billing_type' => 'admission_only',
            'requirement_type' => 'mandatory',
            'default_amount' => 8000.00,
            'is_active' => true,
        ]);

        $this->compRobotics = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Optional Robotics Club',
            'code' => 'ROB_' . Str::random(4),
            'category' => 'activity',
            'billing_type' => 'recurring',
            'requirement_type' => 'optional',
            'default_amount' => 3000.00,
            'is_active' => true,
        ]);

        $this->compTransport = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'School Bus Transit',
            'code' => 'TRN_' . Str::random(4),
            'category' => 'transport',
            'billing_type' => 'recurring',
            'requirement_type' => 'conditional',
            'applicable_condition' => 'transport_required',
            'default_amount' => 4000.00,
            'is_active' => true,
        ]);

        $this->compHostel = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Hostel Boarding & Lodging',
            'code' => 'HST_' . Str::random(4),
            'category' => 'hostel',
            'billing_type' => 'recurring',
            'requirement_type' => 'conditional',
            'applicable_condition' => 'hostel_required',
            'default_amount' => 6000.00,
            'is_active' => true,
        ]);

        $this->calcEngine = new FeeCalculationEngineService();
        $this->publishingService = new BursarFeePublishingService(new ParentContactResolutionService());
    }

    protected function createStudent(string $name, string $status = 'continuing', bool $transport = false, bool $hostel = false): array
    {
        $user = User::create([
            'name' => $name,
            'email' => 'stu_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        $sr = StudentRecord::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'adm_no' => 'ADM-' . Str::random(5),
            'session' => '2026-2027',
            'student_status' => $status,
            'transport_required' => $transport,
            'hostel_required' => $hostel,
            'father_name' => 'Father of ' . $name,
            'father_phone' => '+919876543210',
            'mother_name' => 'Mother of ' . $name,
            'mother_phone' => '+919876543211',
            'grad' => 0,
        ]);

        return [$user, $sr];
    }

    public function test_formula_mathematical_precision_for_different_term_counts()
    {
        $items = [
            ['term_1_amount' => 10000.00, 'billing_type' => 'recurring', 'requirement_type' => 'mandatory', 'is_included' => true],
            ['term_1_amount' => 2000.00, 'billing_type' => 'recurring', 'requirement_type' => 'mandatory', 'is_included' => true],
            ['term_1_amount' => 5000.00, 'billing_type' => 'annual_one_time', 'requirement_type' => 'mandatory', 'is_included' => true],
            ['term_1_amount' => 8000.00, 'billing_type' => 'admission_only', 'requirement_type' => 'mandatory', 'is_included' => true],
            ['term_1_amount' => 3000.00, 'billing_type' => 'recurring', 'requirement_type' => 'optional', 'is_included' => true],
            ['term_1_amount' => 4000.00, 'billing_type' => 'recurring', 'requirement_type' => 'conditional', 'is_included' => true],
        ];

        // 1. 4-Term schedule (R * 4 + A)
        $totals4 = $this->calcEngine->calculateTotals($items, 4);
        $this->assertEquals(12000.00, $totals4['recurring_total']);
        $this->assertEquals(5000.00, $totals4['annual_total']);
        $this->assertEquals(8000.00, $totals4['admission_fee_total']);
        $this->assertEquals(4000.00, $totals4['conditional_recurring_total']);
        $this->assertEquals(17000.00, $totals4['term_1_total']); // R + A
        $this->assertEquals(12000.00, $totals4['subsequent_terms_total']); // R
        $this->assertEquals(53000.00, $totals4['total_annual_fee']); // 12000 * 4 + 5000 = 53000

        // 2. 3-Term schedule (R * 3 + A)
        $totals3 = $this->calcEngine->calculateTotals($items, 3);
        $this->assertEquals(41000.00, $totals3['total_annual_fee']); // 12000 * 3 + 5000 = 41000

        // 3. 2-Term schedule (R * 2 + A)
        $totals2 = $this->calcEngine->calculateTotals($items, 2);
        $this->assertEquals(29000.00, $totals2['total_annual_fee']); // 12000 * 2 + 5000 = 29000
    }

    public function test_term1_new_admission_vs_continuing_student_billing()
    {
        // Structure with Tuition (10000), Exam (2000), Dev Levy (5000), Admission (8000)
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compExam->id, 'term_1_amount' => 2000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compDevLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time'],
            ['fee_component_id' => $this->compAdmission->id, 'term_1_amount' => 8000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'admission_only'],
            ['fee_component_id' => $this->compRobotics->id, 'term_1_amount' => 3000.00, 'requirement_type' => 'optional', 'billing_type' => 'recurring'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$studentNew, $srNew] = $this->createStudent('Alice Newcomer', 'new_admission');
        [$studentCont, $srCont] = $this->createStudent('Bob Veteran', 'continuing');

        // Bursar publishes Term 1
        $term1Instalment = $published->instalments()->where('instalment_number', 1)->first();
        $res = $this->publishingService->publishTerm($term1Instalment, $this->accountant->id);

        $this->assertTrue($res['ok']);
        $this->assertEquals(2, $res['students_billed']);

        // Assert Student New payable in Term 1 = 12000 + 5000 + 8000 = 25000
        $prNew = PaymentRecord::where('student_id', $studentNew->id)
            ->where('fee_structure_instalment_id', $term1Instalment->id)
            ->first();
        $this->assertNotNull($prNew);
        $this->assertEquals(25000.00, (float) $prNew->balance);
        $this->assertEquals(25000.00, (float) $prNew->total_payable);

        // Assert Student Continuing payable in Term 1 = 12000 + 5000 = 17000 (NO admission fee)
        $prCont = PaymentRecord::where('student_id', $studentCont->id)
            ->where('fee_structure_instalment_id', $term1Instalment->id)
            ->first();
        $this->assertNotNull($prCont);
        $this->assertEquals(17000.00, (float) $prCont->balance);
        $this->assertEquals(17000.00, (float) $prCont->total_payable);
    }

    public function test_subsequent_terms_bill_only_recurring_fee_for_both_new_and_continuing()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compExam->id, 'term_1_amount' => 2000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compDevLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time'],
            ['fee_component_id' => $this->compAdmission->id, 'term_1_amount' => 8000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'admission_only'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$studentNew, $srNew] = $this->createStudent('Charlie Newcomer', 'new_admission');
        [$studentCont, $srCont] = $this->createStudent('Diana Senior', 'continuing');

        // Bursar publishes Term 2
        $term2Instalment = $published->instalments()->where('instalment_number', 2)->first();
        $res = $this->publishingService->publishTerm($term2Instalment, $this->accountant->id);

        $this->assertTrue($res['ok']);

        // In Term 2, recurring only (R = 12000). NO development levy (5000), NO admission fee (8000)
        $prNewT2 = PaymentRecord::where('student_id', $studentNew->id)
            ->where('fee_structure_instalment_id', $term2Instalment->id)
            ->first();
        $this->assertEquals(12000.00, (float) $prNewT2->balance);
        $this->assertEquals(12000.00, (float) $prNewT2->total_payable);

        $prContT2 = PaymentRecord::where('student_id', $studentCont->id)
            ->where('fee_structure_instalment_id', $term2Instalment->id)
            ->first();
        $this->assertEquals(12000.00, (float) $prContT2->balance);
        $this->assertEquals(12000.00, (float) $prContT2->total_payable);
    }

    public function test_conditional_transport_and_hostel_components()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compDevLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time'],
            ['fee_component_id' => $this->compTransport->id, 'term_1_amount' => 4000.00, 'requirement_type' => 'conditional', 'billing_type' => 'recurring', 'applicable_condition' => 'transport_required'],
            ['fee_component_id' => $this->compHostel->id, 'term_1_amount' => 6000.00, 'requirement_type' => 'conditional', 'billing_type' => 'recurring', 'applicable_condition' => 'hostel_required'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$studentBase, $srBase] = $this->createStudent('Base Student', 'continuing', false, false);
        [$studentBus, $srBus] = $this->createStudent('Bus Student', 'continuing', true, false);
        [$studentHostel, $srHostel] = $this->createStudent('Hostel Student', 'continuing', false, true);
        [$studentBoth, $srBoth] = $this->createStudent('Both Student', 'continuing', true, true);

        $term1Instalment = $published->instalments()->where('instalment_number', 1)->first();
        $this->publishingService->publishTerm($term1Instalment, $this->accountant->id);

        // Base student: 10000 + 5000 = 15000
        $prBase = PaymentRecord::where('student_id', $studentBase->id)->where('fee_structure_instalment_id', $term1Instalment->id)->first();
        $this->assertEquals(15000.00, (float) $prBase->balance);

        // Bus student: 15000 + 4000 = 19000
        $prBus = PaymentRecord::where('student_id', $studentBus->id)->where('fee_structure_instalment_id', $term1Instalment->id)->first();
        $this->assertEquals(19000.00, (float) $prBus->balance);

        // Hostel student: 15000 + 6000 = 21000
        $prHostel = PaymentRecord::where('student_id', $studentHostel->id)->where('fee_structure_instalment_id', $term1Instalment->id)->first();
        $this->assertEquals(21000.00, (float) $prHostel->balance);

        // Both: 15000 + 4000 + 6000 = 25000
        $prBoth = PaymentRecord::where('student_id', $studentBoth->id)->where('fee_structure_instalment_id', $term1Instalment->id)->first();
        $this->assertEquals(25000.00, (float) $prBoth->balance);
    }

    public function test_concessions_and_scholarships_deducted_accurately()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compDevLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$student, $sr] = $this->createStudent('Scholar Student', 'continuing');

        $term1 = $published->instalments()->where('instalment_number', 1)->first();
        $this->publishingService->publishTerm($term1, $this->accountant->id);

        $pr = PaymentRecord::where('student_id', $student->id)->where('fee_structure_instalment_id', $term1->id)->first();
        $this->assertEquals(15000.00, (float) $pr->balance);

        // Apply ₹3,000 concession
        $pr->concession_amount = 3000.00;
        $pr->concession_status = 'approved';
        $pr->recalculateBalance();
        $pr->save();

        $this->assertEquals(12000.00, (float) $pr->balance);
        $this->assertEquals(12000.00, (float) $pr->total_payable);

        // Re-publish term: concession must NOT be wiped out
        $this->publishingService->publishTerm($term1, $this->accountant->id);
        $prFresh = $pr->fresh();
        $this->assertEquals(12000.00, (float) $prFresh->balance);
        $this->assertEquals(3000.00, (float) $prFresh->concession_amount);
    }

    public function test_late_fee_accrual_and_recalculation_preserves_conditional_fees()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
            ['fee_component_id' => $this->compDevLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time'],
            ['fee_component_id' => $this->compTransport->id, 'term_1_amount' => 4000.00, 'requirement_type' => 'conditional', 'billing_type' => 'recurring', 'applicable_condition' => 'transport_required'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$studentBus, $srBus] = $this->createStudent('Bus Student Overdue', 'continuing', true, false);

        $term1 = $published->instalments()->where('instalment_number', 1)->first();
        $this->publishingService->publishTerm($term1, $this->accountant->id);

        $pr = PaymentRecord::where('student_id', $studentBus->id)->where('fee_structure_instalment_id', $term1->id)->first();
        $this->assertEquals(19000.00, (float) $pr->balance); // 10000 + 5000 + 4000

        // Accrue ₹300 late fee penalty
        $pr->late_fee_amount = 300.00;
        $pr->recalculateBalance();
        $pr->save();

        // Must be exactly 19000 + 300 = 19300. (Bug where transport 4000 was lost is prevented!)
        $this->assertEquals(19300.00, (float) $pr->balance);
        $this->assertEquals(19300.00, (float) $pr->total_payable);
    }

    public function test_partial_payment_and_ledger_status_transitions()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$student, $sr] = $this->createStudent('Instalment Payer', 'continuing');

        $term1 = $published->instalments()->where('instalment_number', 1)->first();
        $this->publishingService->publishTerm($term1, $this->accountant->id);

        $pr = PaymentRecord::where('student_id', $student->id)->where('fee_structure_instalment_id', $term1->id)->first();
        $this->assertEquals(10000.00, (float) $pr->balance);
        $this->assertEquals('unpaid', $pr->status);
        $this->assertFalse((bool) $pr->paid);

        // 1. Partial payment of ₹4,000
        $pr->amt_paid = 4000.00;
        $pr->recalculateBalance();
        $pr->save();

        $this->assertEquals(6000.00, (float) $pr->balance);
        $this->assertEquals('partial', $pr->status);
        $this->assertFalse((bool) $pr->paid);

        // 2. Final payment of remaining ₹6,000
        $pr->amt_paid = 10000.00;
        $pr->recalculateBalance();
        $pr->save();

        $this->assertEquals(0.00, (float) $pr->balance);
        $this->assertEquals('paid', $pr->status);
        $this->assertTrue((bool) $pr->paid);
    }

    public function test_idempotency_of_bursar_term_publishing()
    {
        $itemsData = [
            ['fee_component_id' => $this->compTuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring'],
        ];

        $draft = $this->calcEngine->saveDraft($this->school->id, $this->class->id, '2026-2027', $itemsData, 4);
        $published = $this->calcEngine->publishStructure($draft, $this->owner->id);

        [$student, $sr] = $this->createStudent('Idempotent Student', 'continuing');

        $term1 = $published->instalments()->where('instalment_number', 1)->first();

        // First publish
        $res1 = $this->publishingService->publishTerm($term1, $this->accountant->id);
        $this->assertEquals(1, $res1['students_billed']);

        $prCount1 = PaymentRecord::where('fee_structure_instalment_id', $term1->id)->count();
        $this->assertEquals(1, $prCount1);

        // Make partial payment
        $pr = PaymentRecord::where('fee_structure_instalment_id', $term1->id)->first();
        $pr->amt_paid = 5000.00;
        $pr->balance = 5000.00;
        $pr->status = 'partial';
        $pr->save();

        // Second publish (idempotent run)
        $res2 = $this->publishingService->publishTerm($term1, $this->accountant->id);
        $this->assertEquals(1, $res2['students_billed']);

        $prCount2 = PaymentRecord::where('fee_structure_instalment_id', $term1->id)->count();
        $this->assertEquals(1, $prCount2); // No duplicate record created!

        $prFresh = $pr->fresh();
        $this->assertEquals(5000.00, (float) $prFresh->amt_paid); // Paid amount not wiped!
        $this->assertEquals(5000.00, (float) $prFresh->balance); // Balance remains correct!
    }
}
