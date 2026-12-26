<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Services\TwoFactorAuthService;
use App\Services\PwnedPasswordService;
use App\Services\SecurityAlertService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class MfaAndSecurityRemediationTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Test 1: TOTP generation, calculation, and valid verification.
     */
    public function test_totp_generation_and_valid_verification()
    {
        $secret = TwoFactorAuthService::generateSecret(16);
        $this->assertEquals(16, strlen($secret));

        $code = TwoFactorAuthService::calculateTotp($secret);
        $this->assertEquals(6, strlen($code));
        $this->assertTrue(ctype_digit($code));

        $isValid = TwoFactorAuthService::verifyCode($secret, $code, 101);
        $this->assertTrue($isValid, 'Valid TOTP code should pass verification');
    }

    /**
     * Test 2: Invalid or expired TOTP codes are rejected.
     */
    public function test_totp_rejects_invalid_and_out_of_window_codes()
    {
        $secret = TwoFactorAuthService::generateSecret(16);

        // Completely invalid code
        $this->assertFalse(TwoFactorAuthService::verifyCode($secret, '000000', 102));
        $this->assertFalse(TwoFactorAuthService::verifyCode($secret, 'abcdef', 102));
        $this->assertFalse(TwoFactorAuthService::verifyCode($secret, '123', 102));

        // Code from 10 minutes in the past (out of window)
        $pastTime = time() - 600;
        $pastCode = TwoFactorAuthService::calculateTotp($secret, $pastTime);
        $this->assertFalse(TwoFactorAuthService::verifyCode($secret, $pastCode, 102, 1));
    }

    /**
     * Test 3: TOTP replay protection blocks reuse within the validity window.
     */
    public function test_totp_replay_protection()
    {
        $secret = TwoFactorAuthService::generateSecret(16);
        $userId = 103;
        $code = TwoFactorAuthService::calculateTotp($secret);

        // First verification succeeds
        $firstTry = TwoFactorAuthService::verifyCode($secret, $code, $userId);
        $this->assertTrue($firstTry);

        // Replay of the same code for the same user is rejected immediately
        $secondTry = TwoFactorAuthService::verifyCode($secret, $code, $userId);
        $this->assertFalse($secondTry, 'Replayed TOTP code must be rejected by replay cache guard');
    }

    /**
     * Test 4: Hashed recovery codes can be used once and cannot be replayed.
     */
    public function test_recovery_codes_hashed_storage_and_single_use()
    {
        $codes = TwoFactorAuthService::generateRecoveryCodes(4);
        $this->assertCount(4, $codes['plaintext']);
        $this->assertCount(4, $codes['hashed']);

        $firstPlain = $codes['plaintext'][0];
        $hashedList = $codes['hashed'];

        // Valid consumption
        $consumeResult = TwoFactorAuthService::verifyAndConsumeRecoveryCode($firstPlain, $hashedList);
        $this->assertTrue($consumeResult['valid']);
        $this->assertCount(3, $consumeResult['remaining_hashed']);

        // Attempting to reuse the consumed recovery code fails
        $reuseResult = TwoFactorAuthService::verifyAndConsumeRecoveryCode($firstPlain, $consumeResult['remaining_hashed']);
        $this->assertFalse($reuseResult['valid'], 'Consumed recovery code cannot be reused');
    }

    /**
     * Test 5: PwnedPasswordService uses k-anonymity protocol and detects breached passwords.
     */
    public function test_pwned_password_service_k_anonymity_detection()
    {
        $password = 'password123';
        $sha1 = strtoupper(sha1($password));
        $prefix = substr($sha1, 0, 5);
        $suffix = substr($sha1, 5);

        // Mock HIBP Range API response
        Http::fake([
            "https://api.pwnedpasswords.com/range/{$prefix}" => Http::response(
                "{$suffix}:42512\r\nOTHERHASH12345:10\r\n",
                200
            ),
        ]);

        $result = PwnedPasswordService::check($password);
        $this->assertTrue($result['pwned']);
        $this->assertEquals(42512, $result['count']);
        $this->assertEquals('checked', $result['status']);
    }

    /**
     * Test 6: PwnedPasswordService fails open safely if external API is unreachable.
     */
    public function test_pwned_password_service_fail_safe_on_timeout()
    {
        Http::fake([
            'https://api.pwnedpasswords.com/range/*' => Http::response('Service Unavailable', 503),
        ]);

        $result = PwnedPasswordService::check('any_custom_strong_password_99#');
        $this->assertFalse($result['pwned']);
        $this->assertEquals('service_unavailable', $result['status']);
    }

    /**
     * Test 7: SecurityAlertService redacts sensitive fields and deduplicates repeated alerts.
     */
    public function test_security_alert_service_deduplication_and_redaction()
    {
        Cache::flush();

        $context = [
            'user_id' => 88,
            'school_id' => 2,
            'password' => 'super_secret_cleartext',
            'api_key' => 'lum_live_secret_key_123',
            'ip' => '192.168.1.100',
            'action' => 'cross_tenant_probe',
        ];

        // 1. Initial trigger dispatches alert
        $res1 = SecurityAlertService::trigger(
            'cross_tenant_attempt',
            SecurityAlertService::SEV_CRITICAL,
            'Cross-school tenant IDOR probe detected',
            $context
        );
        $this->assertTrue($res1['dispatched']);
        $this->assertFalse($res1['deduplicated']);

        // Check redaction
        $payloadContext = $res1['payload']['context'];
        $this->assertEquals('[REDACTED_BY_SECURITY_POLICY]', $payloadContext['password']);
        $this->assertEquals('[REDACTED_BY_SECURITY_POLICY]', $payloadContext['api_key']);
        $this->assertEquals('cross_tenant_probe', $payloadContext['action']);

        // 2. Immediate second trigger with same fingerprint is deduplicated
        $res2 = SecurityAlertService::trigger(
            'cross_tenant_attempt',
            SecurityAlertService::SEV_CRITICAL,
            'Cross-school tenant IDOR probe detected',
            $context
        );
        $this->assertFalse($res2['dispatched']);
        $this->assertTrue($res2['deduplicated']);
    }

    /**
     * Test 8: Staff user with MFA enforced is redirected to enrollment or verification.
     */
    public function test_staff_mfa_enforcement_middleware_redirects_unregistered_staff()
    {
        $school = \App\Models\School::firstOrCreate(
            ['slug' => 'test-school-mfa'],
            ['name' => 'MFA Test Academy', 'code' => 'MFA1', 'status' => 'active']
        );

        // Staff user with two_factor_enforced = true, but not enrolled
        $staffUser = \App\User::create([
            'name' => 'Staff Officer',
            'username' => 'staff_mfa_test_' . \Illuminate\Support\Str::random(5),
            'email' => 'staff_' . \Illuminate\Support\Str::random(5) . '@lumora.test',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123#'),
            'user_type' => 'admin',
            'school_id' => $school->id,
            'two_factor_enforced' => true,
        ]);

        // Attempting to access dashboard should redirect to mfa.enroll
        $response = $this->actingAs($staffUser)->get('/dashboard');
        $response->assertRedirect(route('mfa.enroll'));
    }

    /**
     * Test 9: Staff MFA enrollment flow generates secret, verifies TOTP code, and enables MFA.
     */
    public function test_staff_mfa_enrollment_and_confirmation_flow()
    {
        $school = \App\Models\School::firstOrCreate(
            ['slug' => 'test-school-mfa'],
            ['name' => 'MFA Test Academy', 'code' => 'MFA1', 'status' => 'active']
        );

        $staffUser = \App\User::create([
            'name' => 'Teacher Sentinel',
            'username' => 'teacher_mfa_' . \Illuminate\Support\Str::random(5),
            'email' => 'teacher_' . \Illuminate\Support\Str::random(5) . '@lumora.test',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123#'),
            'user_type' => 'teacher',
            'school_id' => $school->id,
            'two_factor_enforced' => true,
        ]);

        // 1. Visit enrollment page
        $enrollPage = $this->actingAs($staffUser)->get(route('mfa.enroll'));
        $enrollPage->assertStatus(200);
        $this->assertTrue(session()->has('mfa_enroll_secret'));
        $this->assertTrue(session()->has('mfa_enroll_recovery'));

        $secret = session('mfa_enroll_secret');
        $validCode = TwoFactorAuthService::calculateTotp($secret);

        // 2. Submit wrong code -> fails
        $failPost = $this->actingAs($staffUser)->post(route('mfa.enroll.post'), ['code' => '000000']);
        $failPost->assertSessionHas('flash_danger');
        $staffUser->refresh();
        $this->assertNull($staffUser->two_factor_confirmed_at);

        // 3. Submit valid TOTP code -> succeeds and confirms MFA
        $successPost = $this->actingAs($staffUser)->post(route('mfa.enroll.post'), ['code' => $validCode]);
        $successPost->assertRedirect(route('home'));

        $staffUser->refresh();
        $this->assertNotNull($staffUser->two_factor_confirmed_at);
        $this->assertTrue($staffUser->hasTwoFactorEnabled());
        $this->assertTrue(session('mfa_verified'));
    }

    /**
     * Test 10: Staff MFA verification challenge and recovery code fallback.
     */
    public function test_staff_mfa_verification_and_recovery_flow()
    {
        $school = \App\Models\School::firstOrCreate(
            ['slug' => 'test-school-mfa'],
            ['name' => 'MFA Test Academy', 'code' => 'MFA1', 'status' => 'active']
        );

        $secret = TwoFactorAuthService::generateSecret(16);
        $recovery = TwoFactorAuthService::generateRecoveryCodes(4);

        $staffUser = \App\User::create([
            'name' => 'Principal Sentinel',
            'username' => 'principal_mfa_' . \Illuminate\Support\Str::random(5),
            'email' => 'principal_' . \Illuminate\Support\Str::random(5) . '@lumora.test',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123#'),
            'user_type' => 'principal',
            'school_id' => $school->id,
            'two_factor_secret' => \Illuminate\Support\Facades\Crypt::encryptString($secret),
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
            'two_factor_confirmed_at' => now(),
            'two_factor_enforced' => true,
        ]);

        // Access dashboard without session mfa_verified -> redirected to mfa.verify
        $response = $this->actingAs($staffUser)->get('/dashboard');
        $response->assertRedirect(route('mfa.verify'));

        // Verify with valid recovery code
        $plainRecoveryCode = $recovery['plaintext'][0];
        $recoveryResponse = $this->actingAs($staffUser)->post(route('mfa.recovery.post'), [
            'recovery_code' => $plainRecoveryCode,
        ]);
        $recoveryResponse->assertRedirect(route('home'));
        $this->assertTrue(session('mfa_verified'));

        // Check recovery code was consumed
        $staffUser->refresh();
        $remaining = json_decode($staffUser->two_factor_recovery_codes, true);
        $this->assertCount(3, $remaining);
    }

    /**
     * Test 11: Non-staff users (Students/Parents) are not forced into mandatory MFA.
     */
    public function test_non_staff_users_bypass_mandatory_mfa()
    {
        $school = \App\Models\School::firstOrCreate(
            ['slug' => 'test-school-mfa'],
            ['name' => 'MFA Test Academy', 'code' => 'MFA1', 'status' => 'active']
        );

        $student = \App\User::create([
            'name' => 'Student Scholar',
            'username' => 'student_' . \Illuminate\Support\Str::random(5),
            'email' => 'student_' . \Illuminate\Support\Str::random(5) . '@lumora.test',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123#'),
            'user_type' => 'student',
            'school_id' => $school->id,
        ]);

        $response = $this->actingAs($student)->get('/dashboard');
        // Student should not be redirected to MFA enroll or verify
        $this->assertNotEquals(route('mfa.enroll'), $response->headers->get('Location'));
        $this->assertNotEquals(route('mfa.verify'), $response->headers->get('Location'));
    }

    /**
     * Test 12: Real alert delivery dispatches to database audit and event bus.
     */
    public function test_real_security_alert_delivery_via_email_database_audit_and_event()
    {
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\Event::fake([\App\Events\SecurityAlertTriggered::class]);
        \Illuminate\Support\Facades\Mail::fake();

        config(['mail.security_alerts_to' => 'security-ops@lumora.test']);

        $res = SecurityAlertService::trigger(
            'brute_force_detected',
            SecurityAlertService::SEV_CRITICAL,
            'Repeated failed logins exceeding threshold from IP',
            ['ip' => '10.0.0.99', 'user_id' => 42, 'school_id' => 1]
        );

        $this->assertTrue($res['dispatched']);
        $this->assertContains('database_audit', $res['delivered_channels']);
        $this->assertContains('email', $res['delivered_channels']);
        $this->assertContains('event_bus', $res['delivered_channels']);

        // Check Event was fired
        \Illuminate\Support\Facades\Event::assertDispatched(\App\Events\SecurityAlertTriggered::class);

        // Check Mail was sent
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SecurityAlertMailable::class, function ($mail) {
            return $mail->severity === SecurityAlertService::SEV_CRITICAL && $mail->eventType === 'brute_force_detected';
        });

        // Check database audit entry exists in platform_activity_logs
        $dbLog = \Illuminate\Support\Facades\DB::table('platform_activity_logs')
            ->where('event_type', 'SECURITY_CRITICAL_brute_force_detected')
            ->latest('id')
            ->first();
        $this->assertNotNull($dbLog);
        $this->assertEquals('10.0.0.99', $dbLog->ip_address);
    }

    /**
     * Test 13: UnpwnedPassword validation rule detects breached passwords and handles fail-open/fail-closed.
     */
    public function test_unpwned_password_rule_with_fail_open_and_fail_closed_configurations()
    {
        // 1. Breached password is rejected
        $badPassword = 'password123';
        $prefix = substr(strtoupper(sha1($badPassword)), 0, 5);
        $suffix = substr(strtoupper(sha1($badPassword)), 5);

        Http::fake([
            "https://api.pwnedpasswords.com/range/{$prefix}" => Http::response("{$suffix}:99999\r\n", 200),
        ]);

        $rule = new \App\Rules\UnpwnedPassword();
        $this->assertFalse($rule->passes('password', $badPassword));
        $this->assertStringContainsString('known data breach', $rule->message());

        // 2. Safe password passes
        $safePassword = 'UnkNoWn_P@ssw0rd_X99_#2026';
        $safePrefix = substr(strtoupper(sha1($safePassword)), 0, 5);

        Http::fake([
            "https://api.pwnedpasswords.com/range/{$safePrefix}" => Http::response("DIFFERENTHASH1234:5\r\n", 200),
        ]);

        $this->assertTrue($rule->passes('password', $safePassword));

        // 3. Service Unavailable with fail-open (default) -> passes
        config(['auth.hibp_fail_open' => true]);
        Http::fake([
            'https://api.pwnedpasswords.com/range/*' => Http::response('Server Error', 500),
        ]);

        $ruleFailOpen = new \App\Rules\UnpwnedPassword();
        $this->assertTrue($ruleFailOpen->passes('password', 'AnotherStrongPassword99!'));

        // 4. Service Unavailable with fail-closed -> fails
        config(['auth.hibp_fail_open' => false]);
        $ruleFailClosed = new \App\Rules\UnpwnedPassword();
        $this->assertFalse($ruleFailClosed->passes('password', 'AnotherStrongPassword99!'));
        $this->assertStringContainsString('currently unavailable', $ruleFailClosed->message());
    }
}
