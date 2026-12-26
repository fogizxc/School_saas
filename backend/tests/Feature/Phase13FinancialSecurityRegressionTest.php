<?php

namespace Tests\Feature;

use App\Models\BeneficiaryTransfer;
use App\Models\ClassFeeStructure;
use App\Models\ClassFeeStructureItem;
use App\Models\ClassType;
use App\Models\FeeComponent;
use App\Models\GatewayOrder;
use App\Models\MyClass;
use App\Models\OfflineFeeCommission;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Scopes\SchoolScope;
use App\Services\Fees\FinancialReversalService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\GatewayPaymentService;
use App\Services\OfflinePaymentService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase13FinancialSecurityRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $ownerA;
    protected User $ownerB;
    protected User $accountantA;
    protected User $accountantB;
    protected User $studentA;
    protected User $studentB;
    protected StudentRecord $studentRecordA;
    protected PaymentRecord $prA;

    protected function setUp(): void
    {
        parent::setUp();

        $ct = ClassType::firstOrCreate(['code' => 'P13'], ['name' => 'Primary 13']);

        $this->schoolA = School::create([
            'name' => 'Alpha Public Academy',
            'slug' => 'alpha-pub-13',
            'code' => 'ALP13',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
            'razorpay_account_id' => 'acc_alpha_13',
            'bank_name' => 'HDFC Bank',
            'bank_account_number' => '123456789012',
            'bank_ifsc_code' => 'HDFC0001234',
            'bank_account_name' => 'Alpha Trust',
            'payment_payout_enabled' => true,
        ]);

        $this->schoolB = School::create([
            'name' => 'Beta Public Academy',
            'slug' => 'beta-pub-13',
            'code' => 'BET13',
            'status' => 'active',
            'subscription_plan' => 'starter',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
            'razorpay_account_id' => 'acc_beta_13',
        ]);

        $classA = MyClass::withoutGlobalScopes()->create([
            'name' => 'Class 5',
            'class_type_id' => $ct->id,
            'school_id' => $this->schoolA->id,
        ]);
        $secA = Section::withoutGlobalScopes()->create([
            'name' => 'A',
            'my_class_id' => $classA->id,
            'school_id' => $this->schoolA->id,
            'active' => 1,
        ]);

        $this->ownerA = $this->makeUser('ownerA', 'school_owner', $this->schoolA->id);
        $this->ownerB = $this->makeUser('ownerB', 'school_owner', $this->schoolB->id);
        $this->accountantA = $this->makeUser('accA', 'accountant', $this->schoolA->id);
        $this->accountantB = $this->makeUser('accB', 'accountant', $this->schoolB->id);
        $this->studentA = $this->makeUser('stuA', 'student', $this->schoolA->id);
        $this->studentB = $this->makeUser('stuB', 'student', $this->schoolB->id);

        $this->studentRecordA = StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentA->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $classA->id,
            'section_id' => $secA->id,
            'adm_no' => 'ALP-2026-001',
            'session' => '2026-2027',
        ]);

        $paymentA = Payment::withoutGlobalScopes()->create([
            'title' => 'Term 1 Tuition',
            'amount' => 5000,
            'ref_no' => 'PAY-ALP-01',
            'method' => 'cash',
            'year' => '2026-2027',
            'my_class_id' => $classA->id,
            'school_id' => $this->schoolA->id,
        ]);

        $this->prA = PaymentRecord::withoutGlobalScopes()->create([
            'student_id' => $this->studentA->id,
            'payment_id' => $paymentA->id,
            'school_id' => $this->schoolA->id,
            'amt_paid' => 0,
            'balance' => 5000,
            'paid' => false,
            'status' => 'pending',
            'year' => '2026-2027',
            'ref_no' => 'PR-ALP-01',
        ]);

        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id' => 'rzp_test_master_13',
            'razorpay_key_secret' => 'master_secret_13',
            'razorpay_webhook_secret' => 'whsec_test_13',
            'gateway_mdr_mode' => 'legacy_split',
        ]);
    }

    private function makeUser(string $prefix, string $role, ?int $schoolId): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix . '@lumora.test',
            'username' => $prefix . '_' . Str::lower(Str::random(4)),
            'user_type' => $role,
            'school_id' => $schoolId,
            'password' => Hash::make('Str0ngPass!#99'),
            'must_change_password' => false,
            'two_factor_enforced' => false,
            'code' => strtoupper(Str::random(8)),
            'api_token' => Str::random(60),
        ]);
    }

    public function test_empty_razorpay_secret_cannot_forge_payment_signature(): void
    {
        Setting::withoutGlobalScope(SchoolScope::class)
            ->whereNull('school_id')
            ->where('type', 'razorpay_key_secret')
            ->delete();
        config(['services.razorpay.key_secret' => '']);
        $this->app->detectEnvironment(fn () => 'production');

        $order = GatewayOrder::create([
            'school_id' => $this->schoolA->id,
            'payment_record_id' => $this->prA->id,
            'user_id' => $this->studentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_empty_secret_1',
            'amount' => 5000,
            'currency' => 'INR',
            'school_amount' => 4950,
            'platform_fee' => 50,
            'software_owner_fee' => 50,
            'school_razorpay_account_id' => 'acc_alpha_13',
            'status' => 'created',
        ]);

        $forgedSig = hash_hmac('sha256', 'order_empty_secret_1|pay_forged_1', '');
        $res = GatewayPaymentService::verifyAndReconcile('order_empty_secret_1', 'pay_forged_1', $forgedSig, 'razorpay');

        $this->assertSame('verification_failed', $res['status']);
        $this->assertNotSame('captured', $order->fresh()->status);
        $this->assertFalse((bool) $this->prA->fresh()->paid);
    }

    public function test_refund_webhook_does_not_crash_and_reverses_receipt_and_payment_record(): void
    {
        $order = GatewayOrder::create([
            'school_id' => $this->schoolA->id,
            'payment_record_id' => $this->prA->id,
            'user_id' => $this->studentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_ref_wh_1',
            'amount' => 5000,
            'currency' => 'INR',
            'school_amount' => 4950,
            'platform_fee' => 50,
            'software_owner_fee' => 50,
            'school_razorpay_account_id' => 'acc_alpha_13',
            'status' => 'created',
        ]);

        $sig = hash_hmac('sha256', 'order_ref_wh_1|pay_ref_wh_1', 'master_secret_13');
        $captured = GatewayPaymentService::verifyAndReconcile('order_ref_wh_1', 'pay_ref_wh_1', $sig, 'razorpay');
        $this->assertSame('success', $captured['status']);
        $this->assertTrue((bool) $this->prA->fresh()->paid);

        $payload = [
            'event' => 'refund.processed',
            'payload' => [
                'refund' => [
                    'entity' => [
                        'id' => 'rfnd_test_1',
                        'payment_id' => 'pay_ref_wh_1',
                        'amount' => 500000,
                        'status' => 'processed',
                    ],
                ],
            ],
        ];
        $rawBody = json_encode($payload);
        $whSig = hash_hmac('sha256', $rawBody, 'whsec_test_13');

        $res = $this->call(
            'POST',
            '/api/v1/payments/webhook/razorpay',
            [],
            [],
            [],
            [
                'HTTP_X-Razorpay-Signature' => $whSig,
                'HTTP_X-Razorpay-Event-Id' => 'evt_refund_p13_1',
                'CONTENT_TYPE' => 'application/json',
            ],
            $rawBody
        );

        $res->assertStatus(200);
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('reversed', Receipt::withoutGlobalScopes()->where('pr_id', $this->prA->id)->first()->status);
        $this->assertEquals(5000.0, (float) $this->prA->fresh()->balance);
        $this->assertFalse((bool) $this->prA->fresh()->paid);
    }

    public function test_settlement_webhook_stops_when_remaining_budget_reaches_zero(): void
    {
        $tr1 = BeneficiaryTransfer::create([
            'gateway_order_id' => 'order_set_1',
            'beneficiary_type' => 'school',
            'amount' => 1000,
            'currency' => 'INR',
            'status' => 'transferred',
            'destination_account_id' => 'acc_alpha_13',
            'gateway_transfer_id' => 'trf_1',
        ]);
        $tr2 = BeneficiaryTransfer::create([
            'gateway_order_id' => 'order_set_2',
            'beneficiary_type' => 'school',
            'amount' => 1000,
            'currency' => 'INR',
            'status' => 'transferred',
            'destination_account_id' => 'acc_alpha_13',
            'gateway_transfer_id' => 'trf_2',
        ]);

        $payload = [
            'event' => 'settlement.processed',
            'payload' => [
                'settlement' => [
                    'entity' => [
                        'id' => 'set_1',
                        'account_id' => 'acc_alpha_13',
                        'amount' => 100000, // ₹1000 covers tr1 only
                        'utr' => 'UTRSET123',
                    ],
                ],
            ],
        ];
        $rawBody = json_encode($payload);
        $whSig = hash_hmac('sha256', $rawBody, 'whsec_test_13');

        $this->call(
            'POST',
            '/api/v1/payments/webhook/razorpay',
            [],
            [],
            [],
            [
                'HTTP_X-Razorpay-Signature' => $whSig,
                'HTTP_X-Razorpay-Event-Id' => 'evt_set_p13_1',
                'CONTENT_TYPE' => 'application/json',
            ],
            $rawBody
        )->assertStatus(200);

        $this->assertSame('settled', $tr1->fresh()->status);
        $this->assertSame('transferred', $tr2->fresh()->status);
    }

    public function test_subscription_case_sensitivity_bypass_and_offline_commission_plan_corruption_fixed(): void
    {
        $calcRes = $this->postJson('/api/v1/subscriptions/calculate', [
            'plan' => 'Enterprise',
            'months' => 1,
        ]);
        $calcRes->assertStatus(200);
        $this->assertEquals(16999, $calcRes->json('data.monthly_rate'));

        $badPlan = $this->postJson('/api/v1/subscriptions/calculate', [
            'plan' => 'hacked_plan',
            'months' => 1,
        ]);
        $badPlan->assertStatus(422);

        $offInvoice = SubscriptionInvoice::create([
            'school_id' => $this->schoolA->id,
            'invoice_number' => 'INV-OFF-202612-ABCDE',
            'invoice_type' => 'offline_commission',
            'plan' => 'offline_commission',
            'amount' => 100,
            'currency' => 'INR',
            'status' => 'pending',
            'billing_period_start' => '2026-12-01',
            'billing_period_end' => '2026-12-31',
        ]);

        app(SubscriptionService::class)->markInvoicePaid($offInvoice, $this->ownerA);
        $this->assertSame('enterprise', $this->schoolA->fresh()->subscription_plan);
    }

    public function test_payment_api_download_receipt_returns_valid_receipt_metadata(): void
    {
        $receipt = Receipt::create([
            'receipt_no' => 'LUM-2026-REC-9901',
            'pr_id' => $this->prA->id,
            'year' => '2026-2027',
            'amt_paid' => 5000,
            'balance' => 0,
            'status' => 'issued',
            'payment_method' => 'cash',
            'transaction_reference' => 'CASH-9901',
            'school_id' => $this->schoolA->id,
        ]);
        $this->prA->update(['amt_paid' => 5000, 'balance' => 0, 'paid' => true, 'status' => 'paid']);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->studentA->api_token)
            ->getJson("/api/v1/payments/receipt/{$this->prA->id}");

        $res->assertStatus(200)
            ->assertJsonPath('data.receipt_id', $receipt->id)
            ->assertJsonPath('data.reference', $receipt->canonical_reference);
    }

    public function test_cross_tenant_order_callback_and_subscription_verify_and_commission_reconcile_blocked(): void
    {
        $orderA = GatewayOrder::create([
            'school_id' => $this->schoolA->id,
            'payment_record_id' => $this->prA->id,
            'user_id' => $this->studentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_tenant_a_1',
            'amount' => 5000,
            'currency' => 'INR',
            'school_amount' => 4950,
            'platform_fee' => 50,
            'software_owner_fee' => 50,
            'school_razorpay_account_id' => 'acc_alpha_13',
            'status' => 'created',
        ]);

        $this->actingAs($this->studentB)->post('/payments/callback', [
            'order_id' => 'order_tenant_a_1',
            'payment_id' => 'pay_x',
            'signature' => 'bad',
        ])->assertStatus(403);
        $this->assertSame('created', $orderA->fresh()->status);

        $subInvA = SubscriptionInvoice::create([
            'school_id' => $this->schoolA->id,
            'invoice_number' => 'INV-SUB-A1',
            'plan' => 'enterprise',
            'amount' => 16999,
            'currency' => 'INR',
            'status' => 'pending',
            'payment_method' => 'razorpay',
            'gateway_order_id' => 'order_sub_a_1',
            'billing_period_start' => now(),
            'billing_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($this->ownerB)->postJson('/owner/subscription/verify-payment', [
            'order_id' => 'order_sub_a_1',
            'payment_id' => 'pay_x',
            'signature' => 'bad',
        ])->assertStatus(403);
        $this->assertSame('pending', $subInvA->fresh()->status);

        $commInvA = SubscriptionInvoice::create([
            'school_id' => $this->schoolA->id,
            'invoice_number' => 'INV-OFF-A1',
            'invoice_type' => 'offline_commission',
            'plan' => 'offline_commission',
            'amount' => 500,
            'currency' => 'INR',
            'status' => 'payment_initiated',
            'gateway_order_id' => 'order_comm_a_1',
            'billing_period_start' => now()->startOfMonth(),
            'billing_period_end' => now()->endOfMonth(),
        ]);

        $this->actingAs($this->accountantB)->post('/accountant/platform-commission/reconcile', [
            'order_id' => 'order_comm_a_1',
            'payment_id' => 'pay_comm_x',
            'signature' => 'mock_signature',
        ])->assertStatus(403);
        $this->assertSame('payment_initiated', $commInvA->fresh()->status);
    }

    public function test_accountant_api_record_payment_rejects_settled_zero_balance_invoice(): void
    {
        $this->prA->update(['amt_paid' => 5000, 'balance' => 0, 'paid' => true, 'status' => 'paid']);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->accountantA->api_token)
            ->postJson('/api/v1/accountant/record-payment', [
                'payment_record_id' => $this->prA->id,
                'amount' => 1000,
                'method' => 'cash',
            ]);

        $res->assertStatus(422);
        $this->assertEquals(5000.0, (float) $this->prA->fresh()->amt_paid);
    }

    public function test_partial_reversal_plus_subsequent_verification_and_status_guards(): void
    {
        $rec1 = Receipt::create([
            'receipt_no' => 'LUM-2026-REC-PART1',
            'pr_id' => $this->prA->id,
            'year' => '2026-2027',
            'amt_paid' => 3000,
            'balance' => 2000,
            'status' => 'issued',
            'payment_method' => 'cash',
            'transaction_reference' => 'CASH-PART-1',
            'school_id' => $this->schoolA->id,
        ]);
        $this->prA->update(['amt_paid' => 3000, 'balance' => 2000, 'paid' => false, 'status' => 'partial']);

        app(FinancialReversalService::class)->processReversal($rec1, $this->ownerA, 'Overpayment correction', 'partial_refund', 1000);
        $this->assertSame('partially_reversed', $rec1->fresh()->status);
        $this->assertEquals(2000.0, (float) $this->prA->fresh()->amt_paid);

        $sub = OfflinePaymentService::submit($this->studentA, $this->prA->id, 1000, 'upi', 'UPI-PART-2');
        $this->assertTrue($sub['ok'], $sub['message'] ?? 'submit failed');

        $ver = OfflinePaymentService::verifyReceipt($this->accountantA, $sub['receipt']->id);
        $this->assertTrue($ver['ok']);
        $this->assertEquals(3000.0, (float) $this->prA->fresh()->amt_paid);
        $this->assertEquals(2000.0, (float) $this->prA->fresh()->balance);

        // Pending/rejected receipts cannot be reversed; rejected/reversed cannot be verified
        $pending = OfflinePaymentService::submit($this->studentA, $this->prA->id, 500, 'upi', 'UPI-REJ-1');
        $pendingRec = $pending['receipt'];

        try {
            app(FinancialReversalService::class)->processReversal($pendingRec, $this->ownerA, 'Invalid pending reversal');
            $this->fail('Expected DomainException reversing unverified receipt');
        } catch (DomainException $e) {
            $this->assertStringContainsString('issued', strtolower($e->getMessage()));
        }

        $pendingRec->update(['status' => 'rejected', 'rejection_reason' => 'Bad slip']);
        $rejVerify = OfflinePaymentService::verifyReceipt($this->accountantA, $pendingRec->id);
        $this->assertFalse($rejVerify['ok']);
        $this->assertSame(422, $rejVerify['status_code']);

        // Resubmitting previously rejected UTR reference succeeds instead of hitting DB unique constraint
        $resub = OfflinePaymentService::submit($this->studentA, $this->prA->id, 500, 'upi', 'UPI-REJ-1');
        $this->assertTrue($resub['ok']);
    }

    public function test_offline_billing_day31_carbon_safe_and_late_clawback_after_paid_invoice(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-31 10:00:00'));
        try {
            $svc = app(OfflineFeeBillingService::class);
            $accrual = $svc->getSchoolMonthlyAccrual($this->schoolA->id, '2026-02');
            $this->assertSame('2026-02', $accrual['billing_month']);

            $rec = Receipt::create([
                'receipt_no' => 'LUM-2026-REC-M1',
                'pr_id' => $this->prA->id,
                'year' => '2026-2027',
                'amt_paid' => 2000,
                'balance' => 3000,
                'status' => 'issued',
                'payment_method' => 'cash',
                'transaction_reference' => 'CASH-M1',
                'school_id' => $this->schoolA->id,
            ]);
            OfflineFeeCommission::withoutGlobalScopes()
                ->where('receipt_id', $rec->id)
                ->update(['billing_month' => '2026-02']);

            $inv = $svc->generateMonthlyInvoice($this->schoolA->id, '2026-02');
            $svc->settleCommissionInvoice($inv, 'upi', 'UTR-SETTLED-M1', $this->ownerA->id);

            // Reversal occurs after February invoice was paid
            app(FinancialReversalService::class)->processReversal($rec, $this->ownerA, 'Late clawback', 'full_refund', 2000);
            $clawbackRow = OfflineFeeCommission::withoutGlobalScopes()
                ->where('receipt_id', $rec->id)
                ->where('commission_amount', '<', 0)
                ->first();
            $this->assertNotNull($clawbackRow);

            // Subsequent invoice regeneration must not blindly mark negative clawback as paid under closed invoice
            $svc->generateMonthlyInvoice($this->schoolA->id, '2026-02');
            $this->assertNull($clawbackRow->fresh()->subscription_invoice_id);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_fee_challan_prior_arrears_and_tenant_isolation_on_null_school_and_non_numeric_id(): void
    {
        $nullSchoolStaff = $this->makeUser('nullStaff', 'accountant', null);
        $this->actingAs($nullSchoolStaff)->get('/fees/challan/' . $this->studentRecordA->id . '/1')->assertStatus(403);

        $this->actingAs($this->accountantA)->get('/fees/challan/not-an-id/1')->assertStatus(404);

        // Published class fee structure without current term PaymentRecords, while student has prior-year arrears
        $comp = FeeComponent::create([
            'school_id' => $this->schoolA->id,
            'name' => 'Tuition Fee',
            'code' => 'TUI',
            'category' => 'tuition',
        ]);
        $struct = ClassFeeStructure::create([
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->studentRecordA->my_class_id,
            'year' => '2026-2027',
            'status' => 'published',
        ]);
        ClassFeeStructureItem::create([
            'class_fee_structure_id' => $struct->id,
            'fee_component_id' => $comp->id,
            'term_1_amount' => 3000,
            'billing_type' => 'recurring_term',
            'is_included' => true,
        ]);

        // prA has year 2026-2027 without fee_structure_instalment_id -> prior arrear of 5000 must be included in grandTotal (3000 + 5000 = 8000)
        $res = $this->actingAs($this->studentA)->get('/fees/challan/' . $this->studentRecordA->id . '/1');
        $res->assertStatus(200);
        $res->assertViewHas('arrears', fn ($v) => abs((float) $v - 5000.0) < 0.01);
        $res->assertViewHas('grandTotal', fn ($v) => abs((float) $v - 8000.0) < 0.01);
    }
}
