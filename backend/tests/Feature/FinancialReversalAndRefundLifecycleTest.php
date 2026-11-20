<?php

namespace Tests\Feature;

use App\Models\FeeAuditLog;
use App\Models\OfflineFeeCommission;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\ReceiptReversal;
use App\Models\School;
use App\Services\Fees\FinancialReversalService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancialReversalAndRefundLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $schoolOwner;
    protected User $bursar;
    protected User $student;
    protected Payment $payment;
    protected PaymentRecord $record;
    protected FinancialReversalService $reversalService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->reversalService = app(FinancialReversalService::class);

        $this->school = School::create([
            'name'   => 'Reversal Academy ' . Str::random(5),
            'slug'   => 'reversal-acad-' . Str::random(6),
            'code'   => 'REV-' . Str::random(4),
            'status' => 'active',
        ]);

        $this->schoolOwner = User::create([
            'name'      => 'Reversal Chairman',
            'email'     => 'owner_' . Str::random(6) . '@reversal.edu',
            'password'  => bcrypt('password'),
            'user_type' => 'school_owner',
            'school_id' => $this->school->id,
        ]);

        $this->bursar = User::create([
            'name'      => 'Reversal Bursar',
            'email'     => 'bursar_' . Str::random(6) . '@reversal.edu',
            'password'  => bcrypt('password'),
            'user_type' => 'accountant',
            'school_id' => $this->school->id,
        ]);

        $this->student = User::create([
            'name'      => 'Scholar Rohan',
            'email'     => 'rohan_' . Str::random(6) . '@reversal.edu',
            'password'  => bcrypt('password'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);

        $this->payment = Payment::create([
            'title'     => 'Science Fee Term 1',
            'amount'    => 10000,
            'school_id' => $this->school->id,
            'year'      => '2026-2027',
            'ref_no'    => 'PAY-REV-' . Str::random(6),
        ]);

        $this->record = PaymentRecord::create([
            'payment_id' => $this->payment->id,
            'student_id' => $this->student->id,
            'amt_paid'   => 10000,
            'balance'    => 0,
            'paid'       => 1,
            'year'       => '2026-2027',
            'school_id'  => $this->school->id,
            'ref_no'     => 'PR-REV-' . Str::random(6),
        ]);
    }

    /**
     * Test 1: Cashier cannot unilaterally reverse an issued receipt; escalates to owner.
     */
    public function test_cashier_reversal_request_escalates_to_owner(): void
    {
        $receipt = Receipt::create([
            'school_id'             => $this->school->id,
            'pr_id'                 => $this->record->id,
            'receipt_no'            => 'REC-TEST-001',
            'year'                  => '2026-2027',
            'amt_paid'              => 5000.00,
            'balance'               => 5000.00,
            'status'                => 'issued',
            'payment_method'        => 'cash',
            'is_locked'             => 1,
            'transaction_reference' => 'CASH-REV-101',
        ]);

        // Bursar attempts reversal
        $res = $this->actingAs($this->bursar)->post(route('accountant.reversal', $receipt->id), [
            'reversal_reason' => 'Student parent submitted duplicate cash deposit',
        ]);

        $res->assertSessionHas('flash_warning');

        // Receipt must NOT be deleted, and must be marked with escalation
        $receipt->refresh();
        $this->assertEquals(1, $receipt->reversal_requested);
        $this->assertEquals('Student parent submitted duplicate cash deposit', $receipt->reversal_request_reason);
        $this->assertEquals($this->bursar->id, $receipt->reversal_requested_by);
        $this->assertEquals('issued', $receipt->status); // Remains issued until approved
    }

    /**
     * Test 2: School Owner authorizes reversal: ledger adjusted, original preserved, commission clawed back.
     */
    public function test_school_owner_authorizes_reversal_with_complete_audit_trail(): void
    {
        $receipt = Receipt::create([
            'school_id'             => $this->school->id,
            'pr_id'                 => $this->record->id,
            'receipt_no'            => 'REC-OFF-CLAWBACK',
            'year'                  => '2026-2027',
            'amt_paid'              => 10000.00,
            'balance'               => 0.00,
            'status'                => 'issued',
            'payment_method'        => 'cash',
            'is_locked'             => 1,
            'reversal_requested'    => 1,
            'reversal_request_reason' => 'Erroneous cashier counter entry',
            'transaction_reference' => 'CASH-REC-CLAW',
        ]);

        // School Owner authorizes reversal
        $authRes = $this->actingAs($this->schoolOwner)->post(route('owner.reversals.authorize', $receipt->id), [
            'reason' => 'Approved: Counter double-entry verified against bank register',
        ]);
        $authRes->assertSessionHas('flash_success');

        // 1. Original receipt remains in database (NOT DELETED - GAP 7)
        $receipt->refresh();
        $this->assertNotNull($receipt->id);
        $this->assertEquals('reversed', $receipt->status);
        $this->assertEquals(1, $receipt->is_locked);
        $this->assertStringContainsString('Reversed on', $receipt->locked_reason);

        // 2. ReceiptReversal record created (GAP 16)
        $reversal = ReceiptReversal::where('receipt_id', $receipt->id)->first();
        $this->assertNotNull($reversal);
        $this->assertEquals(10000.00, (float) $reversal->original_amount);
        $this->assertEquals(10000.00, (float) $reversal->refunded_amount);
        $this->assertEquals(100.00, (float) $reversal->commission_reversed_amount); // 1% clawback
        $this->assertEquals('completed', $reversal->status);

        // 3. PaymentRecord restored
        $this->record->refresh();
        $this->assertEquals(0.00, (float) $this->record->amt_paid);
        $this->assertEquals(10000.00, (float) $this->record->balance);
        $this->assertEquals(0, $this->record->paid);

        // 4. Offline commission clawback record created (negative 1% accrual)
        $clawback = OfflineFeeCommission::withoutGlobalScopes()
            ->where('receipt_id', $receipt->id)
            ->where('receipt_no', 'REV-' . $receipt->receipt_no)
            ->first();

        $this->assertNotNull($clawback);
        $this->assertEquals(-10000.00, (float) $clawback->offline_amount);
        $this->assertEquals(-100.00, (float) $clawback->commission_amount);

        // 5. Duplicate reversal attempt rejected
        $this->expectException(\DomainException::class);
        $this->reversalService->processReversal($receipt, $this->schoolOwner, 'Duplicate attempt');
    }

    /**
     * Test 3: School Owner can reject an invalid reversal request.
     */
    public function test_school_owner_can_reject_reversal_request(): void
    {
        $receipt = Receipt::create([
            'school_id'             => $this->school->id,
            'pr_id'                 => $this->record->id,
            'receipt_no'            => 'REC-REJ-001',
            'year'                  => '2026-2027',
            'amt_paid'              => 2000.00,
            'balance'               => 8000.00,
            'status'                => 'issued',
            'payment_method'        => 'pos',
            'reversal_requested'    => 1,
            'reversal_request_reason' => 'Unsubstantiated refund demand',
        ]);

        $res = $this->actingAs($this->schoolOwner)->post(route('owner.reversals.reject', $receipt->id));
        $res->assertSessionHas('flash_success');

        $receipt->refresh();
        $this->assertEquals(0, $receipt->reversal_requested);
        $this->assertEquals('issued', $receipt->status);
        $this->assertStringContainsString('Reversal escalation rejected', $receipt->locked_reason);
    }
}
