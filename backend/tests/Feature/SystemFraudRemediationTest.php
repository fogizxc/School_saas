<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\FeeAuditLog;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemFraudRemediationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $accountant;
    protected User $schoolAdmin;
    protected User $studentUser;
    protected StudentRecord $studentRecord;
    protected Payment $defaultPayment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Lumora Staging Academy',
                'slug' => 'lumora-staging',
                'code' => 'LSA-01',
                'status' => 'active',
                'subscription_plan' => 'enterprise',
            ]
        );

        TenantContext::setSchool($this->school);

        $this->accountant = User::create([
            'name' => 'Bursar Safe',
            'email' => 'bursar_safe_' . Str::random(6) . '@lumora.edu',
            'username' => 'bursar_' . Str::random(6),
            'user_type' => 'accountant',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'code' => 'ACC-' . Str::random(6),
            'must_change_password' => false,
        ]);

        $this->schoolAdmin = User::create([
            'name' => 'Admin Safe',
            'email' => 'admin_safe_' . Str::random(6) . '@lumora.edu',
            'username' => 'admin_' . Str::random(6),
            'user_type' => 'admin',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'code' => 'ADM-' . Str::random(6),
            'must_change_password' => false,
        ]);

        $this->studentUser = User::create([
            'name' => 'Student Safe',
            'email' => 'student_safe_' . Str::random(6) . '@lumora.edu',
            'username' => 'student_' . Str::random(6),
            'user_type' => 'student',
            'password' => bcrypt('password'),
            'school_id' => $this->school->id,
            'code' => 'STU-' . Str::random(6),
            'must_change_password' => false,
        ]);

        $classType = ClassType::firstOrCreate(['code' => 'PRI'], ['name' => 'Primary']);
        $class = MyClass::firstOrCreate(
            ['school_id' => $this->school->id, 'name' => 'Class 1'],
            ['class_type_id' => $classType->id]
        );

        $section = Section::firstOrCreate(
            ['school_id' => $this->school->id, 'name' => 'Section A', 'my_class_id' => $class->id],
            ['teacher_id' => null]
        );

        $this->studentRecord = StudentRecord::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-SAFE-' . Str::random(4),
            'session' => '2026-2027',
            'student_status' => 'continuing',
            'father_name' => 'Safe Father',
            'father_phone' => '+919876543210',
            'grad' => 0,
        ]);

        $this->defaultPayment = Payment::create([
            'school_id' => $this->school->id,
            'title' => 'Tuition Safe',
            'amount' => 1000,
            'my_class_id' => $class->id,
            'description' => 'Tuition Fee Safe',
            'year' => '2026-2027',
            'ref_no' => 'PAY-SAFE-' . strtoupper(Str::random(6)),
            'fee_head' => 'Term 1',
        ]);
    }

    /**
     * Test 1: reset_record is blocked by Anti-Fraud Sentinel if verified/locked receipts exist
     */
    public function testResetRecordCannotHardDeleteLockedReceipts()
    {
        $pr = PaymentRecord::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $this->defaultPayment->id,
            'year' => '2026-2027',
            'amt_paid' => 500,
            'balance' => 0,
            'paid' => 1,
            'ref_no' => 'PR-TEST-LOCKED-' . Str::random(4),
        ]);

        $receipt = Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $pr->id,
            'receipt_no' => 'LUM-2026-REC-' . Str::random(5),
            'year' => '2026-2027',
            'amt_paid' => 500,
            'balance' => 0,
            'status' => 'issued',
            'is_locked' => 1,
            'whatsapp_dispatched' => 1,
            'transaction_reference' => 'TX-TEST-LOCKED-' . Str::random(4),
        ]);

        $response = $this->actingAs($this->accountant)->delete(route('payments.reset_record', $pr->id));
        $response->assertSessionHas('flash_danger');

        // Assert receipt was NOT deleted from database
        $this->assertDatabaseHas('receipts', [
            'id' => $receipt->id,
            'is_locked' => 1,
        ]);

        // Assert audit alert created
        $this->assertDatabaseHas('fee_audit_logs', [
            'payment_record_id' => $pr->id,
            'action' => 'fraudulent_reset_attempt_blocked',
        ]);
    }

    /**
     * Test 2: pay_now directly locks official receipts and dispatches WhatsApp slip
     */
    public function testPayNowLocksReceiptAndDispatchesWhatsApp()
    {
        $pr = PaymentRecord::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $this->defaultPayment->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 300,
            'paid' => 0,
            'ref_no' => 'PR-PAYNOW-' . Str::random(4),
        ]);

        $response = $this->actingAs($this->accountant)->post(route('payments.pay_now', $pr->id), [
            'amt_paid' => 100,
            'payment_method' => 'cash',
        ]);
        $response->assertSessionHas('flash_success');

        $receipt = Receipt::where('pr_id', $pr->id)->latest()->first();
        $this->assertNotNull($receipt);
        $this->assertEquals(1, $receipt->is_locked);
        $this->assertEquals(1, $receipt->whatsapp_dispatched);

        $this->assertDatabaseHas('whatsapp_notifications', [
            'receipt_id' => $receipt->id,
            'template_name' => 'payment_receipt_issued',
        ]);
    }

    /**
     * Test 3: Accountants cannot unilaterally write off fee debt via concession
     */
    public function testAccountantCannotUnilaterallyGrantFeeConcession()
    {
        $pr = PaymentRecord::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $this->defaultPayment->id,
            'year' => '2026-2027',
            'amt_paid' => 0,
            'balance' => 1000,
            'paid' => 0,
            'ref_no' => 'PR-CONC-FRAUD-' . Str::random(4),
        ]);

        $initialBalance = $pr->balance;

        $response = $this->actingAs($this->accountant)->post(route('accountant.concession', $pr->id), [
            'concession_amount' => 1000,
            'notes' => 'Accountant tries to write off whole debt',
        ]);
        $response->assertSessionHas('flash_success');

        $pr->refresh();
        // Ledger balance MUST remain unchanged
        $this->assertEquals($initialBalance, $pr->balance);
        $this->assertEquals('pending_approval', $pr->concession_status);

        $this->assertDatabaseHas('fee_audit_logs', [
            'payment_record_id' => $pr->id,
            'action' => 'concession_requested',
        ]);
    }

    /**
     * Test 4: Disciplinary fine collection generates official locked receipt and WhatsApp slip
     */
    public function testDisciplinaryFineIssuesLockedReceiptAndWhatsApp()
    {
        $fine = StudentDisciplinaryRecord::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'offense_title' => 'Campus Window Damage',
            'offense_category' => 'property_damage',
            'severity' => 'medium',
            'description' => 'Broken glass during athletic practice',
            'fine_amount' => 75.00,
            'fine_status' => 'pending',
            'incident_date' => today(),
        ]);

        $response = $this->actingAs($this->accountant)->post(route('accountant.collect_fine', $fine->id));
        $response->assertSessionHas('flash_success');

        $fine->refresh();
        $this->assertEquals('paid', $fine->fine_status);

        // Assert locked receipt created in cashier cash drawer
        $this->assertDatabaseHas('receipts', [
            'transaction_reference' => 'FINE-' . $fine->id,
            'amt_paid' => 75.00,
            'status' => 'issued',
            'is_locked' => 1,
            'whatsapp_dispatched' => 1,
        ]);
    }

    /**
     * Test 5: Replay / Duplicate bank deposit references are blocked
     */
    public function testDuplicateBankSlipReferenceBlocked()
    {
        $pr = PaymentRecord::create([
            'school_id' => $this->school->id,
            'student_id' => $this->studentUser->id,
            'payment_id' => $this->defaultPayment->id,
            'year' => '2026-2027',
            'amt_paid' => 200,
            'balance' => 0,
            'paid' => 1,
            'ref_no' => 'PR-REPLAY-' . Str::random(4),
        ]);

        Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $pr->id,
            'receipt_no' => 'LUM-EXISTING-REC-' . Str::random(4),
            'year' => '2026-2027',
            'amt_paid' => 200,
            'balance' => 0,
            'status' => 'verified',
            'transaction_reference' => 'UTR-REPLAY-9999',
            'canonical_reference' => 'REPLAY9999',
        ]);

        // Attempting to submit the same slip reference again
        $response = $this->actingAs($this->studentUser)->post(route('student.fees.submit_offline'), [
            'amount' => 200.00,
            'bank_name' => 'Campus Wire',
            'reference_no' => 'UTR-REPLAY-9999',
        ]);

        $response->assertSessionHas('flash_danger');
    }

    /**
     * Test 6: Cross-School Tenant IDOR is blocked (403 or 404 ModelNotFound due to SchoolScope)
     */
    public function testCrossTenantIDORTamperingBlocked()
    {
        $school2 = School::create([
            'name' => 'School 2 Tampering Target',
            'slug' => 'sch2-' . Str::random(4),
            'code' => 'SC2-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        $student2 = User::create([
            'name' => 'Student 2',
            'email' => 'stu2_' . Str::random(6) . '@school2.com',
            'password' => bcrypt('password'),
            'user_type' => 'student',
            'school_id' => $school2->id,
            'code' => 'ST2-' . Str::random(6),
        ]);

        $pay2 = Payment::create([
            'school_id' => $school2->id,
            'title' => 'Tuition 2',
            'amount' => 400,
            'my_class_id' => 1,
            'year' => '2026-2027',
            'ref_no' => 'PAY-2-' . strtoupper(Str::random(6)),
            'fee_head' => 'Term 1',
        ]);

        $pr2 = PaymentRecord::create([
            'school_id' => $school2->id,
            'student_id' => $student2->id,
            'payment_id' => $pay2->id,
            'year' => '2026-2027',
            'amt_paid' => 400,
            'balance' => 0,
            'paid' => 1,
            'ref_no' => 'PR-2-' . strtoupper(Str::random(6)),
        ]);

        // Receipt belonging to School 2
        $otherReceipt = Receipt::withoutGlobalScopes()->create([
            'school_id' => $school2->id,
            'pr_id' => $pr2->id,
            'receipt_no' => 'LUM-SCH2-REC-' . Str::random(4),
            'year' => '2026-2027',
            'amt_paid' => 400,
            'balance' => 0,
            'status' => 'pending_verification',
            'transaction_reference' => 'SCH2-REF-11',
            'canonical_reference' => 'SCH2REF11',
        ]);

        // Accountant from School 1 attempts to verify School 2's receipt
        $response = $this->actingAs($this->accountant)->post(route('accountant.verify', $otherReceipt->id), [
            'notes' => 'Attempting unauthorized cross-tenant verification',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [403, 404]));
    }

    /**
     * Test 7: School admin cannot self-grant free subscription extension
     */
    public function testSchoolAdminCannotSelfGrantFreeEnterpriseSubscription()
    {
        $response = $this->actingAs($this->schoolAdmin)->post(route('school.subscription.update'), [
            'plan' => 'enterprise',
            'billing_cycle' => 'annual',
        ]);

        // Assert warning message that direct extension requires Software Owner approval
        $response->assertSessionHas('flash_warning');
    }
}
