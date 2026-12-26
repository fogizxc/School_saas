<?php

namespace Tests\Feature;

use App\Models\ApiDeviceToken;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\PasswordOtpToken;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\Services\TwoFactorAuthService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase13AuthAndOtpSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected User $accountantA;
    protected User $parentA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'name' => 'Alpha Sec Academy',
            'slug' => 'alpha-sec-13',
            'code' => 'AS13',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => '111222333444',
            'whatsapp_access_token' => 'wa_token_test_13',
        ]);

        $this->schoolB = School::create([
            'name' => 'Beta Sec Academy',
            'slug' => 'beta-sec-13',
            'code' => 'BS13',
            'status' => 'active',
            'subscription_plan' => 'growth',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
            'whatsapp_enabled' => true,
            'whatsapp_phone_number_id' => '555666777888',
            'whatsapp_access_token' => 'wa_token_beta_13',
        ]);

        $this->accountantA = $this->makeUser('acc_sec13', 'accountant', $this->schoolA->id, ['phone' => '9810000001']);
        $this->parentA = $this->makeUser('par_sec13', 'parent', $this->schoolA->id, ['phone' => '9811122233']);
    }

    private function makeUser(string $prefix, string $role, ?int $schoolId, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($prefix),
            'email' => $prefix . '_' . Str::lower(Str::random(4)) . '@lumora.test',
            'username' => $prefix . '_' . Str::lower(Str::random(4)),
            'user_type' => $role,
            'school_id' => $schoolId,
            'password' => Hash::make('Str0ngPass!#99'),
            'must_change_password' => false,
            'two_factor_enforced' => false,
            'status' => 'active',
            'code' => strtoupper(Str::random(8)),
            'api_token' => Str::random(60),
        ], $overrides));
    }

    public function test_whatsapp_otp_is_never_persisted_in_plaintext_notification_logs(): void
    {
        $sentMessages = [];
        Http::fake([
            'https://graph.facebook.com/*' => function ($request) use (&$sentMessages) {
                $sentMessages[] = json_encode($request->data());
                return Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.OTP1']]], 200);
            },
        ]);

        $this->post(route('password.otp.send'), ['identifier' => $this->parentA->email])
            ->assertRedirect(route('password.otp.form'));

        $this->assertNotEmpty($sentMessages);
        preg_match('/Password Reset OTP:\s*(\d{6})/', $sentMessages[0], $m);
        $this->assertNotEmpty($m[1] ?? null, 'Outbound WhatsApp payload must still deliver the 6-digit OTP to user');
        $otp = $m[1];

        $logRow = WhatsAppNotification::withoutGlobalScopes()->where('user_id', $this->parentA->id)->latest('id')->first();
        $this->assertNotNull($logRow);
        $this->assertStringNotContainsString($otp, (string) $logRow->message_body);

        $notifRes = $this->actingAs($this->accountantA)->get('/notifications');
        $notifRes->assertStatus(200);
        $notifRes->assertDontSee($otp);
    }

    public function test_whatsapp_otp_blocks_emergency_phone_ambiguous_phone_and_suspended_user(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OK']]], 200),
        ]);

        // Suspended account cannot receive OTP via direct OTP or channel=whatsapp bypass
        $suspended = $this->makeUser('susp_otp', 'parent', $this->schoolA->id, [
            'status' => 'suspended',
            'phone' => '9811199988',
        ]);
        $this->post(route('password.email'), ['email' => $suspended->email, 'channel' => 'whatsapp']);
        $this->assertSame(0, PasswordOtpToken::where('user_id', $suspended->id)->count());

        // User with NO phone/father_phone/mother_phone but having emergency_contact_phone must NOT receive OTP on emergency phone
        $parNoPhone = $this->makeUser('nophone_par', 'parent', $this->schoolA->id, ['phone' => null, 'phone2' => null]);
        $ct = ClassType::firstOrCreate(['code' => 'SEC13'], ['name' => 'Primary Sec 13']);
        $cls = MyClass::withoutGlobalScopes()->create(['name' => 'Class 1', 'class_type_id' => $ct->id, 'school_id' => $this->schoolA->id]);
        $sec = Section::withoutGlobalScopes()->create(['name' => 'A', 'my_class_id' => $cls->id, 'school_id' => $this->schoolA->id, 'active' => 1]);
        StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->makeUser('stu_np', 'student', $this->schoolA->id)->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $cls->id,
            'section_id' => $sec->id,
            'my_parent_id' => $parNoPhone->id,
            'adm_no' => 'NP-01',
            'session' => '2026-2027',
            'emergency_contact_phone' => '9998887776',
        ]);
        $this->post(route('password.otp.send'), ['identifier' => $parNoPhone->email]);
        $this->assertSame(0, PasswordOtpToken::where('user_id', $parNoPhone->id)->count());

        // Ambiguous shared phone across schools must not issue OTP to an arbitrary first account
        $this->makeUser('dup_par', 'parent', $this->schoolB->id, ['phone' => '9811122233']);
        $this->post(route('password.otp.send'), ['identifier' => '9811122233']);
        $this->assertSame(0, PasswordOtpToken::where('user_id', $this->parentA->id)->count());
    }

    public function test_whatsapp_otp_lockout_and_failed_delivery_preserve_clear_state(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.FIRST']]], 200)
                ->push(['error' => ['message' => 'Meta failed']], 500),
        ]);

        // Issue valid OTP first
        $this->post(route('password.otp.send'), ['identifier' => $this->parentA->phone])
            ->assertRedirect(route('password.otp.form'));
        $firstToken = PasswordOtpToken::where('user_id', $this->parentA->id)->latest('id')->first();
        $this->assertNotNull($firstToken);

        // Second request fails delivery -> must NOT destroy the existing valid unused token
        $this->post(route('password.otp.send'), ['identifier' => $this->parentA->phone]);
        $this->assertNull($firstToken->fresh()->used_at);

        // Lock token by reaching 5 attempts and verify error distinguishes lockout vs expiry
        $firstToken->update(['attempts' => 5]);
        $res = $this->withSession(['password_otp_user_id' => $this->parentA->id])
            ->post(route('password.otp.verify'), [
                'otp' => '000000',
                'password' => 'AnotherStr0ng!Pass1',
                'password_confirmation' => 'AnotherStr0ng!Pass1',
            ]);
        $res->assertSessionHasErrors('otp');
        $errMsg = strtolower((string) session('errors')->first('otp'));
        $this->assertStringContainsString('attempt', $errMsg);
    }

    public function test_api_mfa_cannot_overwrite_existing_enrollment_and_locks_after_five_failures(): void
    {
        $secret = TwoFactorAuthService::generateSecret(16);
        $user = $this->makeUser('mfa_api', 'school_owner', $this->schoolA->id, [
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => now(),
            'two_factor_enforced' => true,
        ]);

        $loginRes = $this->postJson('/api/v1/auth/login', [
            'login' => $user->email,
            'password' => 'Str0ngPass!#99',
        ])->assertStatus(200);
        $challenge = $loginRes->json('challenge_token');
        $this->assertNotEmpty($challenge);

        // Brute force 5 wrong MFA attempts invalidates challenge token
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/mfa/verify', [
                'challenge_token' => $challenge,
                'code' => '000000',
            ])->assertStatus(422);
        }

        // Valid code on invalidated challenge must fail (401/429)
        $validCode = TwoFactorAuthService::calculateTotp($secret);
        $this->postJson('/api/v1/auth/mfa/verify', [
            'challenge_token' => $challenge,
            'code' => $validCode,
        ])->assertStatus(401);

        // Already enrolled user with valid Bearer token cannot overwrite MFA without re-auth
        $this->actingAs($user, 'api');
        $this->postJson('/api/v1/auth/mfa/enroll', [])->assertStatus(403);
    }

    public function test_must_change_password_blocked_from_profile_mutation_and_remember_token_rotated(): void
    {
        $user = $this->makeUser('mcp_api', 'accountant', $this->schoolA->id, [
            'must_change_password' => true,
            'remember_token' => 'old_remember_token',
        ]);
        $token = Str::random(60);
        ApiDeviceToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'device_name' => 'Mobile',
            'expires_at' => now()->addDays(10),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/auth/profile', ['email' => 'hijack@lumora.test'])
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/auth/change-password', [
                'current_password' => 'Str0ngPass!#99',
                'password' => 'BrandNew!Pass#2026',
                'password_confirmation' => 'BrandNew!Pass#2026',
            ])
            ->assertStatus(200);

        $this->assertNotSame('old_remember_token', $user->fresh()->remember_token);
    }

    public function test_suspended_users_blocked_and_legacy_sha256_hash_or_query_token_rejected(): void
    {
        $suspended = $this->makeUser('susp_login', 'student', $this->schoolA->id, ['status' => 'suspended']);

        $this->postJson('/api/v1/auth/login', [
            'login' => $suspended->email,
            'password' => 'Str0ngPass!#99',
        ])->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer ' . $suspended->api_token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Query string ?api_token= must be rejected
        $active = $this->makeUser('qry_tok', 'student', $this->schoolA->id);
        $this->getJson('/api/v1/auth/me?api_token=' . $active->api_token)->assertStatus(401);

        // Stored SHA-256 hex digest in users.api_token must not authenticate if sent directly as raw bearer
        $rawSecret = 'my_legacy_secret_before_hash';
        $shaDigest = hash('sha256', $rawSecret);
        $hashedUser = $this->makeUser('hash_tok', 'student', $this->schoolA->id, ['api_token' => $shaDigest]);
        $this->withHeader('Authorization', 'Bearer ' . $shaDigest)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer ' . $rawSecret)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200);
    }

    public function test_security_headers_and_normalized_phone_throttle_key(): void
    {
        $apiRes = $this->withHeader('Authorization', 'Bearer ' . $this->accountantA->api_token)
            ->getJson('/api/v1/auth/me');
        $apiRes->assertStatus(200);
        $this->assertFalse($apiRes->headers->has('Content-Security-Policy'));
        $this->assertFalse($apiRes->headers->has('X-XSS-Protection'));

        $webRes = $this->get('/login');
        $webRes->assertStatus(200);
        $csp = (string) $webRes->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);

        // Formatting variants of same phone must throttle together after 5 attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'identity' => $i % 2 === 0 ? '9811122233' : '+91 98111 22233',
                'password' => 'wrong-pass',
            ]);
        }
        $throttled = $this->post('/login', [
            'identity' => '+91-9811122233',
            'password' => 'wrong-pass',
        ]);
        $allErrors = session('errors') ? implode(' ', session('errors')->all()) : '';
        $this->assertStringContainsString('seconds', strtolower($allErrors));
    }

    public function test_active_web_session_invalidated_when_user_password_changes(): void
    {
        $sessionRes = $this->post('/login', [
            'identity' => $this->parentA->email,
            'password' => 'Str0ngPass!#99',
        ]);
        $sessionRes->assertRedirect('/home');
        $this->get('/parent/dashboard')->assertStatus(200);

        // External password change (e.g. from another browser or reset flow); clear in-memory guard cache to simulate fresh HTTP request
        $this->parentA->update(['password' => Hash::make('NewExt!Pass#88')]);
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $afterRes = $this->get('/parent/dashboard');
        $afterRes->assertRedirect('/login');
        $this->assertGuest();
    }
}
