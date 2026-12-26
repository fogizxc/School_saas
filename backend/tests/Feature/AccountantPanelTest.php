<?php

namespace Tests\Feature;

use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountantPanelTest extends TestCase
{
    use DatabaseTransactions;

    protected $accountant;
    protected $student;
    protected $myClass;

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

        $this->accountant = User::where('user_type', 'accountant')->first();
        if (!$this->accountant) {
            $this->accountant = User::create([
                'name' => 'Test Accountant',
                'username' => 'test_accountant',
                'email' => 'accountant_test@school.test',
                'password' => bcrypt('lumora123'),
                'user_type' => 'accountant',
                'code' => 'ACC01',
                'school_id' => 1,
            ]);
        }
        $this->accountant->update(['school_id' => 1]);

        $this->student = User::where('user_type', 'student')->first();
        if (!$this->student) {
            $this->student = User::factory()->create(['user_type' => 'student', 'school_id' => 1]);
        }
        $this->student->update(['school_id' => 1]);

        $sr = StudentRecord::withoutGlobalScopes()->where('user_id', $this->student->id)->where('school_id', 1)->first();
        $classType = \App\Models\ClassType::withoutGlobalScopes()->firstOrCreate(['name' => 'Secondary', 'code' => 'SEC']);
        $this->myClass = ($sr && $sr->my_class_id)
            ? (MyClass::withoutGlobalScopes()->find($sr->my_class_id) ?: MyClass::withoutGlobalScopes()->where('school_id', 1)->first())
            : (MyClass::withoutGlobalScopes()->where('school_id', 1)->first() ?: MyClass::create(['name' => 'Class 1', 'class_type_id' => $classType->id, 'school_id' => 1]));
        $section = \App\Models\Section::withoutGlobalScopes()->where('my_class_id', $this->myClass->id)->first()
            ?: \App\Models\Section::create(['name' => 'A', 'my_class_id' => $this->myClass->id, 'active' => 1, 'school_id' => 1]);

        if (!$sr) {
            StudentRecord::create([
                'user_id' => $this->student->id,
                'my_class_id' => $this->myClass->id,
                'section_id' => $section->id,
                'adm_no' => 'ADM-ACC-01',
                'session' => '2026-2027',
                'school_id' => 1,
            ]);
        }
    }

    public function testAccountantDashboardLoadsSuccessfully()
    {
        $response = $this->actingAs($this->accountant)->get(route('accountant.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Accounts &amp; Fee Collection Register', false);
        $response->assertSee('Daily Till Register');
        $response->assertSee('Counter Cashier');
        $response->assertSee('Accounts Daily Note', false);
        $response->assertSee('Revenue Summary');
        $response->assertSee('Recent Receipts');
        $response->assertSee('Fiscal Tasks & Deadlines', false);
    }

    public function testStudentSearchEndpointReturnsJson()
    {
        $response = $this->actingAs($this->accountant)->get(route('accountant.search_students', ['q' => 'a']));
        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['id', 'name', 'adm_no', 'class', 'class_name']
        ]);
    }

    public function testCollectPaymentRecordsTransactionAndIssuesReceipt()
    {
        $payment = Payment::first();
        if (!$payment) {
            $payment = Payment::create([
                'title' => 'Test Tuition',
                'amount' => 1200,
                'ref_no' => 'PAY-TEST-001',
                'my_class_id' => $this->myClass ? $this->myClass->id : 1,
                'fee_head' => 'tuition',
                'year' => '2018-2019',
                'school_id' => 1,
            ]);
        }

        $response = $this->actingAs($this->accountant)->post(route('accountant.collect_payment'), [
            'student_id' => $this->student->id,
            'payment_id' => $payment->id,
            'amt_paid' => 450,
            'payment_method' => 'cash',
            'transaction_reference' => 'TEST-COUNTER-001',
            'notes' => 'Testing automated cashier desk',
        ]);

        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('receipts', [
            'amt_paid' => 450,
            'payment_method' => 'cash',
            'status' => 'issued',
            'transaction_reference' => 'TEST-COUNTER-001',
        ]);
    }

    public function testVerificationQueueAndBatchApprove()
    {
        // Create a Payment record first to satisfy the FK constraint
        $payment = Payment::where('school_id', 1)->first();
        if (!$payment) {
            $payment = Payment::create([
                'title'       => 'Test Verification Fee',
                'amount'      => 1000,
                'ref_no'      => 'PAY-VQ-001',
                'my_class_id' => $this->myClass ? $this->myClass->id : 1,
                'fee_head'    => 'tuition',
                'year'        => '2018-2019',
                'school_id'   => 1,
            ]);
        }

        $pr = PaymentRecord::firstOrCreate(
            ['student_id' => $this->student->id, 'year' => '2018-2019'],
            ['payment_id' => $payment->id, 'amt_paid' => 0, 'balance' => 1000, 'paid' => 0, 'ref_no' => 'PR-TEST-QUEUE', 'school_id' => 1]
        );

        $receipt = Receipt::create([
            'pr_id' => $pr->id,
            'school_id' => 1,
            'amt_paid' => 300,
            'year' => '2018-2019',
            'balance' => 700,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'QUEUE-TEST-REF',
            'status' => 'pending_verification',
        ]);

        $viewResponse = $this->actingAs($this->accountant)->get(route('accountant.verifications'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Payment Verifications');

        $approveResponse = $this->withoutExceptionHandling()
            ->actingAs($this->accountant)
            ->from(route('accountant.verifications'))
            ->post(route('accountant.verify_all_pending'));
        $approveResponse->assertSessionHas('flash_success');

        $receipt->refresh();
        $this->assertEquals('issued', $receipt->status);
    }

    public function testDailyReportPageLoadsAndCalculatesTotals()
    {
        $response = $this->actingAs($this->accountant)->get(route('accountant.daily_report', ['date' => date('Y-m-d')]));
        $response->assertStatus(200);
        $response->assertSee('Daily Till Reconciliation Register');
        $response->assertSee('Physical Cash in Till');
        $response->assertSee('POS Card Settlements');
        $response->assertSee('Bank Transfers & Online', false);
        $response->assertSee('Accountant');
    }

    public function testAuditTrailPageLoads()
    {
        $response = $this->actingAs($this->accountant)->get(route('accountant.audit_trail'));
        $response->assertStatus(200);
        $response->assertSee('Financial Audit Trail');
    }

    public function testStudentInvoicesManagePageLoads()
    {
        $response = $this->actingAs($this->accountant)->get(route('payments.manage', $this->myClass->id));
        $response->assertStatus(200);
        $response->assertSee('Class Billing Roster');
        $response->assertSee('Roster Filter:');
    }

    public function testSingleWhatsAppReminderDispatchedSuccessfully()
    {
        $session = \App\Helpers\Qs::getCurrentSession();
        $payment = Payment::first() ?? Payment::create([
            'title' => 'Tuition Fee Remind',
            'amount' => 500,
            'my_class_id' => $this->myClass->id,
            'year' => $session,
            'ref_no' => 'PAY-REMIND-' . rand(1000, 9999),
        ]);

        $pr = PaymentRecord::where('balance', '>', 0)->first();
        if (!$pr) {
            $pr = PaymentRecord::create([
                'student_id' => $this->student->id,
                'payment_id' => $payment->id,
                'year' => $session,
                'balance' => 500,
                'amt_paid' => 0,
                'paid' => 0,
                'status' => 'pending',
                'ref_no' => 'PR-TEST-REMIND-' . rand(1000, 9999),
                'school_id' => 1,
            ]);
        }

        $response = $this->actingAs($this->accountant)->post(route('accountant.send_single_reminder', $pr->id));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('whatsapp_notifications', [
            'template_name' => 'fee_due_reminder',
            'status' => 'sent',
        ]);
    }

    public function testStudentOfflineSlipCreatedInDatabaseAndAppearsInAccountantQueue()
    {
        $studentUser = $this->student;
        $sr = StudentRecord::withoutGlobalScopes()->where('user_id', $studentUser->id)->first();
        Payment::create([
            'title'       => 'Term Tuition Fee',
            'amount'      => 500.00,
            'my_class_id' => $sr ? $sr->my_class_id : $this->myClass->id,
            'year'        => \App\Helpers\Qs::getCurrentSession(),
            'school_id'   => $sr?->school_id ?: 1,
            'ref_no'      => 'PAY-ST-OFFLINE-' . uniqid(),
        ]);

        $response = $this->actingAs($studentUser)->post(route('student.fees.submit_offline'), [
            'amount' => 250.00,
            'bank_name' => 'Campus Bursar Deposit',
            'reference_no' => 'DEP-ST-VERIF-99',
        ]);

        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('receipts', [
            'transaction_reference' => 'DEP-ST-VERIF-99',
            'status' => 'pending_verification',
            'amt_paid' => 250.00,
        ]);

        // Verify it is visible in the accountant's verification queue
        $queueResponse = $this->actingAs($this->accountant)->get(route('accountant.verifications'));
        $queueResponse->assertStatus(200);
        $queueResponse->assertSee('DEP-ST-VERIF-99');
    }

    public function testAcceptedPaymentCannotBeReversedOrRejectedAndDispatchesWhatsAppSlip()
    {
        $studentUser = $this->student;
        $session = \App\Helpers\Qs::getCurrentSession();
        $payment = Payment::first() ?? Payment::create([
            'title' => 'Tuition Fee Guard',
            'amount' => 500.00,
            'my_class_id' => $this->myClass->id,
            'year' => $session,
            'ref_no' => 'PAY-GUARD-' . rand(1000, 9999),
        ]);

        $pr = PaymentRecord::where('student_id', $studentUser->id)->first();
        if (!$pr) {
            $pr = PaymentRecord::create([
                'student_id' => $studentUser->id,
                'payment_id' => $payment->id,
                'amt_paid' => 0,
                'balance' => 500.00,
                'total_payable' => 500.00,
                'paid' => 0,
                'year' => $session,
                'status' => 'pending',
                'ref_no' => 'PR-FRAUD-GUARD-01',
                'school_id' => 1,
            ]);
        }

        // 1. Submit an offline payment slip
        $this->actingAs($studentUser)->post(route('student.fees.submit_offline'), [
            'amount' => 200.00,
            'bank_name' => 'National Bank Wire',
            'reference_no' => 'WIRE-GUARD-777',
        ]);

        $receipt = Receipt::where('transaction_reference', 'WIRE-GUARD-777')->first();
        $this->assertNotNull($receipt);

        // 2. Accountant verifies / accepts payment
        $verifyResponse = $this->actingAs($this->accountant)->post(route('accountant.verify', $receipt->id), [
            'notes' => 'Funds credited to institution bank account',
        ]);
        $verifyResponse->assertSessionHas('flash_success');

        $receipt->refresh();
        $this->assertEquals('issued', $receipt->status);
        $this->assertEquals(1, $receipt->is_locked);
        $this->assertEquals(1, $receipt->whatsapp_dispatched);

        // Assert automated WhatsApp receipt was created
        $this->assertDatabaseHas('whatsapp_notifications', [
            'template_name' => 'payment_receipt_issued',
            'status' => 'sent',
        ]);

        $prBalanceBeforeFraudAttempt = $pr->fresh()->balance;

        // 3. Attempting to mark as REJECTED once accepted MUST be blocked by Anti-Fraud Sentinel
        $rejectAttempt = $this->actingAs($this->accountant)->post(route('accountant.reject', $receipt->id), [
            'rejection_reason' => 'Unauthorized cashier cancellation attempt',
        ]);
        $rejectAttempt->assertSessionHas('flash_danger');

        $receipt->refresh();
        $this->assertEquals('issued', $receipt->status, 'Receipt must remain issued/accepted');
        $this->assertNotEquals('rejected', $receipt->status);

        // 4. Attempting a unilateral cashier REVERSAL MUST NOT alter student ledger balance
        $reversalAttempt = $this->actingAs($this->accountant)->post(route('accountant.reversal', $receipt->id), [
            'reversal_reason' => 'Cashier claims entered wrong mode',
        ]);
        $reversalAttempt->assertSessionHas('flash_warning');

        $receipt->refresh();
        // Bill remains issued and locked
        $this->assertEquals('issued', $receipt->status);
        $this->assertEquals(1, $receipt->reversal_requested);
        $this->assertEquals('Cashier claims entered wrong mode', $receipt->reversal_request_reason);

        // Student's PaymentRecord balance MUST remain unchanged (untouched by rogue cashier)
        $this->assertEquals($prBalanceBeforeFraudAttempt, $pr->fresh()->balance);

        // Reversal escalation is logged for School Owner review
        $this->assertDatabaseHas('fee_audit_logs', [
            'receipt_id' => $receipt->id,
            'action' => 'reversal_escalation_requested',
        ]);
    }
}
