<?php

namespace Tests\Feature;

use App\Models\FeeAuditLog;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SystemFraudRemediationTest extends TestCase
{
    use DatabaseTransactions;

    protected $accountant;
    protected $schoolAdmin;
    protected $studentUser;
    protected $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->accountant = User::where('user_type', 'accountant')->first();
        if (!$this->accountant) {
            $this->accountant = User::create([
                'name' => 'Bursar Safe',
                'email' => 'bursar.safe@lumora.edu',
                'username' => 'bursar_safe',
                'user_type' => 'accountant',
                'password' => bcrypt('password'),
                'school_id' => 1,
            ]);
        }
        $this->accountant->school_id = 1;
        $this->accountant->must_change_password = false;
        $this->accountant->save();

        $this->schoolAdmin = User::where('user_type', 'admin')->first();
        if (!$this->schoolAdmin) {
            $this->schoolAdmin = User::create([
                'name' => 'Admin Safe',
                'email' => 'admin.safe@lumora.edu',
                'username' => 'admin_safe',
                'user_type' => 'admin',
                'password' => bcrypt('password'),
                'school_id' => 1,
            ]);
        }
        $this->schoolAdmin->school_id = 1;
        $this->schoolAdmin->must_change_password = false;
        $this->schoolAdmin->save();

        \App\Services\TenantContext::setSchool(1);

        $this->studentUser = User::where('user_type', 'student')->first();
        if ($this->studentUser) {
            $this->studentUser->school_id = 1;
            $this->studentUser->save();
        }
        $this->teacher = User::where('user_type', 'teacher')->first();
    }

    /**
     * Test 1: reset_record is blocked by Anti-Fraud Sentinel if verified/locked receipts exist
     */
    public function testResetRecordCannotHardDeleteLockedReceipts()
    {
        $pr = PaymentRecord::firstOrCreate(
            ['student_id' => $this->studentUser->id, 'year' => '2018-2019'],
            [
                'school_id' => 1,
                'payment_id' => 1,
                'amt_paid' => 500,
                'balance' => 0,
                'paid' => 1,
                'ref_no' => 'PR-TEST-LOCKED-01',
            ]
        );

        $receipt = Receipt::create([
            'school_id' => 1,
            'pr_id' => $pr->id,
            'receipt_no' => 'LUM-2026-REC-99881',
            'year' => '2018-2019',
            'amt_paid' => 500,
            'balance' => 0,
            'status' => 'issued',
            'is_locked' => 1,
            'whatsapp_dispatched' => 1,
            'transaction_reference' => 'TX-TEST-LOCKED',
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
        $pr = PaymentRecord::firstOrCreate(
            ['student_id' => $this->studentUser->id, 'year' => '2018-2019'],
            [
                'school_id' => 1,
                'payment_id' => 1,
                'amt_paid' => 0,
                'balance' => 300,
                'paid' => 0,
                'ref_no' => 'PR-PAYNOW-01',
            ]
        );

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
        $pr = PaymentRecord::firstOrCreate(
            ['student_id' => $this->studentUser->id, 'year' => '2018-2019'],
            [
                'school_id' => 1,
                'payment_id' => 1,
                'amt_paid' => 0,
                'balance' => 1000,
                'paid' => 0,
                'ref_no' => 'PR-CONC-FRAUD-01',
            ]
        );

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
            'school_id' => 1,
            'student_id' => 1,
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
        Receipt::create([
            'school_id' => 1,
            'pr_id' => 1,
            'receipt_no' => 'LUM-EXISTING-REC',
            'year' => '2018-2019',
            'amt_paid' => 200,
            'balance' => 0,
            'status' => 'verified',
            'transaction_reference' => 'UTR-REPLAY-9999',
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
        // Receipt belonging to School 2
        $otherReceipt = Receipt::withoutGlobalScopes()->create([
            'school_id' => 2,
            'pr_id' => 1,
            'receipt_no' => 'LUM-SCH2-REC',
            'year' => '2018-2019',
            'amt_paid' => 400,
            'balance' => 0,
            'status' => 'pending_verification',
            'transaction_reference' => 'SCH2-REF-11',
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
