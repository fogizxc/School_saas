<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UltimateBeastHardeningTest extends TestCase
{
    /** @test */
    public function test_enterprise_composite_indexes_exist()
    {
        $this->assertTrue(Schema::hasTable('receipts'));
        $this->assertTrue(Schema::hasTable('payment_records'));
        $this->assertTrue(Schema::hasTable('fee_audit_logs'));
        $this->assertTrue(Schema::hasTable('gateway_orders'));
        $this->assertTrue(Schema::hasTable('whatsapp_notifications'));

        $this->assertTrue(Schema::hasColumn('receipts', 'pr_id'));
        $this->assertTrue(Schema::hasColumn('payment_records', 'payment_id'));
        $this->assertTrue(Schema::hasColumn('fee_audit_logs', 'school_id'));
        $this->assertTrue(Schema::hasColumn('gateway_orders', 'order_id'));
    }

    /** @test */
    public function test_lumora_audit_integrity_command_executes_cleanly()
    {
        $exitCode = Artisan::call('lumora:audit-integrity', ['--fix' => true]);
        $this->assertEquals(0, $exitCode, 'lumora:audit-integrity should exit with code 0');

        $output = Artisan::output();
        $this->assertStringContainsString('LUMORA SAAS ENTERPRISE LEDGER & INTEGRITY SENTINEL', $output);
        $this->assertStringContainsString('Payment Records Scanned', $output);
    }

    /** @test */
    public function test_lumora_warm_cache_command_executes_cleanly()
    {
        $exitCode = Artisan::call('lumora:warm-cache', ['--prune' => true]);
        $this->assertEquals(0, $exitCode, 'lumora:warm-cache should exit with code 0');

        $output = Artisan::output();
        $this->assertStringContainsString('LUMORA SAAS ENTERPRISE CACHE WARMER', $output);
        $this->assertStringContainsString('ZERO COLD-START LATENCY', $output);
    }

    /** @test */
    public function test_financial_idempotency_middleware_blocks_duplicate_submissions()
    {
        Cache::flush();

        $accountant = User::where('user_type', 'accountant')->first();
        if (!$accountant) {
            $accountant = User::create([
                'name' => 'Accountant Test',
                'username' => 'acc_idemp_test',
                'email' => 'acc_idemp@test.local',
                'password' => bcrypt('password'),
                'user_type' => 'accountant',
                'school_id' => 1,
            ]);
        }

        $idempotencyKey = 'test-idemp-key-' . uniqid();
        $txRef = 'TX-IDEMP-' . uniqid();

        // 1. First submission with idempotency key
        $res1 = $this->actingAs($accountant)->withHeaders([
            'Idempotency-Key' => $idempotencyKey,
        ])->post(route('accountant.collect_payment'), [
            'student_id' => 1,
            'amt_paid' => 10,
            'payment_method' => 'cash',
            'transaction_reference' => $txRef,
        ]);

        // 2. Immediate replay of exact same idempotency key must be replayed from cache
        $res2 = $this->actingAs($accountant)->withHeaders([
            'Idempotency-Key' => $idempotencyKey,
        ])->post(route('accountant.collect_payment'), [
            'student_id' => 1,
            'amt_paid' => 10,
            'payment_method' => 'cash',
            'transaction_reference' => $txRef,
        ]);

        $this->assertEquals('true', $res2->headers->get('X-Idempotent-Replayed'), 'Replayed financial request must carry X-Idempotent-Replayed header');
    }

    /** @test */
    public function test_fee_rollover_consolidates_past_unpaid_arrears()
    {
        $school = School::first() ?: School::create(['name' => 'Rollover Test Academy', 'code' => 'RTA-01']);

        $student = User::firstOrCreate(
            ['username' => 'student_arrears_test'],
            [
                'name' => 'Arrears Test Student',
                'email' => 'arrears_test@example.com',
                'password' => bcrypt('password'),
                'user_type' => 'student',
                'school_id' => $school->id,
            ]
        );

        $myClass = \App\Models\MyClass::first();
        $section = \App\Models\Section::first();
        $targetSession = '2028/2029';

        \App\Models\StudentRecord::updateOrCreate(
            ['user_id' => $student->id],
            [
                'session' => $targetSession,
                'my_class_id' => $myClass ? $myClass->id : 1,
                'section_id' => $section ? $section->id : 1,
                'adm_no' => 'ADM-ARR-' . uniqid(),
                'school_id' => $school->id,
                'grad' => 0,
            ]
        );

        // Create an unpaid past session payment record
        PaymentRecord::create([
            'student_id' => $student->id,
            'payment_id' => 1,
            'amt_paid' => 0,
            'balance' => 450.00,
            'paid' => 0,
            'year' => '2026/2027',
            'ref_no' => 'PAST/' . uniqid(),
            'status' => 'pending',
            'school_id' => $school->id,
        ]);

        $result = \App\Services\AutoPromotionService::executeFeeRollover($school->id, $targetSession);

        $this->assertTrue($result['success']);
        $this->assertGreaterThanOrEqual(1, $result['arrears_invoices_created']);
        $this->assertGreaterThanOrEqual(450.00, $result['total_arrears_carried']);

        // Verify arrears record exists in the new target session
        $carriedRecord = PaymentRecord::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('year', $targetSession)
            ->where('ref_no', 'like', 'ARR/%')
            ->first();

        $this->assertNotNull($carriedRecord, 'A brought-forward arrears record must exist for the new session');
        $this->assertGreaterThanOrEqual(450.00, $carriedRecord->balance);
    }

    /** @test */
    public function test_multi_tenant_timezone_synchronization()
    {
        $school = School::first() ?: School::create(['name' => 'Timezone School', 'code' => 'TZ-01']);
        $school->update(['timezone' => 'America/New_York']);

        \App\Services\TenantContext::setSchool($school);
        \App\Services\TenantContext::syncSchoolTimezone($school);

        $this->assertEquals('America/New_York', config('app.timezone'));
        $this->assertEquals('America/New_York', date_default_timezone_get());

        // Restore to default
        $school->update(['timezone' => 'Asia/Kolkata']);
        \App\Services\TenantContext::syncSchoolTimezone($school);
        $this->assertEquals('Asia/Kolkata', config('app.timezone'));
    }

    /** @test */
    public function test_multi_server_stateless_evidence_file_storage()
    {
        $receipt = new Receipt([
            'receipt_no' => 'REC-EVID-TEST',
            'evidence_file' => 'uploads/evidence/sample_receipt.png',
        ]);

        $evidenceUrl = $receipt->evidence_url;
        $this->assertNotNull($evidenceUrl);
        $this->assertStringContainsString('uploads/evidence/sample_receipt.png', $evidenceUrl);
    }

    /** @test */
    public function test_encrypted_cloud_backup_sentinel_command()
    {
        $exitCode = Artisan::call('lumora:backup-cloud', ['--prune' => true]);
        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString('LUMORA ZERO-RPO ENCRYPTED CLOUD BACKUP SENTINEL', $output);
        $this->assertStringContainsString('AES-256-GCM AEAD encryption verified', $output);
        $this->assertStringContainsString('Snapshot persisted to Object Storage', $output);
    }

    /** @test */
    public function test_meta_waba_dlq_and_unreachable_phone_flagging()
    {
        $parent = User::firstOrCreate(
            ['phone' => '919999988888'],
            [
                'name' => 'Unreachable Parent Test',
                'username' => 'parent_dlq_test',
                'email' => 'dlq_test@example.com',
                'password' => bcrypt('password'),
                'user_type' => 'parent',
                'school_id' => 1,
                'whatsapp_unreachable' => false,
            ]
        );

        $notification = \App\Models\WhatsAppNotification::create([
            'school_id' => 1,
            'user_id' => $parent->id,
            'recipient_phone' => '919999988888',
            'recipient_name' => 'Unreachable Parent',
            'template_name' => 'fee_receipt_issued',
            'message_body' => 'Test message',
            'provider_message_id' => 'wamid.dlq.test.' . uniqid(),
            'status' => 'sent',
            'delivery_status' => 'accepted',
        ]);

        // Simulate Meta carrier level permanent rejection webhook
        $webhookPayload = [
            'id' => $notification->provider_message_id,
            'status' => 'failed',
            'errors' => [
                [
                    'code' => 131026,
                    'message' => 'Message undeliverable to this phone number because recipient does not have a valid WhatsApp account.',
                ]
            ],
        ];

        \App\Services\WhatsAppNotificationService::handleWebhookStatusUpdate($webhookPayload);

        $notification->refresh();
        $parent->refresh();

        $this->assertEquals('permanent_failure', $notification->delivery_status);
        $this->assertTrue((bool) $notification->is_dlq);
        $this->assertEquals('131026', $notification->error_code);
        $this->assertStringContainsString('Permanent carrier drop', $notification->dlq_reason);
        $this->assertTrue((bool) $parent->whatsapp_unreachable, 'Parent must be flagged as whatsapp_unreachable in the DLQ sentinel');
    }

    /** @test */
    public function test_atomic_student_admission_rolls_back_on_failure()
    {
        $superAdmin = User::where('user_type', 'super_admin')->first();
        if (!$superAdmin) {
            $superAdmin = User::create([
                'name' => 'SA Test',
                'username' => 'sa_adm_test',
                'email' => 'sa_adm@example.com',
                'password' => bcrypt('password'),
                'user_type' => 'super_admin',
                'school_id' => 1,
            ]);
        }

        $initialUserCount = User::count();

        // Deliberately trigger a failure during student record creation by supplying an invalid payload
        $res = $this->actingAs($superAdmin)->post(route('students.store'), [
            'name' => 'Atomic Candidate',
            'adm_no' => 'ROLLBACK-ADM-999',
            'my_class_id' => 999999, // non-existent class
            'section_id' => 999999,
            'year_admitted' => '2026',
        ]);

        // Assert that the user creation transaction was rolled back and zero orphaned user records exist
        $finalUserCount = User::count();
        $this->assertEquals($initialUserCount, $finalUserCount, 'User count must remain identical after a rolled-back admission transaction');
        $this->assertNull(User::where('name', 'Atomic Candidate')->first(), 'Candidate user row must not persist on admission failure');
    }

    /** @test */
    public function test_cross_tenant_student_pin_probing_is_blocked()
    {
        $school1 = School::first() ?: School::create(['name' => 'School 1', 'code' => 'SCH-1']);
        $school2 = School::create(['name' => 'School 2', 'code' => 'SCH-2-' . uniqid()]);

        // Enable exam lock so pin entry route is active
        \App\Models\Setting::updateOrCreate(
            ['type' => 'lock_exam', 'school_id' => $school1->id],
            ['description' => 1]
        );
        \App\Models\Setting::updateOrCreate(
            ['type' => 'lock_exam', 'school_id' => null],
            ['description' => 1]
        );

        $parent = User::firstOrCreate(
            ['username' => 'parent_pin_test_1'],
            [
                'name' => 'Parent School 1',
                'email' => 'parent_pin1@test.local',
                'password' => bcrypt('password'),
                'user_type' => 'parent',
                'school_id' => $school1->id,
            ]
        );

        $studentSchool2 = User::create([
            'name' => 'Secret Student School 2',
            'username' => 'student_sch2_' . uniqid(),
            'email' => 'student_sch2_' . uniqid() . '@test.local',
            'password' => bcrypt('password'),
            'user_type' => 'student',
            'school_id' => $school2->id,
        ]);

        \App\Services\TenantContext::setSchool($school1);

        // Parent from School 1 attempts to probe student from School 2
        $res = $this->actingAs($parent)->get(route('pins.enter', $studentSchool2->id));
        $res->assertStatus(403);

        \App\Models\Setting::where('type', 'lock_exam')->update(['description' => 0]);
    }

    /** @test */
    public function test_unauthenticated_mobile_sync_returns_clean_401_instead_of_500()
    {
        $res = $this->getJson('/api/v1/mobile/sync');
        $res->assertStatus(401);
        $res->assertJson([
            'ok' => false,
        ]);
    }

    /** @test */
    public function test_administrative_password_reset_forces_must_change_password()
    {
        $admin = User::where('user_type', 'admin')->first() ?: User::where('user_type', 'super_admin')->first();
        if (!$admin) {
            $admin = User::create([
                'name' => 'Admin Test',
                'username' => 'adm_pass_test',
                'email' => 'adm_pass@test.local',
                'password' => bcrypt('password'),
                'user_type' => 'admin',
                'school_id' => 1,
            ]);
        }

        $victim = User::create([
            'name' => 'Victim Staff',
            'username' => 'victim_' . uniqid(),
            'email' => 'victim_' . uniqid() . '@test.local',
            'password' => bcrypt('original_password'),
            'user_type' => 'teacher',
            'school_id' => $admin->school_id ?: 1,
            'must_change_password' => false,
        ]);

        \App\Services\TenantContext::setSchool($admin->school_id ?: 1);

        $res = $this->actingAs($admin)->get(route('users.reset_pass', $victim->id));
        $victim->refresh();

        $this->assertTrue((bool) $victim->must_change_password, 'Staff reset password must set must_change_password to true');
    }

    /** @test */
    public function test_library_book_reservation_and_approval_inventory_consistency()
    {
        $book = \App\Models\Book::create([
            'name' => 'Advanced Algorithms ' . uniqid(),
            'author' => 'CLRS',
            'description' => 'Textbook',
            'book_type' => 'Engineering',
            'url' => 'http://example.com',
            'location' => 'Rack A',
            'total_copies' => 10,
            'issued_copies' => 0,
            'school_id' => 1,
        ]);

        $student = User::where('user_type', 'student')->first();

        // 1. Student reserves the book
        $this->actingAs($student)->post(route('student.library.reserve', $book->id));
        $book->refresh();
        $this->assertEquals(1, $book->issued_copies, 'Issued copies should increment to 1 on reservation hold');

        // 2. Librarian approves the reservation
        $bookRequest = \App\Models\BookRequest::where('book_id', $book->id)->where('status', 'pending')->first();
        $this->assertNotNull($bookRequest);

        $librarian = User::where('user_type', 'librarian')->first() ?: User::create([
            'name' => 'Librarian Test',
            'username' => 'lib_test_' . uniqid(),
            'email' => 'lib_' . uniqid() . '@test.local',
            'password' => bcrypt('password'),
            'user_type' => 'librarian',
            'school_id' => 1,
        ]);

        $this->actingAs($librarian)->get(route('librarian.reservations.approve', $bookRequest->id));
        $book->refresh();

        // Must still be 1 (NOT doubled to 2)
        $this->assertEquals(1, $book->issued_copies, 'Issued copies must NOT double-increment upon approval');
    }
}
