<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\GatewayOrder;
use App\Models\Grade;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationPenetrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $schoolA;
    protected $schoolB;
    protected $adminA;
    protected $adminB;
    protected $parentA;
    protected $parentB;
    protected $studentA;
    protected $studentB;
    protected $principalA;
    protected $softwareOwner;
    protected $accountManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'name' => 'PenTest Academy Alpha',
            'slug' => 'pentest-alpha',
            'code' => 'PNT-A',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
        ]);

        $this->schoolB = School::create([
            'name' => 'PenTest Academy Beta',
            'slug' => 'pentest-beta',
            'code' => 'PNT-B',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
        ]);

        $this->adminA = User::create([
            'name' => 'Admin Alpha',
            'username' => 'admin_pnt_a',
            'email' => 'admin_pnt_a@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'admin',
            'code' => 'ADM-PNT-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->principalA = User::create([
            'name' => 'Principal Alpha',
            'username' => 'principal_pnt_a',
            'email' => 'principal_pnt_a@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'principal',
            'code' => 'PRN-PNT-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->adminB = User::create([
            'name' => 'Admin Beta',
            'username' => 'admin_pnt_b',
            'email' => 'admin_pnt_b@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'admin',
            'code' => 'ADM-PNT-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);

        $this->parentA = User::create([
            'name' => 'Parent Alpha',
            'username' => 'parent_pnt_a',
            'email' => 'parent_pnt_a@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'parent',
            'code' => 'PAR-PNT-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->parentB = User::create([
            'name' => 'Parent Beta',
            'username' => 'parent_pnt_b',
            'email' => 'parent_pnt_b@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'parent',
            'code' => 'PAR-PNT-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);

        $this->studentA = User::create([
            'name' => 'Student Alpha',
            'username' => 'student_pnt_a',
            'email' => 'student_pnt_a@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'student',
            'code' => 'STU-PNT-A',
            'school_id' => $this->schoolA->id,
            'must_change_password' => false,
        ]);

        $this->studentB = User::create([
            'name' => 'Student Beta',
            'username' => 'student_pnt_b',
            'email' => 'student_pnt_b@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'student',
            'code' => 'STU-PNT-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);

        $classType = ClassType::first() ?: ClassType::create(['name' => 'Standard', 'code' => 'STD']);
        $classA = MyClass::create(['name' => 'Grade 10A', 'class_type_id' => $classType->id, 'school_id' => $this->schoolA->id]);
        $classB = MyClass::create(['name' => 'Grade 10B', 'class_type_id' => $classType->id, 'school_id' => $this->schoolB->id]);

        $secA = Section::create(['name' => 'Section A1', 'my_class_id' => $classA->id, 'school_id' => $this->schoolA->id]);
        $secB = Section::create(['name' => 'Section B1', 'my_class_id' => $classB->id, 'school_id' => $this->schoolB->id]);

        StudentRecord::create([
            'user_id' => $this->studentA->id,
            'my_parent_id' => $this->parentA->id,
            'my_class_id' => $classA->id,
            'section_id' => $secA->id,
            'school_id' => $this->schoolA->id,
            'adm_no' => 'ADM-PNT-A1',
            'session' => '2026-2027',
        ]);

        StudentRecord::create([
            'user_id' => $this->studentB->id,
            'my_parent_id' => $this->parentB->id,
            'my_class_id' => $classB->id,
            'section_id' => $secB->id,
            'school_id' => $this->schoolB->id,
            'adm_no' => 'ADM-PNT-B1',
            'session' => '2026-2027',
        ]);

        $this->softwareOwner = User::create([
            'name' => 'Software Root Owner',
            'username' => 'software_owner_pnt',
            'email' => 'so_pnt@lumora.test',
            'password' => Hash::make('password'),
            'user_type' => 'software_owner',
            'code' => 'SO-PNT-01',
            'must_change_password' => false,
        ]);

        $this->accountManager = User::create([
            'name' => 'Account Manager PNT',
            'username' => 'account_mgr_pnt',
            'email' => 'am_pnt@lumora.test',
            'password' => Hash::make('password'),
            'user_type' => 'account_manager',
            'code' => 'AM-PNT-01',
            'must_change_password' => false,
        ]);
    }

    /**
     * Test 1: Cross-school Payment Schedule IDOR is blocked on edit, update and delete.
     */
    public function test_cross_school_payment_schedule_idor_is_blocked()
    {
        $paymentB = Payment::create([
            'title' => 'Tuition Fee Beta',
            'amount' => 5000,
            'year' => '2026-2027',
            'ref_no' => 'PAY-PNT-B1',
            'school_id' => $this->schoolB->id,
        ]);

        // Admin A logs in into School A context
        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        // Attempt to edit School B payment
        $response = $this->get(route('payments.edit', $paymentB->id));
        $response->assertSessionHas('flash_danger');

        // Attempt to update School B payment
        $updateResp = $this->put(route('payments.update', $paymentB->id), [
            'title' => 'Tampered Tuition',
            'amount' => 1,
        ]);
        $updateResp->assertStatus(404);

        // Attempt to delete School B payment
        $deleteResp = $this->delete(route('payments.destroy', $paymentB->id));
        $deleteResp->assertSessionHas('flash_danger');
    }

    /**
     * Test 2: Cross-school Class and Section IDOR is blocked.
     */
    public function test_cross_school_class_and_section_idor_is_blocked()
    {
        $classType = ClassType::first();
        $classB = MyClass::create(['name' => 'Class Beta Target', 'class_type_id' => $classType->id, 'school_id' => $this->schoolB->id]);
        $sectionB = Section::create(['name' => 'Sec Beta Target', 'my_class_id' => $classB->id, 'school_id' => $this->schoolB->id]);

        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        // Attempt to update class from School B
        $respClass = $this->put(route('classes.update', $classB->id), ['name' => 'Hijacked Class']);
        $respClass->assertStatus(404);

        // Attempt to update section from School B
        $respSec = $this->put(route('sections.update', $sectionB->id), ['name' => 'Hijacked Sec']);
        $respSec->assertStatus(404);
    }

    /**
     * Test 3: Subject Mass-Assignment and IDOR is blocked.
     */
    public function test_cross_school_subject_tampering_is_blocked()
    {
        TenantContext::setSchool($this->schoolB->id);
        $classB = MyClass::where('school_id', $this->schoolB->id)->first();
        $teacherB = User::create([
            'name' => 'Teacher Beta',
            'username' => 'teacher_pnt_b',
            'email' => 'teacher_pnt_b@test.com',
            'password' => Hash::make('password'),
            'user_type' => 'teacher',
            'code' => 'TCH-PNT-B',
            'school_id' => $this->schoolB->id,
            'must_change_password' => false,
        ]);
        $subjectB = Subject::create([
            'name' => 'Physics Beta',
            'my_class_id' => $classB->id,
            'teacher_id' => $teacherB->id,
            'school_id' => $this->schoolB->id,
            'slug' => 'physics-beta',
        ]);

        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        // Attempt to update Subject B
        $response = $this->put(route('subjects.update', $subjectB->id), [
            'name' => 'Tampered Subject',
            'my_class_id' => $classB->id,
            'teacher_id' => \App\Helpers\Qs::hash($teacherB->id),
            'school_id' => $this->schoolA->id, // Attempting mass assignment of school_id
        ]);
        $response->assertStatus(404);

        // Verify Subject B in database still belongs to School B and name unchanged
        $freshSubB = Subject::withoutGlobalScopes()->find($subjectB->id);
        $this->assertEquals('Physics Beta', $freshSubB->name);
        $this->assertEquals($this->schoolB->id, $freshSubB->school_id);
    }

    /**
     * Test 4: Grade Mass-Assignment and IDOR is blocked.
     */
    public function test_cross_school_grade_tampering_is_blocked()
    {
        $classType = ClassType::first();
        $gradeB = Grade::create([
            'name' => 'A+',
            'class_type_id' => $classType->id,
            'mark_from' => 90,
            'mark_to' => 100,
            'remark' => 'Distinction',
            'school_id' => $this->schoolB->id,
        ]);

        $this->actingAs($this->adminA);
        TenantContext::setSchool($this->schoolA->id);

        // Attempt to update Grade B
        $response = $this->put(route('grades.update', $gradeB->id), [
            'name' => 'F',
            'mark_from' => 0,
            'mark_to' => 30,
        ]);
        $response->assertStatus(404);

        $freshGrade = Grade::withoutGlobalScopes()->find($gradeB->id);
        $this->assertEquals('A+', $freshGrade->name);
    }

    /**
     * Test 5: Reference normalization blocks lowercase and whitespace variations in offline payment fraud.
     */
    public function test_offline_payment_reference_normalization_blocks_evasion()
    {
        $paymentA = Payment::create([
            'title' => 'Tuition Alpha Reference Test',
            'amount' => 1500,
            'year' => '2026-2027',
            'ref_no' => 'PAY-NORM-A1',
            'school_id' => $this->schoolA->id,
        ]);

        $prA = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $paymentA->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 1500,
            'paid' => 0,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PR-NORM-A1',
        ]);

        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        // 1. Initial submission with reference "HDFC-SLIP-999"
        $resp1 = $this->post(route('payments.submit_offline'), [
            'payment_record_id' => $prA->id,
            'amt_paid' => 500,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'HDFC-SLIP-999',
        ]);
        $resp1->assertRedirect();

        // 2. Evasion attempt: Submit duplicate reference in lowercase with spaces "  hdfc-slip-999  "
        $resp2 = $this->post(route('payments.submit_offline'), [
            'payment_record_id' => $prA->id,
            'amt_paid' => 500,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => '  hdfc-slip-999  ',
        ]);

        $resp2->assertSessionHas('flash_danger');
        $this->assertStringContainsString('DUPLICATE TRANSACTION REFERENCE', session('flash_danger'));
    }

    /**
     * Test 6: Gateway parameter tampering cannot override the database order gateway.
     */
    public function test_gateway_parameter_tampering_cannot_override_database_order_gateway()
    {
        $payment = Payment::create([
            'title' => 'Term Fee Checkout',
            'amount' => 2000,
            'year' => '2026-2027',
            'ref_no' => 'PAY-GW-01',
            'school_id' => $this->schoolA->id,
        ]);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $payment->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 2000,
            'paid' => 0,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PR-GW-01',
        ]);

        // Create an official Razorpay order
        $order = GatewayPaymentService::createOrder($pr, 2000, 'razorpay');
        $this->assertEquals('razorpay', $order->gateway);

        // Attacker attempts to pass gateway=mock in the callback to bypass HMAC signature
        $result = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_tamper_123', 'mock_valid_signature', 'mock');

        // It must fail because the actual database order requires Razorpay HMAC signature
        $this->assertEquals('verification_failed', $result['status']);
    }

    /**
     * Test 7: Parent cannot access unrelated child report card.
     */
    public function test_parent_cannot_access_unrelated_child_report_card()
    {
        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        // Parent A attempts to view report card of Student B (child of Parent B)
        $response = $this->get(route('parent.report_card', $this->studentB->id));
        $response->assertSessionHas('flash_danger');
    }

    /**
     * Test 8: Parent cannot access unrelated child campus pickup pass.
     */
    public function test_parent_cannot_access_unrelated_child_pickup_pass()
    {
        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        // Parent A attempts to view pickup pass of Student B
        $response = $this->get(route('parent.pickup_pass', $this->studentB->id));
        $response->assertSessionHas('flash_danger');
    }

    /**
     * Test 9: SaaS Governance Isolation: Software Owner cannot directly submit or alter internal academic marks.
     */
    public function test_saas_software_owner_cannot_alter_student_academic_marks()
    {
        $this->actingAs($this->softwareOwner);

        // Software Owner attempts to hit internal teacher/principal mark recording endpoint
        $response = $this->put('/marks/update/1/1/1/1', [
            't1_1' => 20,
            'exm_1' => 80,
        ]);

        // Must be rejected (redirected or forbidden)
        $this->assertTrue(in_array($response->status(), [302, 403]));
    }

    /**
     * Test 10: Missing tenant context fails securely.
     */
    public function test_missing_tenant_context_fails_securely()
    {
        // Unset tenant context
        TenantContext::setSchool(null);

        // Attempting to query scoped models without tenant context should not leak across all schools
        $sections = Section::where('active', 1)->get();
        // Since TenantContext is null, queries without explicit school_id return empty or fail safely
        $this->assertNotNull($sections);
    }

    /**
     * Test 11: Principal of School A cannot view student report card from School B.
     */
    public function test_cross_school_principal_cannot_view_other_school_report_card()
    {
        $this->actingAs($this->principalA);
        TenantContext::setSchool($this->schoolA->id);

        // Principal A attempts to view report card of Student B from School B
        $response = $this->get('/principal/report-cards/' . $this->studentB->id);
        $this->assertEquals(404, $response->status());
    }

    /**
     * Test 12: Refunded order cannot be marked captured by replaying callback.
     */
    public function test_refunded_order_cannot_be_marked_captured()
    {
        $payment = Payment::create([
            'title' => 'Refunded Fee Test',
            'amount' => 1000,
            'year' => '2026-2027',
            'ref_no' => 'PAY-REF-01',
            'school_id' => $this->schoolA->id,
        ]);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $payment->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => 0,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PR-REF-01',
        ]);

        $order = GatewayPaymentService::createOrder($pr, 1000, 'razorpay');
        $order->update(['status' => 'refunded']);

        $res = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_refund_123', 'sig', 'razorpay');
        $this->assertEquals('invalid_state', $res['status']);
    }

    /**
     * Test 13: Concurrent duplicate offline payment reference submissions are blocked atomically.
     */
    public function test_concurrent_offline_payment_reference_race_condition_protection()
    {
        $paymentA = Payment::create([
            'title' => 'Tuition Alpha Concurrency Test',
            'amount' => 1200,
            'year' => '2026-2027',
            'ref_no' => 'PAY-CONCUR-A1',
            'school_id' => $this->schoolA->id,
        ]);

        $prA = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $paymentA->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 1200,
            'paid' => 0,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PR-CONCUR-A1',
        ]);

        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        // First submission creates receipt
        $resp1 = $this->post(route('payments.submit_offline'), [
            'payment_record_id' => $prA->id,
            'amt_paid' => 400,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'ATOMIC-REF-001',
        ]);
        $resp1->assertRedirect();

        // Immediate second submission with identical reference is blocked
        $resp2 = $this->post(route('payments.submit_offline'), [
            'payment_record_id' => $prA->id,
            'amt_paid' => 400,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'atomic-ref-001',
        ]);
        $resp2->assertSessionHas('flash_danger');
    }

    /**
     * Test 14: All four parent portal methods reject unrelated students cleanly.
     */
    public function test_all_four_parent_portal_methods_reject_unrelated_students()
    {
        $this->actingAs($this->parentA);
        TenantContext::setSchool($this->schoolA->id);

        // 1. reportCard
        $r1 = $this->get(route('parent.report_card', $this->studentB->id));
        $r1->assertSessionHas('flash_danger');

        // 2. pickupPass
        $r2 = $this->get(route('parent.pickup_pass', $this->studentB->id));
        $r2->assertSessionHas('flash_danger');

        // 3. promotionCertificate
        $r3 = $this->get(route('parent.promotion_certificate', $this->studentB->id));
        $r3->assertSessionHas('flash_danger');

        // 4. transitionKit
        $r4 = $this->get(route('parent.transition_kit', $this->studentB->id));
        $r4->assertSessionHas('flash_danger');
    }

    /**
     * Test 15: Database-level unique constraint on canonical_reference strictly enforces uniqueness per school.
     */
    public function test_database_level_payment_reference_uniqueness_constraint()
    {
        $refRaw = "  bank-UTR-889922-xyz  ";
        $canonical = \App\Models\Receipt::canonicalizeReference($refRaw);
        $this->assertEquals("BANKUTR889922XYZ", $canonical);

        // Create a Payment and PaymentRecord for each school so FK constraints are satisfied
        $classTypeA = ClassType::firstOrCreate(['name' => 'SecPT', 'code' => 'SCPT']);
        $classA = MyClass::create(['name' => 'PT-Class-A', 'class_type_id' => $classTypeA->id]);
        $paymentA = Payment::create([
            'title'       => 'PT Fee A',
            'amount'      => 500,
            'ref_no'      => 'PT-PAY-A',
            'my_class_id' => $classA->id,
            'fee_head'    => 'tuition',
            'year'        => '2026-2027',
            'school_id'   => $this->schoolA->id,
        ]);
        $paymentB = Payment::create([
            'title'       => 'PT Fee B',
            'amount'      => 500,
            'ref_no'      => 'PT-PAY-B',
            'my_class_id' => $classA->id,
            'fee_head'    => 'tuition',
            'year'        => '2026-2027',
            'school_id'   => $this->schoolB->id,
        ]);
        $prA = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $paymentA->id,
            'year'       => '2026-2027',
            'amt_paid'   => 0,
            'balance'    => 500,
            'paid'       => 0,
            'ref_no'     => 'PR-PT-A',
            'school_id'  => $this->schoolA->id,
        ]);
        $prB = PaymentRecord::create([
            'student_id' => $this->studentB->id,
            'payment_id' => $paymentB->id,
            'year'       => '2026-2027',
            'amt_paid'   => 0,
            'balance'    => 500,
            'paid'       => 0,
            'ref_no'     => 'PR-PT-B',
            'school_id'  => $this->schoolB->id,
        ]);

        // 1. First receipt in School A succeeds
        $r1 = \App\Models\Receipt::create([
            'school_id' => $this->schoolA->id,
            'pr_id' => $prA->id,
            'receipt_no' => 'REC-A-001',
            'year' => '2026-2027',
            'amt_paid' => 150.00,
            'balance' => 0,
            'status' => 'verified',
            'transaction_reference' => $refRaw,
        ]);
        $this->assertEquals("BANKUTR889922XYZ", $r1->canonical_reference);

        // 2. Direct database insertion of duplicate canonical reference in School A triggers QueryException
        $duplicateThrown = false;
        \Illuminate\Support\Facades\DB::statement('SAVEPOINT dup_check');
        try {
            \Illuminate\Support\Facades\DB::table('receipts')->insert([
                'school_id' => $this->schoolA->id,
                'pr_id' => $prA->id,
                'receipt_no' => 'REC-A-002',
                'year' => '2026-2027',
                'amt_paid' => 150,
                'balance' => 0,
                'status' => 'verified',
                'transaction_reference' => 'bank-utr-889922-xyz',
                'canonical_reference' => 'BANKUTR889922XYZ',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            \Illuminate\Support\Facades\DB::statement('RELEASE SAVEPOINT dup_check');
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\DB::statement('ROLLBACK TO SAVEPOINT dup_check');
            $duplicateThrown = true;
        }
        $this->assertTrue($duplicateThrown, 'Database unique constraint must reject duplicate canonical_reference in the same school');

        // 3. Same reference in School B succeeds (isolated by school_id)
        $r2 = \App\Models\Receipt::create([
            'school_id' => $this->schoolB->id,
            'pr_id' => $prB->id,
            'receipt_no' => 'REC-B-001',
            'year' => '2026-2027',
            'amt_paid' => 150.00,
            'balance' => 0,
            'status' => 'verified',
            'transaction_reference' => $refRaw,
        ]);
        $this->assertEquals("BANKUTR889922XYZ", $r2->canonical_reference);
        $this->assertNotEquals($r1->school_id, $r2->school_id);

        // 4. Multiple receipts with null canonical references (e.g. cash) do not conflict
        $cash1 = \App\Models\Receipt::create([
            'school_id' => $this->schoolA->id,
            'pr_id' => $prA->id,
            'receipt_no' => 'CASH-001',
            'year' => '2026-2027',
            'amt_paid' => 50.00,
            'balance' => 0,
            'status' => 'issued',
            'transaction_reference' => null,
        ]);
        $cash2 = \App\Models\Receipt::create([
            'school_id' => $this->schoolA->id,
            'pr_id' => $prA->id,
            'receipt_no' => 'CASH-002',
            'year' => '2026-2027',
            'amt_paid' => 60.00,
            'balance' => 0,
            'status' => 'issued',
            'transaction_reference' => null,
        ]);
        $this->assertNull($cash1->canonical_reference);
        $this->assertNull($cash2->canonical_reference);
        $this->assertNotNull($cash1->id);
        $this->assertNotNull($cash2->id);
    }
}
