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
use App\Models\WhatsAppNotification;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolFeeStructureAndBursarPublishingTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $ownerA;
    protected User $principalA;
    protected User $adminA;
    protected User $accountantA;
    protected User $parentA;
    protected User $studentA1;
    protected User $studentA2;
    protected User $studentA3;
    protected StudentRecord $studentRecordA1;
    protected StudentRecord $studentRecordA2;
    protected StudentRecord $studentRecordA3;
    protected MyClass $classA;
    protected Section $sectionA;
    protected ClassType $classType;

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

        // 1. Setup School A
        $this->schoolA = School::create([
            'name' => 'Cambridge International School',
            'slug' => 'cambridge-intl-' . Str::random(6),
            'code' => 'CIS-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => 'META-PHONE-1001',
            'whatsapp_waba_id' => 'META-WABA-2001',
            'whatsapp_access_token' => 'meta_token_secret_123',
            'whatsapp_sender_phone' => '+919876543210',
            'daily_late_fine' => 100.00,
            'late_fine_enabled' => true,
        ]);

        // 2. Setup School B
        $this->schoolB = School::create([
            'name' => 'Stanford High Campus',
            'slug' => 'stanford-high-' . Str::random(6),
            'code' => 'SHC-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        // Class Type
        $this->classType = ClassType::firstOrCreate(
            ['code' => 'SEC'],
            ['name' => 'Secondary']
        );

        // School Owner for School A
        $this->ownerA = User::create([
            'name' => 'Proprietor Sterling',
            'email' => 'owner_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolA->id,
            'code' => 'OWN-' . Str::random(6),
        ]);

        // Principal for School A
        $this->principalA = User::create([
            'name' => 'Principal Skinner',
            'email' => 'principal_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'principal',
            'school_id' => $this->schoolA->id,
            'code' => 'PRN-' . Str::random(6),
        ]);

        // Admin for School A
        $this->adminA = User::create([
            'name' => 'Admin Chalmers',
            'email' => 'admin_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'admin',
            'school_id' => $this->schoolA->id,
            'code' => 'ADM-' . Str::random(6),
        ]);

        // Bursar / Accountant for School A
        $this->accountantA = User::create([
            'name' => 'Bursar Vance',
            'email' => 'bursar_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'accountant',
            'school_id' => $this->schoolA->id,
            'code' => 'ACC-' . Str::random(6),
        ]);

        // Parent for School A
        $this->parentA = User::create([
            'name' => 'Arthur Pendelton',
            'email' => 'parent_' . Str::random(6) . '@family.com',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'parent',
            'phone' => '+919876543210',
            'school_id' => $this->schoolA->id,
            'code' => 'PRT-' . Str::random(6),
        ]);

        // Class & Section
        TenantContext::setSchool($this->schoolA);
        $this->classA = MyClass::create([
            'name' => 'Grade 10 Senior',
            'class_type_id' => $this->classType->id,
            'school_id' => $this->schoolA->id,
        ]);

        $this->sectionA = Section::create([
            'name' => 'A',
            'my_class_id' => $this->classA->id,
            'active' => 1,
            'school_id' => $this->schoolA->id,
        ]);

        // Student 1: Father phone + Mother phone available
        $this->studentA1 = User::create([
            'name' => 'Liam Pendelton',
            'email' => 'student1_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        $this->studentRecordA1 = StudentRecord::create([
            'user_id' => $this->studentA1->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'ADM-1001',
            'my_parent_id' => $this->parentA->id,
            'school_id' => $this->schoolA->id,
            'session' => '2026-2027',
            'year_admitted' => '2026',
            'student_status' => 'active',
            'father_name' => 'Arthur Pendelton',
            'father_phone' => '+919876543210',
            'mother_name' => 'Eleanor Pendelton',
            'mother_phone' => '+919876543211',
            'transport_required' => false,
            'hostel_required' => false,
        ]);

        // Student 2: Father phone MISSING, Mother phone available (Mother fallback)
        $this->studentA2 = User::create([
            'name' => 'Sophia Martinez',
            'email' => 'student2_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        $this->studentRecordA2 = StudentRecord::create([
            'user_id' => $this->studentA2->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'ADM-1002',
            'school_id' => $this->schoolA->id,
            'session' => '2026-2027',
            'year_admitted' => '2026',
            'student_status' => 'active',
            'father_name' => null,
            'father_phone' => null, // Missing Father
            'mother_name' => 'Maria Martinez',
            'mother_phone' => '+919811122233', // Valid Mother
            'transport_required' => true,
            'hostel_required' => false,
        ]);

        // Student 3: Neither Father nor Mother phone available (Exception)
        $this->studentA3 = User::create([
            'name' => 'Lucas Wright',
            'email' => 'student3_' . Str::random(6) . '@cambridge.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        $this->studentRecordA3 = StudentRecord::create([
            'user_id' => $this->studentA3->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'ADM-1003',
            'school_id' => $this->schoolA->id,
            'session' => '2026-2027',
            'year_admitted' => '2026',
            'student_status' => 'new_admission',
            'father_name' => 'John Wright',
            'father_phone' => null,
            'mother_name' => 'Clara Wright',
            'mother_phone' => null,
            'transport_required' => false,
            'hostel_required' => false,
        ]);
    }

    /**
     * 1. Test class and section creation is restricted STRICTLY to the School Owner.
     */
    public function test_class_and_section_creation_restricted_strictly_to_school_owner(): void
    {
        // 1a. Principal attempts to create a class -> 403 Forbidden
        $responsePrincipal = $this->actingAs($this->principalA, 'api')
            ->postJson('/api/v1/academic/classes', [
                'name' => 'Class Created by Principal',
                'class_type_id' => $this->classType->id,
            ]);
        $responsePrincipal->assertStatus(403);

        // 1b. Admin attempts to create a class -> 403 Forbidden
        $responseAdmin = $this->actingAs($this->adminA, 'api')
            ->postJson('/api/v1/academic/classes', [
                'name' => 'Class Created by Admin',
                'class_type_id' => $this->classType->id,
            ]);
        $responseAdmin->assertStatus(403);

        // 1c. School Owner creates a class -> 201 Created & Auto Section A initialized
        $responseOwner = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/classes', [
                'name' => 'Grade 11 Advanced',
                'class_type_id' => $this->classType->id,
            ]);
        $responseOwner->assertStatus(201);
        $responseOwner->assertJson([
            'ok' => true,
            'data' => [
                'class' => ['name' => 'Grade 11 Advanced'],
                'section' => ['name' => 'A'],
            ],
        ]);

        $createdClassId = $responseOwner->json('data.class.id');
        $this->assertDatabaseHas('my_classes', [
            'id' => $createdClassId,
            'school_id' => $this->schoolA->id,
            'name' => 'Grade 11 Advanced',
        ]);
        $this->assertDatabaseHas('sections', [
            'my_class_id' => $createdClassId,
            'name' => 'A',
            'school_id' => $this->schoolA->id,
        ]);

        // 1d. School Owner creates an additional Section 'B'
        $responseSection = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/sections', [
                'name' => 'B',
                'my_class_id' => $createdClassId,
            ]);
        $responseSection->assertStatus(201);
        $this->assertDatabaseHas('sections', [
            'my_class_id' => $createdClassId,
            'name' => 'B',
            'school_id' => $this->schoolA->id,
        ]);
    }

    /**
     * 2. Test master fee components catalogue seeding and custom component creation.
     */
    public function test_default_master_catalogue_seeded_and_custom_component_created(): void
    {
        // Fetch fee components -> auto-seeds default catalogue (Tuition, Development Levy, etc.)
        $response = $this->actingAs($this->ownerA, 'api')
            ->getJson('/api/v1/school-owner/fee-components');

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);
        $data = $response->json('data');

        $this->assertGreaterThanOrEqual(8, count($data));

        // Verify standard mandatory recurring and annual one-time presets
        $tuition = collect($data)->firstWhere('code', 'TUI');
        $this->assertNotNull($tuition);
        $this->assertEquals('mandatory', $tuition['requirement_type']);
        $this->assertEquals('recurring', $tuition['billing_type']);

        $devLevy = collect($data)->firstWhere('code', 'DEV');
        $this->assertNotNull($devLevy);
        $this->assertEquals('mandatory', $devLevy['requirement_type']);
        $this->assertEquals('annual_one_time', $devLevy['billing_type']);

        // School Owner defines custom component: Smart Class Technology
        $customResponse = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/fee-components', [
                'name' => 'Smart Class & Interactive Panels',
                'code' => 'SMT',
                'category' => 'infrastructure',
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'default_amount' => 1500.00,
                'description' => 'Interactive digital display and cloud learning portal',
            ]);

        $customResponse->assertStatus(201);
        $this->assertDatabaseHas('fee_components', [
            'school_id' => $this->schoolA->id,
            'code' => 'SMT',
            'billing_type' => 'recurring',
        ]);
    }

    /**
     * 3. Test mathematical precision of the Fee Calculation Engine:
     * - Recurring Total: R
     * - Annual One-Time Total: A
     * - Term 1: R + A
     * - Terms 2..N: R
     * - Total Annual Fee: (R * N) + A
     */
    public function test_fee_calculation_engine_mathematical_precision(): void
    {
        $engine = new FeeCalculationEngineService();

        // Sample items:
        // Recurring: Tuition (₹15,000), Exam (₹2,000), ICT (₹2,500) -> R = ₹19,500
        // Annual One-Time: Development Levy (₹8,000) -> A = ₹8,000
        $items = [
            [
                'is_included' => true,
                'term_1_amount' => 15000.00,
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
            ],
            [
                'is_included' => true,
                'term_1_amount' => 2000.00,
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
            ],
            [
                'is_included' => true,
                'term_1_amount' => 2500.00,
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
            ],
            [
                'is_included' => true,
                'term_1_amount' => 8000.00,
                'requirement_type' => 'mandatory',
                'billing_type' => 'annual_one_time',
            ],
        ];

        // 3a. For 4 terms
        $totals4 = $engine->calculateTotals($items, 4);
        $this->assertEquals(19500.00, $totals4['recurring_total']);
        $this->assertEquals(8000.00, $totals4['annual_total']);
        $this->assertEquals(27500.00, $totals4['term_1_total']); // R + A
        $this->assertEquals(19500.00, $totals4['subsequent_terms_total']); // R
        $this->assertEquals(86000.00, $totals4['total_annual_fee']); // (19500 * 4) + 8000 = 86000

        $schedule4 = $engine->generateSchedulePreview($items, 4);
        $this->assertCount(4, $schedule4['instalments']);
        $this->assertEquals(27500.00, $schedule4['instalments'][0]['total_amount']);
        $this->assertEquals(19500.00, $schedule4['instalments'][1]['total_amount']);
        $this->assertEquals(19500.00, $schedule4['instalments'][2]['total_amount']);
        $this->assertEquals(19500.00, $schedule4['instalments'][3]['total_amount']);

        // Verify penny sum matches total annual fee exactly:
        $sum4 = array_sum(array_column($schedule4['instalments'], 'total_amount'));
        $this->assertEquals(86000.00, $sum4);

        // 3b. For 3 terms (Trimester)
        $totals3 = $engine->calculateTotals($items, 3);
        $this->assertEquals(27500.00, $totals3['term_1_total']);
        $this->assertEquals(19500.00, $totals3['subsequent_terms_total']);
        $this->assertEquals(66500.00, $totals3['total_annual_fee']); // (19500 * 3) + 8000 = 66500

        $schedule3 = $engine->generateSchedulePreview($items, 3);
        $sum3 = array_sum(array_column($schedule3['instalments'], 'total_amount'));
        $this->assertEquals(66500.00, $sum3);
    }

    /**
     * 4. Test School Owner publication sets immutable snapshot and draft instalments,
     * without prematurely notifying parents or activating payment.
     */
    public function test_school_owner_publishing_sets_immutable_version_and_draft_instalments(): void
    {
        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $components = FeeComponent::where('school_id', $this->schoolA->id)->get();

        $tuition = $components->firstWhere('code', 'TUI');
        $devLevy = $components->firstWhere('code', 'DEV');
        $exam = $components->firstWhere('code', 'EXAM');

        $itemsPayload = [
            ['fee_component_id' => $tuition->id, 'term_1_amount' => 12000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
            ['fee_component_id' => $devLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time', 'is_included' => true],
            ['fee_component_id' => $exam->id, 'term_1_amount' => 1500.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
        ];

        // 4a. Save Draft Structure
        $draftResponse = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/fee-structures/draft', [
                'my_class_id' => $this->classA->id,
                'year' => '2026-2027',
                'instalment_count' => 4,
                'items' => $itemsPayload,
                'notes' => 'Grade 10 2026-2027 Standard Curriculum Fee Structure',
            ]);

        $draftResponse->assertStatus(200);
        $structureId = $draftResponse->json('data.structure.id');

        // Confirm status is draft and no payment records exist
        $this->assertDatabaseHas('class_fee_structures', [
            'id' => $structureId,
            'status' => 'draft',
        ]);
        $this->assertEquals(0, PaymentRecord::where('school_id', $this->schoolA->id)->count());

        // 4b. School Owner Publishes Structure
        $publishResponse = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/fee-structures/publish', [
                'structure_id' => $structureId,
            ]);

        $publishResponse->assertStatus(200);
        $publishResponse->assertJson(['ok' => true]);

        $published = ClassFeeStructure::findOrFail($structureId);
        $this->assertEquals('published', $published->status);
        $this->assertEquals(1, $published->version);
        $this->assertNotNull($published->published_at);
        $this->assertEquals($this->ownerA->id, $published->published_by);

        // Verify that 4 instalments were created with status 'draft' (pending Bursar activation)
        $instalments = FeeStructureInstalment::where('class_fee_structure_id', $structureId)->orderBy('instalment_number')->get();
        $this->assertCount(4, $instalments);
        $this->assertEquals('draft', $instalments[0]->status);
        $this->assertEquals(18500.00, (float) $instalments[0]->total_amount); // 13500 + 5000 = 18500
        $this->assertEquals(13500.00, (float) $instalments[1]->total_amount); // 13500
        $this->assertEquals('draft', $instalments[1]->status);

        // Confirm parents are NOT notified yet and payments are NOT activated
        $this->assertEquals(0, PaymentRecord::where('school_id', $this->schoolA->id)->count());
        $this->assertEquals(0, WhatsAppNotification::where('school_id', $this->schoolA->id)->count());
    }

    /**
     * 5. Test Bursar independent term publishing:
     * - Publishes Term 1 only.
     * - Generates student payables.
     * - Keeps Term 2 unpublished and locked.
     */
    public function test_bursar_independent_term_publishing_and_payment_activation(): void
    {
        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $engine = new FeeCalculationEngineService();

        $tuition = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'TUI')->first();
        $devLevy = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'DEV')->first();

        $structure = $engine->saveDraft($this->schoolA->id, $this->classA->id, '2026-2027', [
            ['fee_component_id' => $tuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
            ['fee_component_id' => $devLevy->id, 'term_1_amount' => 4000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time', 'is_included' => true],
        ], 4);

        $engine->publishStructure($structure, $this->ownerA->id);

        $instalments = FeeStructureInstalment::where('class_fee_structure_id', $structure->id)->orderBy('instalment_number')->get();
        $term1 = $instalments[0];
        $term2 = $instalments[1];

        // Bursar publishes Term 1
        $bursarPublishResponse = $this->actingAs($this->accountantA, 'api')
            ->postJson("/api/v1/accountant/fee-instalments/{$term1->id}/publish", [
                'due_date' => now()->addDays(10)->toDateString(),
                'grace_period_days' => 3,
                'late_fee_daily_amount' => 100.00,
            ]);

        $bursarPublishResponse->assertStatus(200);
        $bursarPublishResponse->assertJson(['ok' => true]);

        // Term 1 is published
        $term1->refresh();
        $this->assertEquals('published', $term1->status);
        $this->assertEquals($this->accountantA->id, $term1->published_by);

        // Term 2 is STILL in draft / unpublished
        $term2->refresh();
        $this->assertEquals('draft', $term2->status);

        // Verify student payables were created for Term 1
        $records = PaymentRecord::where('fee_structure_instalment_id', $term1->id)->get();
        $this->assertCount(3, $records);
    }

    /**
     * 6. Test Father-First contact routing with Mother-fallback and exception report.
     */
    public function test_father_first_contact_routing_with_mother_fallback_and_exceptions(): void
    {
        $contactResolver = new ParentContactResolutionService();

        // Student 1: Father phone (+919876543210) & Mother phone (+919876543211) -> Father First!
        $contact1 = $contactResolver->resolveContact($this->studentRecordA1);
        $this->assertEquals('valid', $contact1['status']);
        $this->assertEquals('father', $contact1['routed_to']);
        $this->assertEquals('+919876543210', $contact1['phone']);

        // Student 2: Father missing, Mother phone (+919811122233) -> Mother Fallback!
        $contact2 = $contactResolver->resolveContact($this->studentRecordA2);
        $this->assertEquals('valid', $contact2['status']);
        $this->assertEquals('mother', $contact2['routed_to']);
        $this->assertEquals('+919811122233', $contact2['phone']);

        // Student 3: Neither Father nor Mother phone -> Exception Report Flag!
        $contact3 = $contactResolver->resolveContact($this->studentRecordA3);
        $this->assertEquals('missing', $contact3['status']);
        $this->assertEquals('none', $contact3['routed_to']);
        $this->assertNull($contact3['phone']);
        $this->assertNotNull($contact3['exception_reason']);

        // Test Bursar execution records notifications and exceptions correctly
        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $engine = new FeeCalculationEngineService();
        $tuition = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'TUI')->first();

        $structure = $engine->saveDraft($this->schoolA->id, $this->classA->id, '2026-2027', [
            ['fee_component_id' => $tuition->id, 'term_1_amount' => 10000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
        ], 4);
        $engine->publishStructure($structure, $this->ownerA->id);

        $term1 = FeeStructureInstalment::where('class_fee_structure_id', $structure->id)->first();
        $bursarService = new BursarFeePublishingService($contactResolver);
        $result = $bursarService->publishTerm($term1, $this->accountantA->id);

        $this->assertEquals(3, $result['students_billed']);
        $this->assertEquals(2, $result['notifications_sent']); // Student 1 (Father) + Student 2 (Mother)
        $this->assertEquals(1, $result['notifications_skipped']); // Student 3 (No Contact)
        $this->assertCount(1, $result['exceptions']);
        $this->assertEquals('ADM-1003', $result['exceptions'][0]['adm_no']);

        // Verify notifications sent to Father and Mother
        $notifs = WhatsAppNotification::where('school_id', $this->schoolA->id)->get();
        $this->assertCount(2, $notifs);
        $phones = $notifs->pluck('recipient_phone')->toArray();
        $this->assertContains('919876543210', $phones); // Father
        $this->assertContains('919811122233', $phones); // Mother
    }

    /**
     * 7. Test Parent Portal: Published terms can be paid, unpublished terms remain strictly locked.
     */
    public function test_parent_portal_can_only_pay_published_terms_while_unpublished_terms_are_locked(): void
    {
        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $engine = new FeeCalculationEngineService();
        $tuition = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'TUI')->first();
        $devLevy = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'DEV')->first();

        $structure = $engine->saveDraft($this->schoolA->id, $this->classA->id, '2026-2027', [
            ['fee_component_id' => $tuition->id, 'term_1_amount' => 15000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
            ['fee_component_id' => $devLevy->id, 'term_1_amount' => 5000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'annual_one_time', 'is_included' => true],
        ], 4);
        $engine->publishStructure($structure, $this->ownerA->id);

        $instalments = FeeStructureInstalment::where('class_fee_structure_id', $structure->id)->orderBy('instalment_number')->get();
        $term1 = $instalments[0];

        // Bursar publishes Term 1 only
        $contactResolver = new ParentContactResolutionService();
        $bursarService = new BursarFeePublishingService($contactResolver);
        $bursarService->publishTerm($term1, $this->accountantA->id);

        // Parent requests fee instalments for Student A1
        $parentResponse = $this->actingAs($this->parentA, 'api')
            ->getJson("/api/v1/parent/children/{$this->studentA1->id}/fee-instalments");

        $parentResponse->assertStatus(200);
        $parentResponse->assertJson(['ok' => true]);

        $instList = $parentResponse->json('data.instalments');
        $this->assertCount(4, $instList);

        // Term 1 (Published): Payable = true, Net Amount = ₹20,000 (15000 + 5000)
        $t1 = $instList[0];
        $this->assertTrue($t1['is_published']);
        $this->assertTrue($t1['payable']);
        $this->assertEquals('unpaid', $t1['status']);
        $this->assertEquals(20000.00, (float) $t1['total_amount']);
        $this->assertEquals(5000.00, (float) $t1['annual_amount']);
        $this->assertNotNull($t1['payment_id']);

        // Term 2 (Unpublished): Payable = false, Status = locked, Net Amount = ₹15,000 (Annual excluded!)
        $t2 = $instList[1];
        $this->assertFalse($t2['is_published']);
        $this->assertFalse($t2['payable']);
        $this->assertEquals('locked', $t2['status']);
        $this->assertEquals(15000.00, (float) $t2['total_amount']);
        $this->assertEquals(0.00, (float) $t2['annual_amount']);
        $this->assertNull($t2['payment_id']);
    }

    /**
     * 8. Test cloning fee structure creates an independent draft for target class.
     */
    public function test_fee_structure_cloning_creates_independent_draft_for_target_class(): void
    {
        // Create second class (Grade 9)
        $classB = MyClass::create([
            'name' => 'Grade 9 Junior',
            'class_type_id' => $this->classType->id,
            'school_id' => $this->schoolA->id,
        ]);

        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $engine = new FeeCalculationEngineService();
        $tuition = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'TUI')->first();

        $sourceStructure = $engine->saveDraft($this->schoolA->id, $this->classA->id, '2026-2027', [
            ['fee_component_id' => $tuition->id, 'term_1_amount' => 12500.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
        ], 3);

        // Clone to Grade 9
        $cloneResponse = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/fee-structures/clone', [
                'source_structure_id' => $sourceStructure->id,
                'target_class_id' => $classB->id,
            ]);

        $cloneResponse->assertStatus(201);
        $targetStructureId = $cloneResponse->json('data.id');

        $this->assertDatabaseHas('class_fee_structures', [
            'id' => $targetStructureId,
            'my_class_id' => $classB->id,
            'status' => 'draft',
            'instalment_count' => 3,
        ]);

        // Modifying target structure draft does NOT alter source structure
        $targetStructure = ClassFeeStructure::findOrFail($targetStructureId);
        $targetStructure->instalment_count = 4;
        $targetStructure->save();

        $sourceStructure->refresh();
        $this->assertEquals(3, $sourceStructure->instalment_count);
    }

    /**
     * 9. Test strict multi-tenant isolation in fee structures.
     */
    public function test_multi_tenant_isolation_in_fee_structures(): void
    {
        // Owner from School B
        $ownerB = User::create([
            'name' => 'Owner Stanford',
            'email' => 'owner_b_' . Str::random(6) . '@stanford.edu',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolB->id,
            'code' => 'OWN-' . Str::random(6),
        ]);

        FeeComponent::seedSchoolCatalogue($this->schoolA->id);
        $engine = new FeeCalculationEngineService();
        $tuitionA = FeeComponent::where('school_id', $this->schoolA->id)->where('code', 'TUI')->first();

        $structureA = $engine->saveDraft($this->schoolA->id, $this->classA->id, '2026-2027', [
            ['fee_component_id' => $tuitionA->id, 'term_1_amount' => 18000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring', 'is_included' => true],
        ], 4);

        // Owner B attempts to view or publish School A's fee structure -> 404 Not Found (Cross-tenant protected)
        $crossResponse = $this->actingAs($ownerB, 'api')
            ->getJson("/api/v1/school-owner/fee-structures/{$this->classA->id}");

        $crossResponse->assertStatus(404);

        $crossPublishResponse = $this->actingAs($ownerB, 'api')
            ->postJson('/api/v1/school-owner/fee-structures/publish', [
                'structure_id' => $structureA->id,
            ]);

        $crossPublishResponse->assertStatus(404);
    }
}
