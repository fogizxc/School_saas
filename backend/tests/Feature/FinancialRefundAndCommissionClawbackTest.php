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
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\FinancialReversalService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\Fees\ParentContactResolutionService;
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

        $inst = $pub->instalments()->first();
        $pubService = new BursarFeePublishingService(new ParentContactResolutionService());
        $res = $pubService->publishTerm($inst, $this->accountant->id);

        $this->assertTrue($res['ok']);

        // Assert ZERO offline commissions were created simply by generating fee demand
        $commissionCount = OfflineFeeCommission::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->count();
        $this->assertEquals(0, $commissionCount);

        // Assert ZERO beneficiary transfers were created
        $transferCount = BeneficiaryTransfer::count();
        $this->assertEquals(0, $transferCount);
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
}
