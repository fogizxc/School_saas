<?php

namespace Tests\Feature;

use App\Models\BeneficiaryTransfer;
use App\Models\ClassType;
use App\Models\FeeComponent;
use App\Models\FeeStructureInstalment;
use App\Models\MyClass;
use App\Models\OfflineFeeCommission;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PlatformCommissionPolicy;
use App\Models\Receipt;
use App\Models\ReceiptReversal;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\FinancialReversalService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancialRefundAndCommissionClawbackTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $owner;
    protected User $accountant;
    protected User $student;
    protected StudentRecord $studentRecord;
    protected MyClass $class;
    protected Section $section;
    protected Payment $payment;
    protected PaymentRecord $paymentRecord;

    protected OfflineFeeBillingService $billingService;
    protected FinancialReversalService $reversalService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'Finance Verification Academy',
            'slug' => 'fin-acad-' . Str::random(6),
            'code' => 'FVA-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
        ]);

        TenantContext::setSchool($this->school);

        $this->owner = User::create([
            'name' => 'Owner Finance',
            'email' => 'owner_fin_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->school->id,
            'code' => 'FVO-' . Str::random(6),
        ]);

        $this->accountant = User::create([
            'name' => 'Bursar Finance',
            'email' => 'bursar_fin_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'accountant',
            'school_id' => $this->school->id,
            'code' => 'FVB-' . Str::random(6),
        ]);

        $classType = ClassType::firstOrCreate(['code' => 'PRI'], ['name' => 'Primary']);
        $this->class = MyClass::create([
            'name' => 'Standard 5',
            'class_type_id' => $classType->id,
            'school_id' => $this->school->id,
        ]);

        $this->section = Section::create([
            'name' => 'Section A',
            'my_class_id' => $this->class->id,
            'teacher_id' => null,
            'school_id' => $this->school->id,
        ]);

        $this->student = User::create([
            'name' => 'Priya Sharma',
            'email' => 'priya_' . Str::random(6) . '@school.com',
            'password' => bcrypt('Password123!'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
            'code' => 'FVS-' . Str::random(6),
        ]);

        $this->studentRecord = StudentRecord::create([
            'school_id' => $this->school->id,
            'user_id' => $this->student->id,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'adm_no' => 'ADM-' . Str::random(5),
            'session' => '2026-2027',
            'student_status' => 'continuing',
            'father_name' => 'Rajesh Sharma',
            'father_phone' => '+919876543210',
            'grad' => 0,
        ]);

        $this->payment = Payment::create([
            'school_id' => $this->school->id,
            'title' => 'Term 1 Fee',
            'amount' => 10000,
            'my_class_id' => $this->class->id,
            'description' => 'Term 1 Tuition',
            'year' => '2026-2027',
            'ref_no' => 'PAY-' . strtoupper(Str::random(10)),
            'fee_head' => 'Term 1',
        ]);

        $this->paymentRecord = PaymentRecord::create([
            'school_id' => $this->school->id,
            'payment_id' => $this->payment->id,
            'student_id' => $this->student->id,
            'amt_paid' => 0.00,
            'balance' => 10000.00,
            'paid' => 0,
            'year' => '2026-2027',
            'ref_no' => 'PR-' . strtoupper(Str::random(10)),
            'status' => 'unpaid',
        ]);

        $this->billingService = new OfflineFeeBillingService();
        $this->reversalService = new FinancialReversalService();
    }

    public function test_demand_publishing_creates_zero_commission_until_collection()
    {
        $comp = FeeComponent::create([
            'school_id' => $this->school->id,
            'name' => 'Tuition Demand',
            'code' => 'TUI_' . Str::random(4),
            'category' => 'tuition',
            'billing_type' => 'recurring',
            'requirement_type' => 'mandatory',
            'default_amount' => 50000.00,
            'is_active' => true,
        ]);

        $engine = new FeeCalculationEngineService();
        $draft = $engine->saveDraft($this->school->id, $this->class->id, '2026-2027', [
            ['fee_component_id' => $comp->id, 'term_1_amount' => 50000.00, 'requirement_type' => 'mandatory', 'billing_type' => 'recurring']
        ], 1);
        $pub = $engine->publishStructure($draft, $this->owner->id);

        $initialTransferCount = BeneficiaryTransfer::count();

        $inst = $pub->instalments()->first();
        $pubService = new BursarFeePublishingService(new ParentContactResolutionService());
        $res = $pubService->publishTerm($inst, $this->accountant->id);

        $this->assertTrue($res['ok']);

        // Assert ZERO offline commissions were created simply by generating fee demand
        $commissionCount = OfflineFeeCommission::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->count();
        $this->assertEquals(0, $commissionCount);

        // Assert ZERO new beneficiary transfers were created simply by generating fee demand
        $this->assertEquals($initialTransferCount, BeneficiaryTransfer::count());
    }

    public function test_offline_collection_exact_one_percent_and_cofounder_fifty_fifty_split()
    {
        // 1. Configure Platform Commission Policy: 1% total, 50% SW owner, 50% Co-founder
        TenantContext::runAsPlatform(function () {
            PlatformCommissionPolicy::query()->delete();
            PlatformCommissionPolicy::create([
                'platform_fee_pct' => 1.00,
                'has_cofounder_split' => true,
                'software_owner_split_pct' => 50.00,
                'cofounder_split_pct' => 50.00,
                'cofounder_razorpay_account_id' => 'acc_CF_TEST_1001',
                'is_active' => true,
            ]);
        });

        // 2. School collects ₹10,00,000 in cash offline
        $receipt = Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $this->paymentRecord->id,
            'amt_paid' => 1000000.00,
            'balance' => 0.00,
            'year' => '2026-2027',
            'payment_method' => 'cash',
            'receipt_no' => 'REC-TENLAKH-' . Str::random(4),
            'status' => 'issued',
        ]);

        $comm = $this->billingService->recordOfflineCommission($receipt);
        $this->assertNotNull($comm);

        // Mathematical assertion: exactly 1% of 10,00,000 = 10,000
        $this->assertEquals(10000.00, (float) $comm->commission_amount);
        $this->assertEquals(1.00, (float) $comm->commission_rate);
        $this->assertEquals(1000000.00, (float) $comm->offline_amount);

        // 3. Generate Monthly Platform Bill for this month
        $currentMonth = now()->format('Y-m');
        $invoice = $this->billingService->generateMonthlyInvoice($this->school->id, $currentMonth);
        $this->assertEquals(10000.00, (float) $invoice->amount);
        $this->assertEquals(1000000.00, (float) $invoice->offline_fee_collected);

        // 4. Bursar initiates Gateway Settlement
        $settleInit = $this->billingService->initiateGatewaySettlement($invoice, $this->accountant);
        $this->assertTrue($settleInit['success']);
        $this->assertEquals(10000.00, $settleInit['amount']);
        $this->assertEquals(1000000, $settleInit['amount_paise']); // 10000 * 100

        // 5. Gateway Reconcile
        $settledInvoice = $this->billingService->reconcileGatewaySettlement(
            $settleInit['order_id'],
            'pay_RZP_TEST_' . Str::random(8),
            'sig_mock',
            $this->accountant
        );

        $this->assertEquals('paid', $settledInvoice->status);

        // 6. Beneficiary split assertions: Exactly ₹5,000 to Owner and ₹5,000 to Co-founder
        $transfers = BeneficiaryTransfer::where('subscription_invoice_id', $settledInvoice->id)->get();
        $this->assertCount(2, $transfers);

        $ownerTransfer = $transfers->firstWhere('beneficiary_type', 'software_owner');
        $this->assertNotNull($ownerTransfer);
        $this->assertEquals(5000.00, (float) $ownerTransfer->amount);
        $this->assertEquals('transferred', $ownerTransfer->status);

        $coFounderTransfer = $transfers->firstWhere('beneficiary_type', 'cofounder');
        $this->assertNotNull($coFounderTransfer);
        $this->assertEquals(5000.00, (float) $coFounderTransfer->amount);
        $this->assertEquals('acc_CF_TEST_1001', $coFounderTransfer->destination_account_id);
    }

    public function test_cofounder_split_disabled_allocates_hundred_percent_to_software_owner()
    {
        TenantContext::runAsPlatform(function () {
            PlatformCommissionPolicy::query()->delete();
            PlatformCommissionPolicy::create([
                'platform_fee_pct' => 1.00,
                'has_cofounder_split' => false,
                'software_owner_split_pct' => 100.00,
                'cofounder_split_pct' => 0.00,
                'is_active' => true,
            ]);
        });

        $receipt = Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $this->paymentRecord->id,
            'amt_paid' => 100000.00, // 1 Lakh
            'balance' => 0.00,
            'year' => '2026-2027',
            'payment_method' => 'cash',
            'receipt_no' => 'REC-ONELAKH-' . Str::random(4),
            'status' => 'issued',
        ]);

        $comm = $this->billingService->recordOfflineCommission($receipt);
        $this->assertEquals(1000.00, (float) $comm->commission_amount);

        $currentMonth = now()->format('Y-m');
        $invoice = $this->billingService->generateMonthlyInvoice($this->school->id, $currentMonth);
        $settled = $this->billingService->settleCommissionInvoice($invoice, 'bank_transfer', 'TXN-DIRECT-100');

        $transfers = BeneficiaryTransfer::where('subscription_invoice_id', $settled->id)->get();
        $this->assertCount(1, $transfers);
        $this->assertEquals('software_owner', $transfers[0]->beneficiary_type);
        $this->assertEquals(1000.00, (float) $transfers[0]->amount);
    }

    public function test_partial_refund_clawback_and_cumulative_refund_limits()
    {
        $receipt = Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $this->paymentRecord->id,
            'amt_paid' => 10000.00,
            'balance' => 0.00,
            'year' => '2026-2027',
            'payment_method' => 'cash',
            'receipt_no' => 'REC-CLAWBACK-' . Str::random(4),
            'status' => 'issued',
        ]);

        $this->paymentRecord->update(['amt_paid' => 10000.00, 'balance' => 0.00, 'paid' => 1]);

        $this->billingService->recordOfflineCommission($receipt);

        $currentMonth = now()->format('Y-m');
        $accrualInitial = $this->billingService->getSchoolMonthlyAccrual($this->school->id, $currentMonth);
        $this->assertEquals(100.00, $accrualInitial['commission_total']); // 1% of 10,000

        // 1. Partial refund of ₹2,000
        $rev1 = $this->reversalService->processReversal($receipt, $this->owner, 'Overpayment of activity fee', 'partial_refund', 2000.00);
        $this->assertEquals(2000.00, (float) $rev1->refunded_amount);
        $this->assertEquals(20.00, (float) $rev1->commission_reversed_amount);

        // Assert net commission drops to ₹80
        $accrualAfter1 = $this->billingService->getSchoolMonthlyAccrual($this->school->id, $currentMonth);
        $this->assertEquals(80.00, $accrualAfter1['commission_total']);

        // Assert PaymentRecord balance restored by ₹2,000
        $prFresh = $this->paymentRecord->fresh();
        $this->assertEquals(8000.00, (float) $prFresh->amt_paid);
        $this->assertEquals(2000.00, (float) $prFresh->balance);
        $this->assertEquals(0, $prFresh->paid);

        // 2. Partial refund of ₹3,000 (cumulative: 2000 + 3000 = 5000)
        $rev2 = $this->reversalService->processReversal($receipt->fresh(), $this->owner, 'Concession concession granted', 'partial_refund', 3000.00);
        $this->assertEquals(3000.00, (float) $rev2->refunded_amount);
        $this->assertEquals(30.00, (float) $rev2->commission_reversed_amount);

        $accrualAfter2 = $this->billingService->getSchoolMonthlyAccrual($this->school->id, $currentMonth);
        $this->assertEquals(50.00, $accrualAfter2['commission_total']); // 100 - 20 - 30 = 50

        // 3. Attempting to refund ₹6,000 when only ₹5,000 remaining must THROW DomainException
        $this->expectException(\DomainException::class);
        $this->reversalService->processReversal($receipt->fresh(), $this->owner, 'Excessive refund attempt', 'partial_refund', 6000.00);
    }

    public function test_historical_split_preserved_when_policy_changes_from_cofounder_enabled_to_disabled()
    {
        $this->school->update(['razorpay_account_id' => 'acc_TEST_SCH_' . Str::random(6)]);

        // 1. Configure Co-Founder Active (50/50 split of 1% platform fee)
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => true,
            'cofounder_name' => 'Alex CoFounder',
            'cofounder_email' => 'alex@example.com',
            'cofounder_razorpay_account_id' => 'acc_CF_HIST_5050',
        ]);

        // 2. Create and capture an online payment of ₹10,000
        $order = GatewayPaymentService::createOrder($this->paymentRecord, 10000.00, 'mock');
        $reconcile = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_HIST_SPLIT_' . Str::random(6), 'mock_valid_signature', 'mock');
        $this->assertEquals('success', $reconcile['status']);

        // Assert initial BeneficiaryTransfer records created
        $receipt = Receipt::withoutGlobalScopes()->where('pr_id', $this->paymentRecord->id)->where('status', 'issued')->latest()->first();
        $this->assertNotNull($receipt);

        $initialTransfers = BeneficiaryTransfer::where('receipt_id', $receipt->id)->get();
        $this->assertCount(3, $initialTransfers);

        $initSchool = $initialTransfers->firstWhere('beneficiary_type', 'school');
        $initOwner = $initialTransfers->firstWhere('beneficiary_type', 'software_owner');
        $initCofounder = $initialTransfers->firstWhere('beneficiary_type', 'cofounder');

        $this->assertEquals(9900.00, (float) $initSchool->amount);
        $this->assertEquals(50.00, (float) $initOwner->amount);
        $this->assertEquals(50.00, (float) $initCofounder->amount);

        // 3. Change Policy AFTER payment capture: Disable cofounder completely (100% to Software Owner)
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => false,
            'cofounder_razorpay_account_id' => null,
        ]);

        // 4. Process partial refund of ₹5,000 (50% refund)
        $reversal = $this->reversalService->processReversal(
            $receipt->fresh(),
            $this->owner,
            'Student half withdrawal',
            'partial_refund',
            5000.00
        );

        $this->assertEquals('completed', $reversal->status);
        $this->assertEquals(5000.00, (float) $reversal->refunded_amount);

        // 5. Assert clawback adjustments respect HISTORICAL split, NOT new policy
        // Clawback records have negative amounts and status 'reversed'
        $clawbacks = BeneficiaryTransfer::where('receipt_id', $receipt->id)
            ->where('amount', '<', 0)
            ->get();

        $this->assertCount(3, $clawbacks, 'Clawback must be created for school, software owner, and cofounder based on historical allocation');

        $cbSchool = $clawbacks->firstWhere('beneficiary_type', 'school');
        $cbOwner = $clawbacks->firstWhere('beneficiary_type', 'software_owner');
        $cbCofounder = $clawbacks->firstWhere('beneficiary_type', 'cofounder');

        $this->assertNotNull($cbSchool);
        $this->assertNotNull($cbOwner);
        $this->assertNotNull($cbCofounder);

        // Ratio is 5000 / 10000 = 0.5
        $this->assertEquals(-4950.00, (float) $cbSchool->amount, 'School clawback must be exactly -₹4,950');
        $this->assertEquals(-25.00, (float) $cbOwner->amount, 'Software owner clawback must be exactly -₹25 (50% of historical ₹50)');
        $this->assertEquals(-25.00, (float) $cbCofounder->amount, 'Co-founder clawback must be exactly -₹25 (50% of historical ₹50), NOT zero');

        // Verify original positive records remain intact (GAAP audit preservation)
        $positiveTransfers = BeneficiaryTransfer::where('receipt_id', $receipt->id)
            ->where('amount', '>', 0)
            ->get();
        $this->assertCount(3, $positiveTransfers);
    }

    public function test_historical_split_preserved_when_policy_changes_from_cofounder_disabled_to_enabled()
    {
        $this->school->update(['razorpay_account_id' => 'acc_TEST_SCH_' . Str::random(6)]);

        // 1. Configure Co-Founder DISABLED (100% to Software Owner)
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => false,
            'cofounder_razorpay_account_id' => null,
        ]);

        // 2. Capture ₹10,000 online payment
        $order = GatewayPaymentService::createOrder($this->paymentRecord, 10000.00, 'mock');
        $reconcile = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_HIST_NO_CF_' . Str::random(6), 'mock_valid_signature', 'mock');
        $this->assertEquals('success', $reconcile['status']);

        $receipt = Receipt::withoutGlobalScopes()->where('pr_id', $this->paymentRecord->id)->where('status', 'issued')->latest()->first();
        $this->assertNotNull($receipt);

        $initialTransfers = BeneficiaryTransfer::where('receipt_id', $receipt->id)->get();
        $this->assertCount(2, $initialTransfers); // Only school and software owner

        $initSchool = $initialTransfers->firstWhere('beneficiary_type', 'school');
        $initOwner = $initialTransfers->firstWhere('beneficiary_type', 'software_owner');
        $this->assertEquals(9900.00, (float) $initSchool->amount);
        $this->assertEquals(100.00, (float) $initOwner->amount);

        // 3. Change policy AFTER payment: Enable co-founder (50/50 split)
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => true,
            'cofounder_name' => 'Alex CoFounder',
            'cofounder_email' => 'alex@example.com',
            'cofounder_razorpay_account_id' => 'acc_CF_NEW_ACCOUNT',
        ]);

        // 4. Process FULL refund of ₹10,000
        $reversal = $this->reversalService->processReversal(
            $receipt->fresh(),
            $this->owner,
            'Full cancellation',
            'full_refund'
        );

        $this->assertEquals('completed', $reversal->status);
        $this->assertEquals(10000.00, (float) $reversal->refunded_amount);

        // 5. Assert clawback adjustments: ONLY school and software owner clawed back, ZERO for co-founder
        $clawbacks = BeneficiaryTransfer::where('receipt_id', $receipt->id)
            ->where('amount', '<', 0)
            ->get();

        $this->assertCount(2, $clawbacks, 'Only beneficiaries who received funds originally must be clawed back');

        $cbSchool = $clawbacks->firstWhere('beneficiary_type', 'school');
        $cbOwner = $clawbacks->firstWhere('beneficiary_type', 'software_owner');
        $cbCofounder = $clawbacks->firstWhere('beneficiary_type', 'cofounder');

        $this->assertEquals(-9900.00, (float) $cbSchool->amount);
        $this->assertEquals(-100.00, (float) $cbOwner->amount, 'Software owner clawed back full -₹100 (100% of historical ₹100)');
        $this->assertNull($cbCofounder, 'Co-founder must NOT have clawback because they received 0 originally');
    }

    public function test_reversal_guards_reject_zero_negative_and_excessive_refunds()
    {
        $receipt = Receipt::create([
            'school_id' => $this->school->id,
            'pr_id' => $this->paymentRecord->id,
            'amt_paid' => 5000.00,
            'balance' => 0.00,
            'year' => '2026-2027',
            'payment_method' => 'cash',
            'receipt_no' => 'REC-GUARDS-' . Str::random(4),
            'status' => 'issued',
        ]);

        // Test 1: Zero amount refund throws InvalidArgumentException
        try {
            $this->reversalService->processReversal($receipt, $this->owner, 'Zero test', 'partial_refund', 0.00);
            $this->fail('Expected InvalidArgumentException for zero refund amount');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('greater than zero', $e->getMessage());
        }

        // Test 2: Negative amount refund throws InvalidArgumentException
        try {
            $this->reversalService->processReversal($receipt, $this->owner, 'Negative test', 'partial_refund', -500.00);
            $this->fail('Expected InvalidArgumentException for negative refund amount');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('greater than zero', $e->getMessage());
        }

        // Test 3: Excessive amount refund throws DomainException
        try {
            $this->reversalService->processReversal($receipt, $this->owner, 'Excess test', 'partial_refund', 5001.00);
            $this->fail('Expected DomainException for exceeding refundable balance');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('exceeds remaining refundable balance', $e->getMessage());
        }

        // Test 4: Valid full refund succeeds and locks receipt
        $rev = $this->reversalService->processReversal($receipt, $this->owner, 'Full test', 'full_refund');
        $this->assertEquals('completed', $rev->status);
        $this->assertEquals(1, $receipt->fresh()->is_locked);
        $this->assertEquals('reversed', $receipt->fresh()->status);

        // Test 5: Re-reversing a fully reversed receipt throws DomainException
        try {
            $this->reversalService->processReversal($receipt->fresh(), $this->owner, 'Repeated test', 'full_refund');
            $this->fail('Expected DomainException for already fully reversed receipt');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('already been fully reversed', $e->getMessage());
        }
    }
}
