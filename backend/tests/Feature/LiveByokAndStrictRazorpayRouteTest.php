<?php

namespace Tests\Feature;

use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\WhatsAppNotification;
use App\Services\GatewayPaymentService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class LiveByokAndStrictRazorpayRouteTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $softwareOwner;
    protected User $schoolOwner;
    protected User $accountManager;
    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'                    => 'St. Jude Public School',
            'code'                    => 'SJPS',
            'email'                   => 'principal@stjude.edu.in',
            'phone'                   => '9876543210',
            'address'                 => '14 Cathedral Road',
            'city'                    => 'Bengaluru',
            'state'                   => 'Karnataka',
            'postal_code'             => '560001',
            'status'                  => 'active',
            'subscription_plan'       => 'enterprise',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
        ]);

        $this->softwareOwner = User::create([
            'name'      => 'Platform Founder',
            'email'     => 'founder_' . uniqid() . '@lumora.io',
            'password'  => bcrypt('StrongPass#2026'),
            'user_type' => 'software_owner',
            'api_token' => hash('sha256', 'sw-token-' . uniqid()),
        ]);

        $this->schoolOwner = User::create([
            'name'      => 'School Chairman',
            'email'     => 'owner_' . uniqid() . '@stjude.edu.in',
            'phone'     => '9811122233',
            'password'  => bcrypt('StrongPass#2026'),
            'user_type' => 'school_owner',
            'school_id' => $this->school->id,
            'api_token' => hash('sha256', 'owner-token-' . uniqid()),
        ]);

        $this->accountManager = User::create([
            'name'      => 'Accounts Desk Officer',
            'email'     => 'accmgr_' . uniqid() . '@stjude.edu.in',
            'password'  => bcrypt('StrongPass#2026'),
            'user_type' => 'account_manager',
            'school_id' => $this->school->id,
        ]);

        $this->student = User::create([
            'name'      => 'Aarav Nair',
            'email'     => 'aarav_' . uniqid() . '@stjude.edu.in',
            'phone'     => '9822233344',
            'password'  => bcrypt('StrongPass#2026'),
            'user_type' => 'student',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_software_owner_master_razorpay_keys_are_verified_live_and_reject_invalid_keys(): void
    {
        Config::set('services.razorpay.live_api_in_tests', true);

        Http::fake([
            'https://api.razorpay.com/v1/orders*' => Http::sequence()
                ->push(['error' => ['description' => 'Authentication failed']], 401)
                ->push(['entity' => 'collection', 'count' => 0, 'items' => []], 200),
        ]);

        // 1. Bad Master Key Secret is rejected immediately
        $badRes = $this->actingAs($this->softwareOwner, 'api')
            ->postJson('/api/v1/platform/payment-settings', [
                'razorpay_key_id'     => 'rzp_live_FakeKey999',
                'razorpay_key_secret' => 'wrong_secret_000',
            ]);
        $badRes->assertStatus(422)
            ->assertJson(['ok' => false]);

        // 2. Valid Live/Real Test Master Key saves & activates immediately
        $goodRes = $this->actingAs($this->softwareOwner, 'api')
            ->postJson('/api/v1/platform/payment-settings', [
                'razorpay_key_id'     => 'rzp_live_RealMasterKey123',
                'razorpay_key_secret' => 'real_master_secret_xyz',
                'has_cofounder'       => false,
            ]);
        $goodRes->assertStatus(200)->assertJson(['ok' => true]);

        $config = GatewayPaymentService::getMasterConfig();
        $this->assertEquals('rzp_live_RealMasterKey123', $config['key_id']);
        $this->assertEquals('real_master_secret_xyz', $config['key_secret']);
        $this->assertTrue(GatewayPaymentService::hasRealRazorpayKeys($config));
    }

    public function test_school_bank_onboarding_creates_real_razorpay_route_v2_account_and_accepts_payment_next_second(): void
    {
        Config::set('services.razorpay.live_api_in_tests', true);

        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'         => 'rzp_live_Master888',
            'razorpay_key_secret'     => 'master_secret_888',
            'razorpay_webhook_secret' => 'whsec_888',
            'has_cofounder'           => false,
        ]);

        Http::fake([
            'https://api.razorpay.com/v2/accounts' => Http::response([
                'id'       => 'acc_LIVE_STJUDE_01',
                'status'   => 'created',
                'products' => [
                    ['id' => 'prd_ROUTE_STJUDE_01', 'product_name' => 'route', 'activation_status' => 'activated'],
                ],
            ], 200),
            'https://api.razorpay.com/v2/accounts/acc_LIVE_STJUDE_01/products/prd_ROUTE_STJUDE_01' => Http::response([
                'id'                => 'prd_ROUTE_STJUDE_01',
                'activation_status' => 'activated',
            ], 200),
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id'     => 'order_LIVE_RZP_99001',
                'amount' => 1000000,
                'status' => 'created',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_LIVE_RZP_777' => Http::response([
                'id'       => 'pay_LIVE_RZP_777',
                'order_id' => 'order_LIVE_RZP_99001',
                'status'   => 'captured',
                'amount'   => 1000000,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_LIVE_RZP_777/transfers' => Http::response([
                'entity' => 'collection',
                'items'  => [
                    ['id' => 'trf_LIVE_99PERCENT', 'recipient' => 'acc_LIVE_STJUDE_01', 'amount' => 990000],
                ],
            ], 200),
        ]);

        // Step 1: School enters bank details in frontend
        $bankRes = $this->actingAs($this->schoolOwner)->post(route('owner.payment_settings.update'), [
            'bank_name'           => 'HDFC Bank',
            'bank_account_number' => '50200012345678',
            'bank_ifsc_code'      => 'HDFC0000317',
            'bank_account_name'   => 'St Jude Educational Trust',
            'payout_email'        => 'trust@stjude.edu.in',
            'payout_phone'        => '9811122233',
            'business_type'       => 'educational_institutions',
            'bank_pan'            => 'AAATS1234F',
            'bank_street1'        => '14 Cathedral Road',
            'bank_city'           => 'Bengaluru',
            'bank_state'          => 'Karnataka',
            'bank_postal_code'    => '560001',
        ]);

        $bankRes->assertSessionHas('flash_success');

        $this->school->refresh();
        $this->assertEquals('acc_LIVE_STJUDE_01', $this->school->razorpay_account_id);
        $this->assertEquals('live_api', $this->school->settings['razorpay_provision_mode'] ?? null);
        $this->assertEquals('prd_ROUTE_STJUDE_01', $this->school->settings['razorpay_product_id'] ?? null);
        $this->assertTrue($this->school->payment_payout_enabled);

        Http::assertSent(function ($req) {
            if ($req->url() !== 'https://api.razorpay.com/v2/accounts') {
                return false;
            }
            $body = $req->data();
            return ($body['type'] ?? null) === 'route'
                && ($body['tnc_accepted'] ?? null) === true
                && ($body['business_type'] ?? null) === 'trust'
                && ($body['legal_info']['pan'] ?? null) === 'AAATS1234F'
                && ($body['settlement_accounts'][0]['bank_account']['account_number'] ?? null) === '50200012345678';
        });

        // Step 2: The VERY NEXT SECOND, Student/Parent opens checkout and pays
        $class = MyClass::create(['name' => 'Grade 9', 'class_type_id' => 1, 'school_id' => $this->school->id]);
        $payment = Payment::create([
            'title'       => 'Term 1 Fee',
            'amount'      => 10000,
            'my_class_id' => $class->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-LIVE-' . Str::random(5),
            'school_id'   => $this->school->id,
        ]);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no'     => 'PR-LIVE-' . Str::random(5),
            'amt_paid'   => 0,
            'balance'    => 10000,
            'paid'       => 0,
            'year'       => '2026-2027',
            'school_id'  => $this->school->id,
        ]);

        $checkoutRes = $this->actingAs($this->student)->get(route('gateway.checkout', $pr->id));
        $checkoutRes->assertStatus(200);
        $checkoutRes->assertSee('https://checkout.razorpay.com/v1/checkout.js', false);
        $checkoutRes->assertSee('order_LIVE_RZP_99001', false);

        Http::assertSent(function ($req) {
            if ($req->url() !== 'https://api.razorpay.com/v1/orders' || $req->method() !== 'POST') {
                return false;
            }
            $data = $req->data();
            $transfer = $data['transfers'][0] ?? [];
            return ($data['amount'] ?? null) === 1000000
                && ($transfer['account'] ?? null) === 'acc_LIVE_STJUDE_01'
                && ($transfer['amount'] ?? null) === 990000
                && !array_key_exists('fees_bearer', $transfer);
        });

        // Step 3: Callback verifies official HMAC SHA256 signature & reconciles transfer ID
        $sig = hash_hmac('sha256', 'order_LIVE_RZP_99001|pay_LIVE_RZP_777', 'master_secret_888');
        $cbRes = $this->actingAs($this->student)->post(route('gateway.callback'), [
            'order_id'   => 'order_LIVE_RZP_99001',
            'payment_id' => 'pay_LIVE_RZP_777',
            'signature'  => $sig,
            'gateway'    => 'razorpay',
        ]);
        $cbRes->assertRedirect();
        $cbRes->assertSessionHas('flash_success');

        $pr->refresh();
        $this->assertEquals(1, $pr->paid);
        $this->assertEquals(0, (float) $pr->balance);
        $this->assertDatabaseHas('beneficiary_transfers', [
            'gateway_order_id'       => 'order_LIVE_RZP_99001',
            'destination_account_id' => 'acc_LIVE_STJUDE_01',
            'gateway_transfer_id'    => 'trf_LIVE_99PERCENT',
            'amount'                 => 9900.00,
        ]);

        // Step 4: School updates Bank Account Number later -> automatically PATCHes Razorpay Route Product
        $updateBankRes = $this->actingAs($this->schoolOwner)->post(route('owner.payment_settings.update'), [
            'bank_name'           => 'ICICI Bank',
            'bank_account_number' => '000405009988',
            'bank_ifsc_code'      => 'ICIC0000004',
            'bank_account_name'   => 'St Jude Educational Trust',
            'payout_email'        => 'trust@stjude.edu.in',
            'payout_phone'        => '9811122233',
            'business_type'       => 'educational_institutions',
        ]);
        $updateBankRes->assertSessionHas('flash_success');
        Http::assertSent(function ($req) {
            return $req->method() === 'PATCH'
                && $req->url() === 'https://api.razorpay.com/v2/accounts/acc_LIVE_STJUDE_01/products/prd_ROUTE_STJUDE_01'
                && ($req->data()['settlements']['account_number'] ?? null) === '000405009988'
                && ($req->data()['settlements']['ifsc_code'] ?? null) === 'ICIC0000004';
        });
    }

    public function test_razorpay_route_fails_strictly_without_fake_account_when_api_rejects_bank_onboarding(): void
    {
        Config::set('services.razorpay.live_api_in_tests', true);

        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'     => 'rzp_live_Strict999',
            'razorpay_key_secret' => 'strict_secret_999',
        ]);

        Http::fake([
            'https://api.razorpay.com/v2/accounts' => Http::response([
                'error' => ['description' => 'The bank account number or IFSC code is invalid.'],
            ], 400),
        ]);

        $res = $this->actingAs($this->schoolOwner)->post(route('owner.payment_settings.update'), [
            'bank_name'           => 'Bad Bank',
            'bank_account_number' => '123456789',
            'bank_ifsc_code'      => 'HDFC0000317',
            'bank_account_name'   => 'Bad Account Name',
            'payout_email'        => 'accounts@stjude.edu.in',
            'payout_phone'        => '9811122233',
        ]);

        $res->assertSessionHas('flash_danger');
        $this->school->refresh();
        $this->assertEmpty($this->school->razorpay_account_id);
        $this->assertFalse((bool) $this->school->payment_payout_enabled);
    }

    public function test_whatsapp_byok_verifies_live_on_save_and_immediately_flushes_pending_notifications(): void
    {
        Config::set('services.meta_whatsapp.verify_on_save', true);

        // Pre-existing stuck notification created before BYOK keys were added
        $stuck = WhatsAppNotification::create([
            'school_id'       => $this->school->id,
            'user_id'         => $this->student->id,
            'recipient_phone' => '919822233344',
            'recipient_name'  => 'Guardian',
            'template_name'   => 'fee_receipt_issued',
            'message_body'    => 'Queued receipt waiting for school BYOK.',
            'status'          => 'pending_credentials',
            'attempts'        => 1,
        ]);

        Http::fake([
            'https://graph.facebook.com/v21.0/PHONE_STJUDE_01/messages' => Http::response([
                'messages' => [['id' => 'wamid.HBgLIVE_FLUSHED_001']],
            ], 200),
            'https://graph.facebook.com/v21.0/PHONE_STJUDE_01?*' => Http::sequence()
                ->push(['error' => ['message' => 'Error validating access token']], 401)
                ->push(['display_phone_number' => '+91 98111 22233', 'verified_name' => 'St. Jude School'], 200),
        ]);

        // 1. Invalid Meta Token is rejected cleanly before saving
        $failSave = $this->actingAs($this->schoolOwner, 'api')
            ->postJson('/api/v1/school-owner/whatsapp-settings', [
                'whatsapp_enabled'         => true,
                'whatsapp_phone_number_id' => 'PHONE_STJUDE_01',
                'whatsapp_access_token'    => 'BAD_TOKEN',
            ]);
        $failSave->assertStatus(422)->assertJson(['ok' => false]);

        // 2. Valid Meta Token saves AND immediately flushes stuck pending_credentials notification!
        $okSave = $this->actingAs($this->schoolOwner, 'api')
            ->postJson('/api/v1/school-owner/whatsapp-settings', [
                'whatsapp_enabled'         => true,
                'whatsapp_phone_number_id' => 'PHONE_STJUDE_01',
                'whatsapp_access_token'    => 'EAAG_VALID_STJUDE_TOKEN',
            ]);
        $okSave->assertStatus(200)
            ->assertJson(['ok' => true, 'data' => ['pending_flushed' => 1]]);

        $stuck->refresh();
        $this->assertEquals('sent', $stuck->status);
        $this->assertEquals('wamid.HBgLIVE_FLUSHED_001', $stuck->provider_message_id);
    }

    public function test_account_manager_smtp_and_whatsapp_byok_isolate_per_school_immediately(): void
    {
        $schoolB = School::create([
            'name'                    => 'Heritage Manor School',
            'code'                    => 'HMS',
            'status'                  => 'active',
            'subscription_plan'       => 'standard',
            'subscription_status'     => 'active',
            'subscription_expires_at' => now()->addYear(),
        ]);

        $this->school->update([
            'email_enabled'     => true,
            'smtp_provider'     => 'gmail',
            'smtp_email'        => 'office@stjude.edu.in',
            'smtp_app_password' => 'stjude-app-pass-16',
        ]);
        $schoolB->update([
            'email_enabled'     => true,
            'smtp_provider'     => 'zoho',
            'smtp_email'        => 'admin@heritagemanor.in',
            'smtp_app_password' => 'zoho-app-pass-16',
        ]);

        $smtpA = $this->school->fresh()->getResolvedSmtpSettings();
        $smtpB = $schoolB->fresh()->getResolvedSmtpSettings();

        $this->assertEquals('smtp.gmail.com', $smtpA['host']);
        $this->assertEquals('office@stjude.edu.in', $smtpA['username']);
        $this->assertEquals('stjude-app-pass-16', $smtpA['password']);

        $this->assertEquals('smtp.zoho.in', $smtpB['host']);
        $this->assertEquals('admin@heritagemanor.in', $smtpB['username']);
        $this->assertEquals('zoho-app-pass-16', $smtpB['password']);
    }

    public function test_order_creation_auto_provisions_real_route_account_when_bank_saved_before_master_keys(): void
    {
        Config::set('services.razorpay.live_api_in_tests', true);

        // School saved bank details earlier in sandbox mode before Master Razorpay keys were added
        $this->school->update([
            'bank_name'           => 'Axis Bank',
            'bank_account_number' => '918020012345678',
            'bank_ifsc_code'      => 'UTIB0000123',
            'bank_account_name'   => 'St Jude Educational Trust',
            'razorpay_account_id' => 'acc_SJPS_SANDBOX99',
            'payment_payout_enabled' => true,
            'settings'            => [
                'razorpay_provision_mode' => 'sandbox',
                'payout_email'            => 'accounts@stjude.edu.in',
                'payout_phone'            => '9811122233',
            ],
        ]);

        // Later, Software Owner adds real Master Razorpay keys
        GatewayPaymentService::saveMasterConfig([
            'razorpay_key_id'     => 'rzp_live_SelfHeal001',
            'razorpay_key_secret' => 'self_heal_secret_001',
        ]);

        Http::fake([
            'https://api.razorpay.com/v2/accounts' => Http::response([
                'id'       => 'acc_LIVE_AUTOHEAL_01',
                'status'   => 'created',
                'products' => [
                    ['id' => 'prd_AUTOHEAL_01', 'product_name' => 'route', 'activation_status' => 'activated'],
                ],
            ], 200),
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id'     => 'order_AUTOHEAL_001',
                'amount' => 500000,
                'status' => 'created',
            ], 200),
        ]);

        $class = MyClass::create(['name' => 'Grade 8', 'class_type_id' => 1, 'school_id' => $this->school->id]);
        $payment = Payment::create([
            'title'       => 'Annual Fee',
            'amount'      => 5000,
            'my_class_id' => $class->id,
            'year'        => '2026-2027',
            'ref_no'      => 'PAY-HEAL-' . Str::random(5),
            'school_id'   => $this->school->id,
        ]);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $this->student->id,
            'ref_no'     => 'PR-HEAL-' . Str::random(5),
            'amt_paid'   => 0,
            'balance'    => 5000,
            'paid'       => 0,
            'year'       => '2026-2027',
            'school_id'  => $this->school->id,
        ]);

        $order = GatewayPaymentService::createOrder($pr, 5000, 'razorpay');

        $this->school->refresh();
        $this->assertEquals('acc_LIVE_AUTOHEAL_01', $this->school->razorpay_account_id);
        $this->assertEquals('live_api', $this->school->settings['razorpay_provision_mode']);
        $this->assertEquals('order_AUTOHEAL_001', $order->order_id);
        $this->assertEquals('acc_LIVE_AUTOHEAL_01', $order->school_razorpay_account_id);
    }
}
