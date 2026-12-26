<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Services\GatewayPaymentService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class RazorpayRouteMarketplaceSplitTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $softwareOwner;
    protected User $schoolOwnerA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup School A
        $this->schoolA = School::create([
            'name' => 'Greenwood International School',
            'slug' => 'greenwood-int-' . uniqid(),
            'current_session' => '2026-2027',
            'razorpay_account_id' => 'acc_Greenwood_8819',
            'bank_name' => 'HDFC Bank',
            'bank_account_number' => '50100492817281',
            'bank_ifsc_code' => 'HDFC0001234',
            'bank_account_name' => 'Greenwood Educational Trust',
            'payment_payout_enabled' => true,
        ]);

        // 2. Setup School B
        $this->schoolB = School::create([
            'name' => 'Oakridge Academy',
            'slug' => 'oakridge-acad-' . uniqid(),
            'current_session' => '2026-2027',
            'razorpay_account_id' => 'acc_Oakridge_9921',
            'bank_name' => 'State Bank of India',
            'bank_account_number' => '201928371928',
            'bank_ifsc_code' => 'SBIN0004567',
            'bank_account_name' => 'Oakridge Society',
            'payment_payout_enabled' => true,
        ]);

        // 3. Setup Software Owner
        $this->softwareOwner = User::create([
            'name' => 'Master Platform Owner',
            'email' => 'owner_' . uniqid() . '@lumoracluster.com',
            'password' => bcrypt('password123'),
            'user_type' => 'super_admin',
            'school_id' => null,
        ]);

        // 4. Setup School Owner A
        $this->schoolOwnerA = User::create([
            'name' => 'Greenwood Chairman',
            'email' => 'chairman_' . uniqid() . '@greenwood.edu',
            'password' => bcrypt('password123'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolA->id,
        ]);
    }

    /** @test */
    public function test_it_calculates_full_one_percent_to_software_owner_when_no_cofounder_is_present()
    {
        // Ensure no cofounder is active
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => false,
            'cofounder_razorpay_account_id' => null,
        ]);

        $amount = 10000.00; // ₹10,000 fee
        $splits = GatewayPaymentService::calculateSplits($amount, $this->schoolA);

        // Assert 1% platform fee goes full to software owner
        $this->assertEquals(100.00, $splits['platform_fee'], "Total platform fee must be 1% (₹100)");
        $this->assertEquals(100.00, $splits['software_owner_fee'], "Software Owner gets full 1% (₹100)");
        $this->assertEquals(0.00, $splits['cofounder_fee'], "Co-founder gets 0%");

        // Assert 99% goes to school
        $this->assertEquals(9900.00, $splits['school_amount'], "School gets 99% (₹9,900)");
        $this->assertEquals('acc_Greenwood_8819', $splits['school_razorpay_account_id']);

        // Assert Razorpay Route transfer payload
        $this->assertCount(1, $splits['transfers'], "Exactly 1 transfer to School A");
        $schoolTransfer = $splits['transfers'][0];
        $this->assertEquals('acc_Greenwood_8819', $schoolTransfer['account']);
        $this->assertEquals(990000, $schoolTransfer['amount'], "990000 paise (₹9,900)");
        $this->assertEquals('account', $schoolTransfer['fees_bearer'], "CRITICAL: Gateway fee must be borne by School account!");
    }

    /** @test */
    public function test_it_splits_platform_commission_fifty_fifty_when_cofounder_is_configured()
    {
        // Software Owner configures Co-Founder
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => true,
            'cofounder_name' => 'Alex Rivera',
            'cofounder_email' => 'alex.cofounder@lumoracluster.com',
            'cofounder_razorpay_account_id' => 'acc_Cofounder_7711',
        ]);

        $amount = 10000.00; // ₹10,000 fee
        $splits = GatewayPaymentService::calculateSplits($amount, $this->schoolA);

        // Total 1% = ₹100, split 50/50 -> ₹50 (0.5%) each!
        $this->assertEquals(100.00, $splits['platform_fee'], "Total platform fee remains 1% (₹100)");
        $this->assertEquals(50.00, $splits['software_owner_fee'], "Software Owner gets 0.5% (₹50)");
        $this->assertEquals(50.00, $splits['cofounder_fee'], "Co-Founder gets 0.5% (₹50)");

        // School gets 99% intact (₹9,900)
        $this->assertEquals(9900.00, $splits['school_amount']);
        $this->assertEquals('acc_Greenwood_8819', $splits['school_razorpay_account_id']);

        // Assert Razorpay Route transfers array has 2 transfers: 1 to School, 1 to Co-Founder
        $this->assertCount(2, $splits['transfers']);

        $schoolTransfer = $splits['transfers'][0];
        $this->assertEquals('acc_Greenwood_8819', $schoolTransfer['account']);
        $this->assertEquals(990000, $schoolTransfer['amount']);
        $this->assertEquals('account', $schoolTransfer['fees_bearer'], "School bears gateway fees!");

        $cofounderTransfer = $splits['transfers'][1];
        $this->assertEquals('acc_Cofounder_7711', $cofounderTransfer['account']);
        $this->assertEquals(5000, $cofounderTransfer['amount'], "5000 paise = ₹50 (0.5%)");
    }

    /** @test */
    public function test_it_guarantees_strict_multi_school_routing_isolation()
    {
        // Calculate for School A
        $splitsA = GatewayPaymentService::calculateSplits(5000.00, $this->schoolA);
        $this->assertEquals('acc_Greenwood_8819', $splitsA['school_razorpay_account_id']);
        $this->assertEquals('acc_Greenwood_8819', $splitsA['transfers'][0]['account']);

        // Calculate for School B
        $splitsB = GatewayPaymentService::calculateSplits(5000.00, $this->schoolB);
        $this->assertEquals('acc_Oakridge_9921', $splitsB['school_razorpay_account_id']);
        $this->assertEquals('acc_Oakridge_9921', $splitsB['transfers'][0]['account']);

        // Assert cross-wiring is impossible
        $this->assertNotEquals($splitsA['transfers'][0]['account'], $splitsB['transfers'][0]['account']);
    }

    /** @test */
    public function test_it_creates_gateway_order_and_reconciles_with_split_accounting_records()
    {
        // 1. Setup a MyClass (required by Payment FK) in School A
        $classType = ClassType::firstOrCreate(['name' => 'Primary', 'code' => 'PRM']);
        $myClass = MyClass::firstOrCreate(['name' => 'Class Split ' . Str::random(4), 'class_type_id' => $classType->id]);

        // 2. Setup Payment and PaymentRecord
        $payment = Payment::create([
            'title' => 'Annual Term 1 Tuition',
            'amount' => 10000,
            'my_class_id' => $myClass->id,
            'school_id' => $this->schoolA->id,
            'ref_no' => 'PAY-TEST-' . uniqid(),
            'year' => '2026-2027',
        ]);

        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->schoolOwnerA->id,
            'ref_no' => 'PR-TEST-' . uniqid(),
            'amt_paid' => 0,
            'balance' => 10000,
            'paid' => 0,
            'year' => '2026-2027',
            'school_id' => $this->schoolA->id,
        ]);

        // Active Co-founder
        GatewayPaymentService::saveMasterConfig([
            'has_cofounder' => true,
            'cofounder_name' => 'Alex Rivera',
            'cofounder_email' => 'alex@example.com',
            'cofounder_razorpay_account_id' => 'acc_Cofounder_7711',
        ]);

        // 2. Create Order
        $order = GatewayPaymentService::createOrder($pr, 10000, 'mock');

        $this->assertEquals(100.00, $order->platform_fee);
        $this->assertEquals(50.00, $order->software_owner_fee);
        $this->assertEquals(50.00, $order->cofounder_fee);
        $this->assertEquals(9900.00, $order->school_amount);
        $this->assertEquals('acc_Greenwood_8819', $order->school_razorpay_account_id);
        $this->assertEquals('acc_Cofounder_7711', $order->cofounder_razorpay_account_id);
        $this->assertEquals('account', $order->gateway_fee_bearer);

        // 3. Reconcile Order
        $result = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_mock_12345', 'mock_valid_signature', 'mock');
        $this->assertEquals('success', $result['status']);

        // Assert receipt created with split details in notes
        $receipt = Receipt::withoutGlobalScope(\App\Scopes\SchoolScope::class)->where('transaction_reference', 'pay_mock_12345')->first();
        $this->assertNotNull($receipt);
        $this->assertStringContainsString('Razorpay Route Transfer: ₹9900 to School (acc_Greenwood_8819)', $receipt->notes);
        $this->assertStringContainsString('Owner: ₹50, Co-Founder: ₹50', $receipt->notes);
    }

    /** @test */
    public function test_school_owner_can_update_their_own_banking_credentials_only()
    {
        $this->actingAs($this->schoolOwnerA);

        $response = $this->post(route('owner.payment_settings.update'), [
            'bank_name' => 'Kotak Mahindra Bank',
            'bank_account_number' => '998877665544',
            'bank_ifsc_code' => 'KKBK0001234',
            'bank_account_name' => 'Greenwood Trust Official',
            'razorpay_account_id' => 'acc_Greenwood_Updated_99',
        ]);

        $response->assertSessionHas('flash_success');

        $this->schoolA->refresh();
        $this->assertEquals('Kotak Mahindra Bank', $this->schoolA->bank_name);
        $this->assertEquals('acc_Greenwood_Updated_99', $this->schoolA->razorpay_account_id);
        $this->assertTrue($this->schoolA->payment_payout_enabled);
    }

    /** @test */
    public function test_school_owner_can_save_bank_details_with_auto_provisioned_linked_account_when_no_id_provided()
    {
        $schoolOwnerB = User::create([
            'name' => 'Oakridge Chairman',
            'email' => 'chairman_' . uniqid() . '@oakridge.edu',
            'password' => bcrypt('password123'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolB->id,
        ]);
        $this->actingAs($schoolOwnerB);

        // School B starts with empty razorpay_account_id
        $this->schoolB->update(['razorpay_account_id' => null]);

        $response = $this->post(route('owner.payment_settings.update'), [
            'bank_name' => 'HDFC Bank',
            'bank_account_number' => '50100987654321',
            'bank_ifsc_code' => 'HDFC0001234',
            'bank_account_name' => 'Oakridge Society Trust',
            'payout_email' => 'finance@oakridge.edu.in',
            'payout_phone' => '9876543210',
            'business_type' => 'educational_institutions',
            // razorpay_account_id omitted completely (Option B Zero-Touch)
        ]);

        $response->assertSessionHas('flash_success');

        $this->schoolB->refresh();
        $this->assertEquals('HDFC Bank', $this->schoolB->bank_name);
        $this->assertTrue($this->schoolB->payment_payout_enabled);
        $this->assertNotEmpty($this->schoolB->razorpay_account_id);
        $this->assertStringStartsWith('acc_', $this->schoolB->razorpay_account_id);
        $this->assertEquals('finance@oakridge.edu.in', $this->schoolB->settings['payout_email']);
        $this->assertEquals('9876543210', $this->schoolB->settings['payout_phone']);
    }

    /** @test */
    public function test_school_can_immediately_receive_online_split_payments_the_next_second_after_saving_payment_settings()
    {
        $schoolOwner = User::create([
            'name' => 'Oakridge Managing Director',
            'email' => 'md_' . uniqid() . '@oakridge.edu',
            'password' => bcrypt('password123'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolB->id,
        ]);
        $this->actingAs($schoolOwner);

        // School B starts unconfigured
        $this->schoolB->update(['razorpay_account_id' => null, 'payment_payout_enabled' => false]);

        // 1. School Owner clicks Save on payment settings
        $response = $this->post(route('owner.payment_settings.update'), [
            'bank_name' => 'State Bank of India',
            'bank_account_number' => '301928374650',
            'bank_ifsc_code' => 'SBIN0001234',
            'bank_account_name' => 'Oakridge Educational Trust',
            'payout_email' => 'director@oakridge.edu.in',
            'payout_phone' => '9811223344',
            'business_type' => 'educational_institutions',
        ]);

        $response->assertSessionHas('flash_success');
        $this->schoolB->refresh();
        $this->assertNotEmpty($this->schoolB->razorpay_account_id);
        $provisionedAccountId = $this->schoolB->razorpay_account_id;

        // 2. The NEXT SECOND: Student Fee is paid online
        $student = User::create([
            'name' => 'Kavya Patel',
            'email' => 'kavya_' . uniqid() . '@student.edu',
            'password' => bcrypt('password123'),
            'user_type' => 'student',
            'school_id' => $this->schoolB->id,
        ]);

        $payment = \App\Models\Payment::create([
            'title' => 'Term 1 Tuition Fee',
            'amount' => 20000.00,
            'school_id' => $this->schoolB->id,
            'session_id' => 1,
            'term' => 1,
            'year' => '2026-2027',
        ]);

        $pr = \App\Models\PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'school_id' => $this->schoolB->id,
            'amt_paid' => 0,
            'balance' => 20000.00,
            'total_payable' => 20000.00,
            'paid' => 0,
            'status' => 'unpaid',
            'year' => '2026-2027',
        ]);

        // Create Gateway Order - must immediately read the fresh provisioned route account
        $order = GatewayPaymentService::createOrder($pr, 20000.00, 'mock');
        $this->assertEquals($provisionedAccountId, $order->school_razorpay_account_id);
        $this->assertEquals(19800.00, (float) $order->school_amount); // 99%
        $this->assertEquals(200.00, (float) $order->platform_fee);    // 1%

        // Reconcile payment
        $reconcileResult = GatewayPaymentService::verifyAndReconcile($order->order_id, 'pay_mock_' . uniqid(), 'mock_valid_signature', 'mock');
        $this->assertEquals('success', $reconcileResult['status']);

        // Assert school received beneficiary transfer with 99%
        $schoolTransfer = \App\Models\BeneficiaryTransfer::where('gateway_order_id', $order->order_id)
            ->where('beneficiary_type', 'school')
            ->first();
        $this->assertNotNull($schoolTransfer);
        $this->assertEquals(19800.00, (float) $schoolTransfer->amount);
        $this->assertEquals($provisionedAccountId, $schoolTransfer->destination_account_id);

        // Assert student fee record cleared
        $pr->refresh();
        $this->assertEquals(20000.00, (float) $pr->amt_paid);
        $this->assertEquals(0.00, (float) $pr->balance);
        $this->assertEquals(1, $pr->paid);
    }

    /** @test */
    public function test_it_blocks_path_traversal_attempts_in_document_storage()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Directory traversal detected');

        \App\Services\DocumentStorageService::putPdf('../../etc/passwd', 'dummy content');
    }

    /** @test */
    public function test_it_sanitizes_crlf_header_injection_in_download_filename()
    {
        \Illuminate\Support\Facades\Storage::fake('documents');

        $maliciousFilename = "Safe_Report\r\nX-Injected-Header: true\nSet-Cookie: evil=1.pdf";
        $response = \App\Services\DocumentStorageService::serveOrGenerate(
            'schools/1/test_crlf.pdf',
            $maliciousFilename,
            function () {
                return "%PDF-1.4 test";
            }
        );

        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        $this->assertStringNotContainsString(":", $disposition);
    }

    /** @test */
    public function test_it_blocks_unassigned_user_from_updating_school_payment_settings()
    {
        $unassignedUser = User::create([
            'name' => 'Rogue User',
            'email' => 'rogue_' . uniqid() . '@external.com',
            'password' => bcrypt('password123'),
            'user_type' => 'school_owner',
            'school_id' => null, // No school assigned!
        ]);

        $this->actingAs($unassignedUser);

        $response = $this->post(route('owner.payment_settings.update'), [
            'bank_name' => 'Malicious Bank',
            'bank_account_number' => '1122334455',
            'bank_ifsc_code' => 'HDFC0001234',
            'bank_account_name' => 'Rogue Attacker',
            'razorpay_account_id' => 'acc_Rogue_0000',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_it_rejects_invalid_indian_ifsc_code_formats()
    {
        $this->actingAs($this->schoolOwnerA);

        $response = $this->post(route('owner.payment_settings.update'), [
            'bank_name' => 'Kotak Mahindra Bank',
            'bank_account_number' => '998877665544',
            'bank_ifsc_code' => 'INVALID_IFSC_123', // Invalid format!
            'bank_account_name' => 'Greenwood Trust Official',
            'razorpay_account_id' => 'acc_Greenwood_Updated_99',
        ]);

        $response->assertSessionHasErrors('bank_ifsc_code');
    }

    /** @test */
    public function test_razorpay_webhook_ingests_transfer_processed_event_and_updates_settlement_lifecycle()
    {
        $uniqueTransferId = 'trf_webhook_' . uniqid();
        $transfer = \App\Models\BeneficiaryTransfer::create([
            'gateway_order_id'       => 'order_webhook_' . uniqid(),
            'beneficiary_type'       => 'school',
            'amount'                 => 49500.00,
            'currency'               => 'INR',
            'status'                 => 'transferred',
            'destination_account_id' => $this->schoolA->razorpay_account_id,
            'gateway_transfer_id'    => $uniqueTransferId,
        ]);

        $payload = [
            'event' => 'transfer.processed',
            'payload' => [
                'transfer' => [
                    'entity' => [
                        'id'                      => $uniqueTransferId,
                        'recipient'               => $this->schoolA->razorpay_account_id,
                        'amount'                  => 4950000,
                        'currency'                => 'INR',
                        'settlement_status'       => 'settled',
                        'recipient_settlement_id' => 'setl_test_' . uniqid(),
                        'utr'                     => 'CMS' . rand(10000000, 99999999),
                    ],
                ],
            ],
        ];

        $masterConfig = GatewayPaymentService::getMasterConfig();
        $secret = $masterConfig['webhook_secret'] ?: 'test_whsec';
        $rawJson = json_encode($payload);
        $sig = hash_hmac('sha256', $rawJson, $secret);

        $response = $this->call(
            'POST',
            route('gateway.webhook', ['gateway' => 'razorpay']),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig],
            $rawJson
        );

        $response->assertStatus(200);

        $transfer->refresh();
        $this->assertEquals('settled', $transfer->status);
        $this->assertNotNull($transfer->settled_at);
    }

    /** @test */
    public function test_razorpay_webhook_ingests_settlement_processed_event_and_updates_direct_bank_deposit()
    {
        $transfer = \App\Models\BeneficiaryTransfer::create([
            'gateway_order_id'       => 'order_webhook_' . uniqid(),
            'beneficiary_type'       => 'school',
            'amount'                 => 49500.00,
            'currency'               => 'INR',
            'status'                 => 'transferred',
            'destination_account_id' => $this->schoolA->razorpay_account_id,
            'gateway_transfer_id'    => 'trf_webhook_' . uniqid(),
        ]);

        $payload = [
            'event' => 'settlement.processed',
            'payload' => [
                'settlement' => [
                    'entity' => [
                        'id'         => 'setl_rbi_deposit_' . uniqid(),
                        'account_id' => $this->schoolA->razorpay_account_id,
                        'amount'     => 4950000,
                        'status'     => 'processed',
                        'utr'        => 'RBINEFT' . rand(10000, 99999),
                    ],
                ],
            ],
        ];

        $masterConfig = GatewayPaymentService::getMasterConfig();
        $secret = $masterConfig['webhook_secret'] ?: 'test_whsec';
        $rawJson = json_encode($payload);
        $sig = hash_hmac('sha256', $rawJson, $secret);

        $response = $this->call(
            'POST',
            route('gateway.webhook', ['gateway' => 'razorpay']),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig],
            $rawJson
        );

        $response->assertStatus(200);

        $transfer->refresh();
        $this->assertEquals('settled', $transfer->status);
    }

    /** @test */
    public function test_razorpay_api_webhook_processes_payout_events()
    {
        $transfer = \App\Models\BeneficiaryTransfer::create([
            'gateway_order_id'       => 'order_webhook_test_3',
            'beneficiary_type'       => 'school',
            'amount'                 => 19800.00,
            'currency'               => 'INR',
            'status'                 => 'transferred',
            'destination_account_id' => $this->schoolA->razorpay_account_id,
            'gateway_transfer_id'    => 'trf_webhook_3322',
        ]);

        $payload = [
            'event' => 'payout.processed',
            'payload' => [
                'payout' => [
                    'entity' => [
                        'id'         => 'pout_rbi_9988',
                        'recipient'  => $this->schoolA->razorpay_account_id,
                        'amount'     => 1980000,
                        'status'     => 'processed',
                        'utr'        => 'CMSPOUT9988',
                    ],
                ],
            ],
        ];

        $masterConfig = GatewayPaymentService::getMasterConfig();
        $secret = $masterConfig['webhook_secret'] ?? 'whsec_test_secret_123';
        GatewayPaymentService::saveMasterConfig(array_merge($masterConfig, ['webhook_secret' => $secret]));

        $rawJson = json_encode($payload);
        $signature = hash_hmac('sha256', $rawJson, $secret);

        $response = $this->call(
            'POST',
            '/api/v1/payments/webhook/razorpay',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            ],
            $rawJson
        );

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);

        $transfer->refresh();
        $this->assertEquals('settled', $transfer->status);
    }
}
