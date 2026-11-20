<?php

namespace Tests\Feature;

use App\Models\BeneficiaryTransfer;
use App\Models\OfflineFeeCommission;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PlatformCommissionPolicy;
use App\Models\Receipt;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineFeeCommissionBillingTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $schoolOwnerA;
    protected User $schoolOwnerB;
    protected User $bursarA;
    protected User $softwareOwner;
    protected Payment $paymentA;
    protected PaymentRecord $recordA;
    protected OfflineFeeBillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

        $this->billingService = app(OfflineFeeBillingService::class);

        // Setup School A
        $this->schoolA = School::create([
            'name'                => 'Apex Academy ' . Str::random(5),
            'slug'                => 'apex-academy-' . Str::random(6),
            'code'                => 'APX-' . Str::random(4),
            'status'              => 'active',
            'subscription_status' => 'active',
        ]);

        // Setup School B
        $this->schoolB = School::create([
            'name'                => 'Beacon High ' . Str::random(5),
            'slug'                => 'beacon-high-' . Str::random(6),
            'code'                => 'BCH-' . Str::random(4),
            'status'              => 'active',
            'subscription_status' => 'active',
        ]);

        // School Owner for School A
        $this->schoolOwnerA = User::create([
            'name'      => 'Apex Chancellor',
            'email'     => 'owner_' . Str::random(6) . '@apex.edu',
            'password'  => bcrypt('Secret123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolA->id,
            'code'      => 'OWN-A-' . Str::random(4),
        ]);

        // School Owner for School B
        $this->schoolOwnerB = User::create([
            'name'      => 'Beacon Chancellor',
            'email'     => 'owner_' . Str::random(6) . '@beacon.edu',
            'password'  => bcrypt('Secret123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolB->id,
            'code'      => 'OWN-B-' . Str::random(4),
        ]);

        // Bursar for School A (Accountant)
        $this->bursarA = User::create([
            'name'      => 'Apex Bursar Officer',
            'email'     => 'bursar_' . Str::random(6) . '@apex.edu',
            'password'  => bcrypt('Secret123!'),
            'user_type' => 'accountant',
            'school_id' => $this->schoolA->id,
            'code'      => 'BUR-A-' . Str::random(4),
        ]);

        // Platform Software Owner (Super Admin)
        $this->softwareOwner = User::create([
            'name'      => 'SaaS Platform Owner',
            'email'     => 'saas_owner_' . Str::random(6) . '@lumora.com',
            'password'  => bcrypt('Secret123!'),
            'user_type' => 'super_admin',
            'code'      => 'PLT-OWN-' . Str::random(4),
        ]);

        TenantContext::setSchoolId($this->schoolA->id);

        $this->paymentA = Payment::create([
            'title'     => 'Tuition Term 1',
            'amount'    => 20000,
            'school_id' => $this->schoolA->id,
            'year'      => '2026-2027',
            'ref_no'    => 'PAY-' . Str::random(8),
        ]);

        $this->recordA = PaymentRecord::create([
            'payment_id' => $this->paymentA->id,
            'student_id' => $this->schoolOwnerA->id,
            'amt_paid'   => 0,
            'balance'    => 20000,
            'paid'       => 0,
            'year'       => '2026-2027',
            'school_id'  => $this->schoolA->id,
            'ref_no'     => 'PR-' . Str::random(8),
        ]);
    }

    /**
     * Test 1: Creating an offline cash receipt automatically creates 1% commission.
     */
    public function test_offline_cash_receipt_automatically_accrues_one_percent_commission(): void
    {
        $receipt = Receipt::create([
            'receipt_no'     => 'REC-CASH-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 15000.00,
            'balance'        => 5000.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);

        $commission = OfflineFeeCommission::withoutGlobalScopes()
            ->where('receipt_id', $receipt->id)
            ->first();

        $this->assertNotNull($commission, 'Offline fee commission record must be automatically created via model boot hook.');
        $this->assertEquals($this->schoolA->id, $commission->school_id);
        $this->assertEquals(15000.00, (float) $commission->offline_amount);
        $this->assertEquals(1.00, (float) $commission->commission_rate);
        $this->assertEquals(150.00, (float) $commission->commission_amount, '1% of 15,000 must be exactly 150.00.');
        $this->assertEquals('accrued', $commission->status);
        $this->assertEquals(now()->format('Y-m'), $commission->billing_month);
    }

    /**
     * Test 2: Cheque, bank draft, and counter receipts also accrue 1% commission.
     */
    public function test_offline_cheque_and_counter_methods_also_accrue_one_percent(): void
    {
        $receiptCheque = Receipt::create([
            'receipt_no'     => 'REC-CHQ-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 25000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cheque',
        ]);

        $receiptCounter = Receipt::create([
            'receipt_no'     => 'REC-CTR-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 8500.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'counter_cash',
        ]);

        $comCheque = OfflineFeeCommission::withoutGlobalScopes()->where('receipt_id', $receiptCheque->id)->first();
        $comCounter = OfflineFeeCommission::withoutGlobalScopes()->where('receipt_id', $receiptCounter->id)->first();

        $this->assertNotNull($comCheque);
        $this->assertEquals(250.00, (float) $comCheque->commission_amount); // 1% of 25,000

        $this->assertNotNull($comCounter);
        $this->assertEquals(85.00, (float) $comCounter->commission_amount); // 1% of 8,500
    }

    /**
     * Test 3: Online gateway payments do NOT create offline fee commission (already split via Razorpay Route).
     */
    public function test_online_gateway_receipt_does_not_create_offline_commission(): void
    {
        $onlineReceipt = Receipt::create([
            'receipt_no'            => 'REC-ONL-' . Str::random(6),
            'pr_id'                 => $this->recordA->id,
            'year'                  => '2026-2027',
            'amt_paid'              => 30000.00,
            'balance'               => 0.00,
            'school_id'             => $this->schoolA->id,
            'payment_method'        => 'online',
            'transaction_reference' => 'pay_razorpay_mock_12345',
        ]);

        $commission = OfflineFeeCommission::withoutGlobalScopes()
            ->where('receipt_id', $onlineReceipt->id)
            ->first();

        $this->assertNull($commission, 'Online gateway payments must not accrue offline commission as they are automatically split at gateway.');
    }

    /**
     * Test 4: Multiple offline receipts across month accumulate exact 1% sum and generate monthly invoice.
     */
    public function test_monthly_accruals_aggregation_and_invoice_generation(): void
    {
        $month = now()->format('Y-m');

        // Create 3 receipts: ₹10,000, ₹20,000, ₹30,000 = ₹60,000 total. 1% = ₹600.00.
        Receipt::create([
            'receipt_no'     => 'REC-M1-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 10000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);
        Receipt::create([
            'receipt_no'     => 'REC-M2-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 20000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cheque',
        ]);
        Receipt::create([
            'receipt_no'     => 'REC-M3-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 30000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'bank_deposit',
        ]);

        $accrual = $this->billingService->getSchoolMonthlyAccrual($this->schoolA->id, $month);

        $this->assertEquals(60000.00, (float) $accrual['offline_collected']);
        $this->assertEquals(600.00, (float) $accrual['commission_total']);
        $this->assertEquals(600.00, (float) $accrual['commission_due']);
        $this->assertEquals(3, $accrual['receipts_count']);

        // Generate monthly invoice
        $invoice = $this->billingService->generateMonthlyInvoice($this->schoolA->id, $month);

        $this->assertInstanceOf(SubscriptionInvoice::class, $invoice);
        $this->assertEquals('offline_commission', $invoice->invoice_type);
        $this->assertEquals(600.00, (float) $invoice->amount);
        $this->assertEquals(60000.00, (float) $invoice->offline_fee_collected);
        $this->assertEquals(600.00, (float) $invoice->offline_commission_amount);
        $this->assertEquals('pending', $invoice->status);

        // All commissions for the month should now be invoiced
        $invoicedCommissions = OfflineFeeCommission::withoutGlobalScopes()
            ->where('school_id', $this->schoolA->id)
            ->where('billing_month', $month)
            ->get();

        foreach ($invoicedCommissions as $comm) {
            $this->assertEquals('invoiced', $comm->status);
            $this->assertEquals($invoice->id, $comm->subscription_invoice_id);
        }
    }

    /**
     * Test 5: School Owner can view offline commission ledger via Web and API.
     */
    public function test_school_owner_can_view_offline_ledger_via_web_and_api(): void
    {
        $month = now()->format('Y-m');

        Receipt::create([
            'receipt_no'     => 'REC-SO-VIEW-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 40000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);

        // Web Route
        $response = $this->actingAs($this->schoolOwnerA)->get(route('owner.offline_commission', ['month' => $month]));
        $response->assertStatus(200);
        $response->assertSee('1% Offline Processing Fee Ledger');
        $response->assertSee('40,000.00');
        $response->assertSee('400.00');

        // API Route
        $apiResponse = $this->actingAs($this->schoolOwnerA, 'api')->getJson('/api/v1/school-owner/offline-commission?month=' . $month);
        $apiResponse->assertStatus(200);
        $apiResponse->assertJson([
            'ok'   => true,
            'data' => [
                'month'   => $month,
                'accrual' => [
                    'offline_collected' => 40000.00,
                    'commission_total'  => 400.00,
                    'commission_rate'   => 1.00,
                ],
            ],
        ]);
    }

    /**
     * Test 6: School Owner can settle the monthly offline commission invoice.
     */
    public function test_school_owner_can_settle_monthly_commission_invoice(): void
    {
        $month = now()->format('Y-m');

        Receipt::create([
            'receipt_no'     => 'REC-SETTLE-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 50000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);

        $invoice = $this->billingService->generateMonthlyInvoice($this->schoolA->id, $month);
        $this->assertEquals('pending', $invoice->status);

        // Web settlement
        $settleResponse = $this->actingAs($this->schoolOwnerA)->from(route('owner.offline_commission'))->post(route('owner.offline_commission.settle', $invoice->id), [
            'payment_method'  => 'upi',
            'transaction_ref' => 'UPI-UTR-99887766',
        ]);

        $settleResponse->assertSessionHas('flash_success');

        $freshInvoice = $invoice->fresh();
        $this->assertEquals('paid', $freshInvoice->status);
        $this->assertEquals('upi', $freshInvoice->payment_method);
        $this->assertEquals('UPI-UTR-99887766', $freshInvoice->transaction_ref);

        // Linked commissions must all be paid
        $commissions = OfflineFeeCommission::withoutGlobalScopes()
            ->where('subscription_invoice_id', $invoice->id)
            ->get();

        foreach ($commissions as $c) {
            $this->assertEquals('paid', $c->status);
            $this->assertNotNull($c->paid_at);
        }
    }

    /**
     * Test 7: Software Owner platform overview across all institutions and admin reconciliation.
     */
    public function test_software_owner_overview_and_admin_reconciliation(): void
    {
        $month = now()->format('Y-m');

        // School A has ₹20,000 offline -> 1% = ₹200.00
        Receipt::create([
            'receipt_no'     => 'REC-SCH-A-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 20000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);

        // School B has ₹80,000 offline -> 1% = ₹800.00
        Receipt::create([
            'receipt_no'     => 'REC-SCH-B-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 80000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolB->id,
            'payment_method' => 'cheque',
        ]);

        // Software Owner web overview
        $webResponse = $this->actingAs($this->softwareOwner)->get(route('software_owner.offline_commissions', ['month' => $month]));
        $webResponse->assertStatus(200);
        $webResponse->assertSee('1% Offline Fee Processing Revenue');
        $webResponse->assertSee($this->schoolA->name);
        $webResponse->assertSee($this->schoolB->name);

        // Software Owner API overview
        $apiResponse = $this->actingAs($this->softwareOwner, 'api')->getJson('/api/v1/platform/offline-commissions?month=' . $month);
        $apiResponse->assertStatus(200);
        $apiResponse->assertJson([
            'ok' => true,
        ]);

        $responseData = $apiResponse->json('data.overview');
        $this->assertGreaterThanOrEqual(100000.00, (float) $responseData['total_all_offline']);
        $this->assertGreaterThanOrEqual(1000.00, (float) $responseData['total_commission']);

        // Software Owner generates monthly invoice for School B via API
        $genResponse = $this->actingAs($this->softwareOwner, 'api')->postJson("/api/v1/platform/offline-commissions/generate/{$this->schoolB->id}", [
            'month' => $month,
        ]);
        $genResponse->assertStatus(200);
        $invoiceBId = $genResponse->json('data.id');
        $this->assertNotNull($invoiceBId);

        // Software Owner reconciles the invoice via API
        $recResponse = $this->actingAs($this->softwareOwner, 'api')->postJson("/api/v1/platform/offline-commissions/{$invoiceBId}/reconcile", [
            'payment_method'  => 'bank_transfer',
            'transaction_ref' => 'NEFT-RECON-554433',
        ]);
        $recResponse->assertStatus(200);
        $recResponse->assertJson([
            'ok' => true,
            'data' => [
                'status'          => 'paid',
                'payment_method'  => 'bank_transfer',
                'transaction_ref' => 'NEFT-RECON-554433',
            ],
        ]);
    }

    /**
     * Test 7: Bursar independent platform commission desk & gateway order initiation (GAP 5).
     */
    public function test_bursar_can_view_platform_commission_desk_and_initiate_gateway_order(): void
    {
        $month = now()->format('Y-m');

        // School A accrues ₹50,000 offline -> 1% = ₹500.00
        Receipt::create([
            'receipt_no'     => 'REC-BUR-A-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 50000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'cash',
        ]);

        $invoice = $this->billingService->generateMonthlyInvoice($this->schoolA->id, $month);
        $this->assertEquals(500.00, (float) $invoice->amount);

        // 1. Bursar accesses the platform commission desk
        $deskResponse = $this->actingAs($this->bursarA)->get(route('accountant.platform_commission', ['month' => $month]));
        $deskResponse->assertStatus(200);
        $deskResponse->assertSee('Bursar Platform Commission Desk');
        $deskResponse->assertSee($invoice->invoice_number);
        $deskResponse->assertSee('500.00');

        // 2. Bursar initiates Gateway Order
        $initResponse = $this->actingAs($this->bursarA)->postJson(route('accountant.platform_commission.initiate', $invoice->id));
        $initResponse->assertStatus(200);
        $initResponse->assertJson([
            'success'      => true,
            'amount'       => 500.00,
            'amount_paise' => 50000,
            'currency'     => 'INR',
        ]);

        $orderId = $initResponse->json('order_id');
        $this->assertNotNull($orderId);

        // Verify invoice moved to payment_initiated state
        $invoice->refresh();
        $this->assertEquals('payment_initiated', $invoice->status);
        $this->assertEquals($orderId, $invoice->gateway_order_id);
    }

    /**
     * Test 8: Bursar reconciles gateway payment with beneficiary split allocation (GAP 3, GAP 5, GAP 16).
     */
    public function test_bursar_reconciles_gateway_payment_and_creates_beneficiary_transfers(): void
    {
        $month = now()->format('Y-m');

        // Enable 50/50 co-founder split in PlatformCommissionPolicy
        $policy = PlatformCommissionPolicy::getActivePolicy();
        $policy->update([
            'has_cofounder_split'           => true,
            'software_owner_split_pct'      => 50.00,
            'cofounder_split_pct'           => 50.00,
            'cofounder_name'                => 'Platform Co-Founder',
            'cofounder_razorpay_account_id' => 'acc_CF_test_9988',
        ]);

        // Create ₹100,000 offline collection -> 1% = ₹1,000.00
        Receipt::create([
            'receipt_no'     => 'REC-BUR-SPLIT-' . Str::random(6),
            'pr_id'          => $this->recordA->id,
            'year'           => '2026-2027',
            'amt_paid'       => 100000.00,
            'balance'        => 0.00,
            'school_id'      => $this->schoolA->id,
            'payment_method' => 'pos',
        ]);

        $invoice = $this->billingService->generateMonthlyInvoice($this->schoolA->id, $month);
        $this->assertEquals(1000.00, (float) $invoice->amount);

        // Initiate gateway settlement
        $orderData = $this->billingService->initiateGatewaySettlement($invoice, $this->bursarA);
        $orderId = $orderData['order_id'];

        // Bursar reconciles through gateway callback
        $reconcileResponse = $this->actingAs($this->bursarA)->post(route('accountant.platform_commission.reconcile'), [
            'order_id'   => $orderId,
            'payment_id' => 'pay_rzp_mock_test_12345',
            'signature'  => 'sig_test_verified',
        ]);
        $reconcileResponse->assertSessionHas('flash_success');

        // Verify invoice updated
        $invoice->refresh();
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals('gateway_razorpay', $invoice->payment_method);
        $this->assertEquals('pay_rzp_mock_test_12345', $invoice->gateway_payment_id);
        $this->assertEquals($this->bursarA->id, $invoice->renewed_by);

        // Verify Beneficiary Transfers created
        $transfers = BeneficiaryTransfer::where('subscription_invoice_id', $invoice->id)->get();
        $this->assertCount(2, $transfers, 'Must have 2 transfers: 1 for Software Owner, 1 for Co-founder');

        $swTransfer = $transfers->firstWhere('beneficiary_type', 'software_owner');
        $cfTransfer = $transfers->firstWhere('beneficiary_type', 'cofounder');

        $this->assertNotNull($swTransfer);
        $this->assertNotNull($cfTransfer);

        $this->assertEquals(500.00, (float) $swTransfer->amount, 'Software Owner receives exactly 50% of the 1% (₹500.00)');
        $this->assertEquals(500.00, (float) $cfTransfer->amount, 'Co-founder receives exactly 50% of the 1% (₹500.00)');
        $this->assertEquals('transferred', $swTransfer->status);
        $this->assertEquals('transferred', $cfTransfer->status);
        $this->assertEquals('acc_CF_test_9988', $cfTransfer->destination_account_id);
    }
}
