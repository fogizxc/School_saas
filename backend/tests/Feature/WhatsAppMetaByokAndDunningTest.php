<?php

namespace Tests\Feature;

use App\Models\FeeAuditLog;
use App\Models\GatewayOrder;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\Services\WhatsAppNotificationService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppMetaByokAndDunningTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $ownerA;
    protected User $accountantA;
    protected User $studentA;
    protected User $parentA;
    protected StudentRecord $studentRecordA;
    protected Payment $feeA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup School A (With Meta BYOK configured)
        $this->schoolA = School::create([
            'name' => 'St. Xavier Academy North',
            'slug' => 'st-xavier-north-' . Str::random(6),
            'code' => 'SXA-N-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => 'META-PHONE-1001',
            'whatsapp_waba_id' => 'META-WABA-2001',
            'whatsapp_access_token' => 'meta_secret_perm_token_xyz',
            'whatsapp_sender_phone' => '+919876543210',
            'daily_late_fine' => 100.00,
            'late_fine_enabled' => true,
            'max_late_fine_cap' => 1500.00,
        ]);

        // 2. Setup School B (Without WhatsApp credentials)
        $this->schoolB = School::create([
            'name' => 'Oakridge International South',
            'slug' => 'oakridge-south-' . Str::random(6),
            'code' => 'OIS-S-' . Str::random(4),
            'status' => 'active',
            'subscription_status' => 'active',
            'whatsapp_enabled' => false,
            'daily_late_fine' => 150.00,
            'late_fine_enabled' => true,
        ]);

        // Users for School A
        $this->ownerA = User::create([
            'name' => 'Chancellor Robert',
            'email' => 'owner_' . Str::random(6) . '@stxavier.org',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'school_owner',
            'school_id' => $this->schoolA->id,
            'code' => 'OWN-' . Str::random(6),
        ]);

        $this->accountantA = User::create([
            'name' => 'Bursar Higgins',
            'email' => 'bursar_' . Str::random(6) . '@stxavier.org',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'accountant',
            'school_id' => $this->schoolA->id,
            'code' => 'ACC-' . Str::random(6),
        ]);

        $this->parentA = User::create([
            'name' => 'Mrs. Eleanor Vance',
            'email' => 'parent_' . Str::random(6) . '@family.org',
            'phone' => '9876501234',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'parent',
            'school_id' => $this->schoolA->id,
            'code' => 'PAR-' . Str::random(6),
        ]);

        $this->studentA = User::create([
            'name' => 'Julian Vance',
            'email' => 'julian_' . Str::random(6) . '@students.org',
            'phone' => '9876505678',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolA->id,
            'code' => 'STU-' . Str::random(6),
        ]);

        $classType = \App\Models\ClassType::firstOrCreate(['code' => 'SEC'], ['name' => 'Secondary']);
        $classA = MyClass::create([
            'name' => 'Grade 10-A',
            'class_type_id' => $classType->id,
            'school_id' => $this->schoolA->id,
        ]);

        $sectionA = \App\Models\Section::create([
            'name' => 'A',
            'my_class_id' => $classA->id,
            'school_id' => $this->schoolA->id,
        ]);

        $this->studentRecordA = StudentRecord::create([
            'user_id' => $this->studentA->id,
            'my_class_id' => $classA->id,
            'section_id' => $sectionA->id,
            'my_parent_id' => $this->parentA->id,
            'adm_no' => 'SXA-ADM-' . rand(1000, 9999),
            'school_id' => $this->schoolA->id,
            'session' => '2026-2027',
        ]);

        $this->feeA = Payment::create([
            'title' => 'Term II Tuition Fee',
            'amount' => 5000.00,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $classA->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-' . rand(1000, 9999),
        ]);
    }

    /**
     * Test 1: School Owner BYOK Configuration, Token Cryptographic Storage & Retrieval
     */
    public function test_school_owner_byok_settings_and_token_encryption()
    {
        $rawSecretToken = 'EAAG_meta_permanent_live_token_123456789';

        $response = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/whatsapp-settings', [
                'whatsapp_enabled' => true,
                'whatsapp_phone_number_id' => 'PHONE_ID_9999',
                'whatsapp_waba_id' => 'WABA_ID_8888',
                'whatsapp_access_token' => $rawSecretToken,
                'whatsapp_sender_phone' => '919876500000',
                'daily_late_fine' => 125.00,
                'late_fine_enabled' => true,
                'max_late_fine_cap' => 2000.00,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'data' => [
                'whatsapp_enabled' => true,
                'whatsapp_phone_number_id' => 'PHONE_ID_9999',
                'daily_late_fine' => 125.00,
                'is_configured' => true,
            ],
        ]);

        // Verify cryptographic at-rest storage in database
        $rawDbValue = DB::table('schools')->where('id', $this->schoolA->id)->value('whatsapp_access_token');
        $this->assertNotEquals($rawSecretToken, $rawDbValue, 'Access token MUST NOT be stored in plain text.');

        // Verify model decrypts token cleanly
        $reloadedSchool = School::find($this->schoolA->id);
        $this->assertEquals($rawSecretToken, $reloadedSchool->whatsapp_access_token);

        // Verify GET endpoint returns masked token
        $getResponse = $this->actingAs($this->ownerA, 'api')
            ->getJson('/api/v1/school-owner/whatsapp-settings');

        $getResponse->assertStatus(200);
        $masked = $getResponse->json('data.whatsapp_token_masked');
        $this->assertStringContainsString('*', $masked);
        $this->assertStringNotContainsString('meta_permanent_live_token', $masked);
    }

    /**
     * Test 2: Offline Bursar Payment triggers Immediate WhatsApp Receipt with Dedicated School Branding & No Payment Buttons
     */
    public function test_offline_bursar_payment_triggers_immediate_whatsapp_slip()
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.HBgL']]], 200),
        ]);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => Carbon::now()->addDays(10),
        ]);

        // Bursar records ₹3000 offline payment
        $response = $this->actingAs($this->accountantA, 'api')
            ->postJson('/api/v1/accountant/record-payment', [
                'payment_record_id' => $pr->id,
                'amount' => 3000.00,
                'method' => 'cash',
                'reference' => 'CASH-REC-101',
            ]);

        $response->assertStatus(200);

        // Verify receipt is created and locked
        $receipt = Receipt::where('pr_id', $pr->id)->first();
        $this->assertNotNull($receipt);
        $this->assertEquals(1, $receipt->is_locked);
        $this->assertEquals(1, $receipt->whatsapp_dispatched);

        // Verify WhatsAppNotification was queued and dispatched
        $notification = WhatsAppNotification::where('receipt_id', $receipt->id)->first();
        $this->assertNotNull($notification);
        $this->assertEquals('sent', $notification->status);
        $this->assertEquals($this->schoolA->id, $notification->school_id);

        // Strict Tenant Branding Assertion: Dedicated School Name
        $this->assertStringContainsString('St. Xavier Academy North', $notification->message_body);
        $this->assertStringNotContainsString('Oakridge International South', $notification->message_body);

        // Strict Payment Channel Policy Assertion: Instructs Lumora Parent App, NO random checkout links/buttons
        $this->assertStringContainsString('Lumora Parent Application', $notification->message_body);
        $this->assertStringNotContainsString('http://', $notification->message_body);
        $this->assertStringNotContainsString('https://', $notification->message_body);

        // Verify currency is in ₹ rupees
        $this->assertStringContainsString('₹3,000.00', $notification->message_body);
        $this->assertStringContainsString('₹2,000.00', $notification->message_body);
    }

    /**
     * Test 3: Online Gateway Payment triggers Immediate WhatsApp Slip
     */
    public function test_online_gateway_payment_triggers_immediate_whatsapp_slip()
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.HBgL']]], 200),
        ]);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
        ]);

        $order = GatewayOrder::create([
            'school_id' => $this->schoolA->id,
            'payment_record_id' => $pr->id,
            'user_id' => $this->parentA->id,
            'gateway' => 'razorpay',
            'order_id' => 'order_test_' . Str::random(8),
            'amount' => 5000.00,
            'currency' => 'INR',
            'platform_fee' => 50.00,
            'software_owner_fee' => 50.00,
            'cofounder_fee' => 0.00,
            'school_amount' => 4950.00,
            'school_razorpay_account_id' => 'acc_test_school',
            'gateway_fee_bearer' => 'account',
            'status' => 'created',
        ]);

        $response = $this->actingAs($this->parentA, 'api')
            ->postJson('/api/v1/payments/verify', [
                'order_id' => $order->order_id,
                'payment_id' => 'pay_test_' . Str::random(10),
                'signature' => 'valid_mock_signature',
            ]);

        $response->assertStatus(200);

        $notification = WhatsAppNotification::where('school_id', $this->schoolA->id)
            ->where('template_name', 'fee_receipt_issued')
            ->latest('id')
            ->first();

        $this->assertNotNull($notification);
        $this->assertEquals('sent', $notification->status);
        $this->assertStringContainsString('St. Xavier Academy North', $notification->message_body);
        $this->assertStringContainsString('₹5,000.00', $notification->message_body);
        $this->assertStringContainsString('Lumora Parent Application', $notification->message_body);
    }

    /**
     * Test 4: Automated Daily Late Penalty Engine Accrues ₹100/day
     */
    public function test_daily_late_penalty_engine_accrual()
    {
        // Fee due 4 days ago
        $dueDate = Carbon::today()->subDays(4);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'late_fee_amount' => 0.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => $dueDate->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', [
            '--school' => $this->schoolA->id,
        ])->assertExitCode(0);

        $pr->refresh();

        // 4 days * ₹100/day = ₹400.00
        $this->assertEquals(400.00, (float) $pr->late_fee_amount);
        // Total balance = 5000 + 400 = 5400.00
        $this->assertEquals(5400.00, (float) $pr->balance);
    }

    /**
     * Test 5: Automated 4-Stage Dunning Schedule (Day 0, Day 3, Day 7, Day 9)
     */
    public function test_four_stage_dunning_schedule_and_idempotency()
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.HBgL']]], 200),
        ]);

        // Stage 1: Day 0 (Due Date)
        $pr0 = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => Carbon::today()->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', ['--school' => $this->schoolA->id])->assertExitCode(0);

        $pr0->refresh();
        $this->assertNotNull($pr0->reminder_stage_0_sent_at);
        $stage0Notif = WhatsAppNotification::withoutGlobalScopes()->where('template_name', 'fee_due_reminder')->first();
        $this->assertNotNull($stage0Notif);
        $this->assertStringContainsString('SCHEDULED DUE DATE', $stage0Notif->message_body);
        $this->assertStringContainsString('St. Xavier Academy North', $stage0Notif->message_body);

        // Stage 2: Day +3
        $pr3 = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => Carbon::today()->subDays(3)->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', ['--school' => $this->schoolA->id])->assertExitCode(0);

        $pr3->refresh();
        $this->assertNotNull($pr3->reminder_stage_3_sent_at);
        $stage3Notif = WhatsAppNotification::withoutGlobalScopes()->where('template_name', 'fee_due_stage_3')->first();
        $this->assertNotNull($stage3Notif);
        $this->assertStringContainsString('FIRST OVERDUE ALERT (DAY +3)', $stage3Notif->message_body);

        // Stage 3: Day +7
        $pr7 = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => Carbon::today()->subDays(7)->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', ['--school' => $this->schoolA->id])->assertExitCode(0);

        $pr7->refresh();
        $this->assertNotNull($pr7->reminder_stage_7_sent_at);
        $stage7Notif = WhatsAppNotification::withoutGlobalScopes()->where('template_name', 'fee_due_stage_7')->first();
        $this->assertNotNull($stage7Notif);
        $this->assertStringContainsString('CRITICAL OVERDUE FEE (DAY +7)', $stage7Notif->message_body);

        // Stage 4: Day +9 (Final Notice before Admit Card Hold)
        $pr9 = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => Carbon::today()->subDays(9)->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', ['--school' => $this->schoolA->id])->assertExitCode(0);

        $pr9->refresh();
        $this->assertNotNull($pr9->reminder_stage_9_sent_at);
        $stage9Notif = WhatsAppNotification::withoutGlobalScopes()->where('template_name', 'fee_due_stage_9')->first();
        $this->assertNotNull($stage9Notif);
        $this->assertStringContainsString('FINAL NOTICE — URGENT FEE SETTLEMENT & CLEARANCE (DAY +9)', $stage9Notif->message_body);
        $this->assertStringContainsString('withholding of examination admit cards', $stage9Notif->message_body);

        // Test Idempotency: Running again does NOT duplicate notifications
        $countBefore = WhatsAppNotification::withoutGlobalScopes()->count();
        $this->artisan('fees:process-daily-penalties-and-dunning', ['--school' => $this->schoolA->id])->assertExitCode(0);
        $countAfter = WhatsAppNotification::withoutGlobalScopes()->count();
        $this->assertEquals($countBefore, $countAfter, 'Dunning execution must be idempotent; no duplicate notices sent.');
    }

    /**
     * Test 6: Strict Multi-Tenant Isolation (No Cross-Tenant Branding or Token Leakage)
     */
    public function test_strict_multi_tenant_isolation_on_whatsapp_dispatch()
    {
        // Student in School B
        $classType = \App\Models\ClassType::firstOrCreate(['code' => 'SEC'], ['name' => 'Secondary']);
        $classB = MyClass::create([
            'name' => 'Class 8-B',
            'class_type_id' => $classType->id,
            'school_id' => $this->schoolB->id,
        ]);

        $studentB = User::create([
            'name' => 'Aarav Sharma',
            'email' => 'aarav_' . Str::random(6) . '@students.org',
            'phone' => '9876549999',
            'password' => bcrypt('Secret123!'),
            'user_type' => 'student',
            'school_id' => $this->schoolB->id,
            'code' => 'STU-B-' . Str::random(4),
        ]);

        $feeB = Payment::create([
            'title' => 'Grade 8 Science Fee',
            'amount' => 4500.00,
            'school_id' => $this->schoolB->id,
            'my_class_id' => $classB->id,
            'year' => '2026-2027',
            'ref_no' => 'PAY-B-' . rand(1000, 9999),
        ]);

        $prB = PaymentRecord::create([
            'student_id' => $studentB->id,
            'payment_id' => $feeB->id,
            'amt_paid' => 4500.00,
            'balance' => 0.00,
            'paid' => true,
            'school_id' => $this->schoolB->id,
            'year' => '2026-2027',
        ]);

        $receiptB = Receipt::create([
            'pr_id' => $prB->id,
            'school_id' => $this->schoolB->id,
            'receipt_no' => 'REC-B-888',
            'amt_paid' => 4500,
            'year' => '2026-2027',
            'balance' => 0,
            'status' => 'issued',
            'payment_method' => 'cash',
        ]);

        WhatsAppNotificationService::queueReceiptNotification($receiptB);

        $notifB = WhatsAppNotification::withoutGlobalScopes()->where('receipt_id', $receiptB->id)->first();
        $this->assertNotNull($notifB);
        // Must carry Oakridge International South, NEVER St. Xavier
        $this->assertStringContainsString('Oakridge International South', $notifB->message_body);
        $this->assertStringNotContainsString('St. Xavier', $notifB->message_body);
    }

    /**
     * Test 7: Disciplinary fine settlement dispatches formal WhatsApp fine clearance slip
     */
    public function test_disciplinary_fine_clearance_dispatches_formal_whatsapp_slip()
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.HBgL']]], 200),
        ]);

        $finePr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 750.00,
            'balance' => 0.00,
            'paid' => true,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
        ]);

        $fineReceipt = Receipt::create([
            'pr_id' => $finePr->id,
            'school_id' => $this->schoolA->id,
            'receipt_no' => 'FINE-REC-901',
            'amt_paid' => 750,
            'year' => '2026-2027',
            'balance' => 0,
            'status' => 'issued',
            'payment_method' => 'cash',
        ]);

        $mockFine = (object) [
            'id' => 901,
            'school_id' => $this->schoolA->id,
            'fine_amount' => 750.00,
            'offense_title' => 'Laboratory Equipment Breakage',
            'student' => $this->studentRecordA,
        ];

        $notif = WhatsAppNotificationService::queueDisciplinaryFineNotification($fineReceipt, $mockFine);

        $this->assertNotNull($notif);
        $this->assertEquals('disciplinary_fine_cleared', $notif->template_name);
        $this->assertStringContainsString('St. Xavier Academy North', $notif->message_body);
        $this->assertStringContainsString('DISCIPLINARY SANCTION FINE CLEARANCE', $notif->message_body);
        $this->assertStringContainsString('Laboratory Equipment Breakage', $notif->message_body);
        $this->assertStringContainsString('₹750.00', $notif->message_body);
        $this->assertStringContainsString('Lumora Parent Application', $notif->message_body);
    }

    /**
     * Test 8: Daily late fine respects School Owner configured max cap
     */
    public function test_late_fine_cap_limits_maximum_penalty_accrual()
    {
        // School A has max_late_fine_cap = 1500.00 and daily fine = 100.00
        // Set due date 30 days in the past (30 * 100 = 3000, should be capped at 1500.00)
        $dueDate = Carbon::today()->subDays(30);

        $pr = PaymentRecord::create([
            'student_id' => $this->studentA->id,
            'payment_id' => $this->feeA->id,
            'amt_paid' => 0.00,
            'balance' => 5000.00,
            'late_fee_amount' => 0.00,
            'paid' => false,
            'school_id' => $this->schoolA->id,
            'year' => '2026-2027',
            'due_date' => $dueDate->toDateString(),
        ]);

        $this->artisan('fees:process-daily-penalties-and-dunning', [
            '--school' => $this->schoolA->id,
        ])->assertExitCode(0);

        $pr->refresh();

        // Must be capped at exactly ₹1500.00, NOT ₹3000.00
        $this->assertEquals(1500.00, (float) $pr->late_fee_amount);
        $this->assertEquals(6500.00, (float) $pr->balance);
    }

    /**
     * Test 9: Meta WhatsApp Cloud API BYOK Test Ping dispatches verified HTTP payload
     */
    public function test_school_owner_test_ping_dispatches_real_meta_cloud_request()
    {
        Http::fake([
            'https://graph.facebook.com/v21.0/META-PHONE-1001/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'contacts' => [['input' => '919876543210', 'wa_id' => '919876543210']],
                'messages' => [['id' => 'wamid.HBgLTESTMESSAGE123']],
            ], 200),
        ]);

        $response = $this->actingAs($this->ownerA, 'api')
            ->postJson('/api/v1/school-owner/whatsapp-test', [
                'recipient_phone' => '9876543210',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'ok' => true,
            'data' => [
                'status' => 'sent',
                'recipient' => '919876543210',
            ],
        ]);

        // Verify exact Meta Cloud API HTTP request signature
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/META-PHONE-1001/messages'
                && $request->hasHeader('Authorization', 'Bearer meta_secret_perm_token_xyz')
                && $request['messaging_product'] === 'whatsapp'
                && $request['to'] === '919876543210'
                && str_contains($request['text']['body'], 'St. Xavier Academy North');
        });
    }
}
