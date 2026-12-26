<?php

namespace App\Services;

use App\Models\BeneficiaryTransfer;
use App\Models\CredentialAuditLog;
use App\Models\FeeAuditLog;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Setting;
use App\Models\SubscriptionInvoice;
use App\Scopes\SchoolScope;
use App\Services\Fees\FinancialReversalService;
use App\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GatewayPaymentService
{
    private const MASTER_CONFIG_KEYS = [
        'razorpay_key_id',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'has_cofounder',
        'cofounder_name',
        'cofounder_email',
        'cofounder_phone',
        'cofounder_razorpay_account_id',
        'gateway_mdr_mode',
        'gateway_mdr_rate',
    ];

    /**
     * Get the Software Owner's Master Payment Gateway & Co-Founder Configuration.
     * Auto-syncs between database settings and runtime.
     */
    public static function getMasterConfig(): array
    {
        $settings = Setting::withoutGlobalScope(SchoolScope::class)
            ->whereNull('school_id')
            ->whereIn('type', self::MASTER_CONFIG_KEYS)
            ->pluck('description', 'type');

        $decryptOrRaw = static function (?string $val): ?string {
            if ($val === null || $val === '') {
                return $val;
            }
            try {
                return Crypt::decryptString($val);
            } catch (Throwable $e) {
                return $val;
            }
        };

        $allowSandbox = app()->environment('local', 'testing');

        $envKeyId = trim((string) config('services.razorpay.key_id', ''));
        $envKeySecret = trim((string) config('services.razorpay.key_secret', ''));
        $envWebhookSecret = trim((string) config('services.razorpay.webhook_secret', ''));

        $keyId = !empty($settings['razorpay_key_id'])
            ? trim((string) $settings['razorpay_key_id'])
            : ($envKeyId !== '' ? $envKeyId : ($allowSandbox ? 'rzp_test_lumora_master' : ''));

        $keySecret = $decryptOrRaw($settings['razorpay_key_secret'] ?? null);
        $keySecret = !empty($keySecret)
            ? trim((string) $keySecret)
            : ($envKeySecret !== '' ? $envKeySecret : ($allowSandbox ? 'test_secret' : ''));

        $webhookSecret = $decryptOrRaw($settings['razorpay_webhook_secret'] ?? null);
        $webhookSecret = !empty($webhookSecret)
            ? trim((string) $webhookSecret)
            : ($envWebhookSecret !== '' ? $envWebhookSecret : ($allowSandbox ? 'test_whsec' : ''));

        $defaultMdrMode = app()->environment('production') ? 'deduct_from_school' : 'legacy_split';
        $mdrMode = !empty($settings['gateway_mdr_mode']) ? trim((string) $settings['gateway_mdr_mode']) : $defaultMdrMode;
        $mdrRate = isset($settings['gateway_mdr_rate']) && is_numeric($settings['gateway_mdr_rate'])
            ? max(0.0, min(10.0, (float) $settings['gateway_mdr_rate']))
            : 2.36;

        return [
            'key_id' => $keyId,
            'key_secret' => $keySecret,
            'webhook_secret' => $webhookSecret,
            'has_cofounder' => filter_var($settings['has_cofounder'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'cofounder_name' => $settings['cofounder_name'] ?? null,
            'cofounder_email' => $settings['cofounder_email'] ?? null,
            'cofounder_phone' => $settings['cofounder_phone'] ?? null,
            'cofounder_razorpay_account_id' => $settings['cofounder_razorpay_account_id'] ?? null,
            'gateway_mdr_mode' => $mdrMode,
            'gateway_mdr_rate' => $mdrRate,
        ];
    }

    /**
     * Determine whether real Razorpay API keys (live or real dashboard test keys) are configured
     * rather than empty/placeholder local defaults.
     */
    public static function hasRealRazorpayKeys(?array $config = null): bool
    {
        $config = $config ?? self::getMasterConfig();
        $keyId = trim((string) ($config['key_id'] ?? ''));
        $keySecret = trim((string) ($config['key_secret'] ?? ''));

        if ($keyId === '' || $keySecret === '') {
            return false;
        }

        $placeholders = [
            'rzp_test_lumora_master',
            'rzp_test_local',
            'rzp_test_your_master_key_id',
            'REPLACE_WITH_PROD_KEY_ID',
        ];
        if (in_array($keyId, $placeholders, true)) {
            return false;
        }

        $secretPlaceholders = [
            'test_secret',
            'your_master_key_secret',
            'REPLACE_WITH_PROD_KEY_SECRET',
        ];
        if (in_array($keySecret, $secretPlaceholders, true)) {
            return false;
        }

        return str_starts_with($keyId, 'rzp_live_') || str_starts_with($keyId, 'rzp_test_');
    }

    /**
     * Verify Software Owner's Master Razorpay API credentials against Razorpay Orders API.
     */
    public static function verifyMasterCredentials(string $keyId, string $keySecret): array
    {
        $keyId = trim($keyId);
        $keySecret = trim($keySecret);
        if (!str_starts_with($keyId, 'rzp_live_') && !str_starts_with($keyId, 'rzp_test_')) {
            return ['ok' => false, 'message' => 'Razorpay Key ID must begin with "rzp_live_" or "rzp_test_".'];
        }

        try {
            $response = Http::withBasicAuth($keyId, $keySecret)
                ->timeout(10)
                ->get('https://api.razorpay.com/v1/orders', ['count' => 1]);

            if ($response->successful()) {
                return ['ok' => true, 'mode' => str_starts_with($keyId, 'rzp_live_') ? 'live' : 'test'];
            }

            $err = self::extractRazorpayError($response);
            return ['ok' => false, 'message' => "Razorpay rejected Master API keys ({$response->status()}): {$err}"];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Unable to verify Razorpay Master keys: ' . $e->getMessage()];
        }
    }

    /**
     * Update Software Owner Gateway & Co-Founder Configuration from the Frontend.
     */
    public static function saveMasterConfig(array $data): void
    {
        TenantContext::runAsPlatform(function () use ($data) {
            DB::transaction(function () use ($data) {
                $secretKeys = ['razorpay_key_secret', 'razorpay_webhook_secret'];
                foreach (self::MASTER_CONFIG_KEYS as $key) {
                    if (!array_key_exists($key, $data)) {
                        continue;
                    }

                    $val = is_bool($data[$key]) ? ($data[$key] ? '1' : '0') : (string) $data[$key];
                    if (in_array($key, $secretKeys, true) && $val !== '') {
                        $val = Crypt::encryptString($val);
                    }

                    Setting::withoutGlobalScope(SchoolScope::class)
                        ->where('type', $key)
                        ->whereNull('school_id')
                        ->delete();

                    Setting::withoutGlobalScope(SchoolScope::class)->create([
                        'type' => $key,
                        'description' => $val,
                        'school_id' => null,
                    ]);
                }
            });

            Log::info('GatewayPaymentService: Master credentials and co-founder configuration updated by Software Owner.');
        });
    }

    /**
     * Extract human-readable error message from a Razorpay HTTP response.
     */
    protected static function extractRazorpayError($response): string
    {
        $json = $response->json();
        if (is_array($json)) {
            if (!empty($json['error']['description'])) {
                return (string) $json['error']['description'];
            }
            if (!empty($json['error']['reason'])) {
                return (string) $json['error']['reason'];
            }
            if (!empty($json['message'])) {
                return (string) $json['message'];
            }
        }
        return substr(trim((string) $response->body()), 0, 240) ?: ('HTTP ' . $response->status());
    }

    /**
     * Map UI entity classification to accepted Razorpay Route v2 business_type enums.
     */
    protected static function mapRazorpayBusinessType(?string $businessType): string
    {
        $map = [
            'educational_institutions' => 'trust',
            'trust' => 'trust',
            'society' => 'society',
            'section_8' => 'section_8_company',
            'section_8_company' => 'section_8_company',
            'private_limited' => 'private_limited',
            'public_limited' => 'public_limited',
            'partnership' => 'partnership',
            'llp' => 'llp',
            'proprietorship' => 'proprietorship',
            'individual' => 'individual',
        ];
        $key = strtolower(trim((string) $businessType));
        return $map[$key] ?? 'trust';
    }

    /**
     * Format phone for Razorpay Linked Account API (+91XXXXXXXXXX when 10-digit Indian mobile).
     */
    protected static function normalizeRazorpayPhone(string $rawPhone, bool $strict = false): string
    {
        $digits = preg_replace('/[^0-9]/', '', $rawPhone);
        if (strlen($digits) === 10) {
            return '+91' . $digits;
        }
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return '+' . $digits;
        }
        if (strlen($digits) >= 10) {
            return '+' . $digits;
        }
        if ($strict) {
            throw new DomainException('A valid 10-digit Authorized Settlement Mobile Phone is required for Razorpay Route linked account onboarding.');
        }
        return '+910000000000';
    }

    /**
     * Auto-provision or update a Razorpay Route v2 Linked Account for an institution.
     *
     * Strictly uses Razorpay Route v2 Composite Onboarding (`POST /v2/accounts`) and Product
     * Settlement Sync (`POST /v2/accounts/{id}/products` + `PATCH /v2/accounts/{id}/products/{pid}`).
     * Whenever real Razorpay keys are configured or in production, API errors fail strictly
     * with a DomainException and never fabricate fake `acc_...` IDs.
     */
    public static function provisionOrUpdateSchoolLinkedAccount(School $school, array $bankData, $user = null, ?string $existingAccountId = null): array
    {
        $masterConfig = self::getMasterConfig();
        $hasRealKeys = self::hasRealRazorpayKeys($masterConfig);
        $shouldCallRealApi = self::shouldCallLiveRazorpay($masterConfig);

        $payoutEmail = trim((string) ($bankData['payout_email'] ?? ($school->settings['payout_email'] ?? ($school->email ?: ($user?->email ?? "school_{$school->id}@lumora.internal")))));
        $rawPhone = (string) ($bankData['payout_phone'] ?? ($school->settings['payout_phone'] ?? ($school->phone ?: ($user?->phone ?? ''))));
        $rzpPhone = self::normalizeRazorpayPhone($rawPhone, $shouldCallRealApi);

        if ($shouldCallRealApi && (!filter_var($payoutEmail, FILTER_VALIDATE_EMAIL) || str_ends_with($payoutEmail, '@lumora.internal'))) {
            throw new DomainException('A valid Authorized Settlement Email address is required for Razorpay Route linked account onboarding.');
        }

        $bankIfsc = strtoupper(trim((string) ($bankData['bank_ifsc_code'] ?? $school->bank_ifsc_code)));
        $bankAccountNo = trim((string) ($bankData['bank_account_number'] ?? $school->bank_account_number));
        $beneficiaryName = trim((string) ($bankData['bank_account_name'] ?? ($school->bank_account_name ?: $school->name)));

        if (app()->environment('production') && !$hasRealKeys) {
            throw new DomainException('Platform Master Razorpay API keys are not configured. Contact the Software Owner before linking school bank accounts.');
        }

        if ($shouldCallRealApi) {
            $schoolSettings = $school->settings ?? [];
            $storedMode = $schoolSettings['razorpay_provision_mode'] ?? null;
            $storedProductId = $schoolSettings['razorpay_product_id'] ?? null;

            if (!empty($existingAccountId) && $storedMode === 'live_api') {
                return self::syncExistingRazorpayLinkedAccount(
                    $masterConfig['key_id'],
                    $masterConfig['key_secret'],
                    $existingAccountId,
                    $storedProductId,
                    $bankAccountNo,
                    $bankIfsc,
                    $beneficiaryName
                );
            }

            return self::createLiveRazorpayLinkedAccount(
                $school,
                $bankData,
                $user,
                $masterConfig,
                $payoutEmail,
                $rzpPhone,
                $bankAccountNo,
                $bankIfsc,
                $beneficiaryName
            );
        }

        if (!empty($existingAccountId) && str_starts_with($existingAccountId, 'acc_')) {
            return [
                'account_id' => $existingAccountId,
                'product_id' => null,
                'provision_mode' => 'sandbox',
                'route_status' => 'sandbox_active',
            ];
        }

        $cleanSchoolSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $school->code ?: $school->name), 0, 8));
        if (empty($cleanSchoolSlug)) {
            $cleanSchoolSlug = 'SCH' . $school->id;
        }

        $generatedAccountId = 'acc_' . $cleanSchoolSlug . '_' . strtoupper(Str::random(8));
        Log::info("GatewayPaymentService: Provisioned sandbox linked route account {$generatedAccountId} for School #{$school->id}");

        return [
            'account_id' => $generatedAccountId,
            'product_id' => null,
            'provision_mode' => 'sandbox',
            'route_status' => 'sandbox_active',
        ];
    }

    /**
     * Backward-compatible wrapper returning the Linked Account ID string.
     */
    public static function provisionSchoolLinkedAccount(School $school, array $bankData, $user = null): string
    {
        $res = self::provisionOrUpdateSchoolLinkedAccount($school, $bankData, $user);
        return $res['account_id'];
    }

    /**
     * Verify a manually supplied acc_... ID exists on Razorpay or sync settlement bank details
     * onto its Route product configuration.
     */
    protected static function syncExistingRazorpayLinkedAccount(
        string $keyId,
        string $keySecret,
        string $accountId,
        ?string $productId,
        string $bankAccountNo,
        string $bankIfsc,
        string $beneficiaryName
    ): array {
        if (empty($productId)) {
            $prodReq = Http::withBasicAuth($keyId, $keySecret)
                ->timeout(12)
                ->post("https://api.razorpay.com/v2/accounts/{$accountId}/products", [
                    'product_name' => 'route',
                    'tnc_accepted' => true,
                ]);

            if ($prodReq->successful()) {
                $productId = $prodReq->json('id');
            } else {
                // Attempt listing existing products if product request already exists
                $listReq = Http::withBasicAuth($keyId, $keySecret)
                    ->timeout(12)
                    ->get("https://api.razorpay.com/v2/accounts/{$accountId}");
                if (!$listReq->successful()) {
                    throw new DomainException('Razorpay Route failed to verify Linked Account: ' . self::extractRazorpayError($prodReq));
                }
            }
        }

        $routeStatus = 'activated';
        if (!empty($productId)) {
            $patchRes = Http::withBasicAuth($keyId, $keySecret)
                ->timeout(12)
                ->patch("https://api.razorpay.com/v2/accounts/{$accountId}/products/{$productId}", [
                    'settlements' => [
                        'account_number' => $bankAccountNo,
                        'ifsc_code' => $bankIfsc,
                        'beneficiary_name' => $beneficiaryName,
                    ],
                    'tnc_accepted' => true,
                ]);

            if (!$patchRes->successful()) {
                $err = self::extractRazorpayError($patchRes);
                throw new DomainException("Razorpay Route rejected bank settlement update: {$err}");
            }

            $routeStatus = $patchRes->json('activation_status') ?: 'activated';
        }

        return [
            'account_id' => $accountId,
            'product_id' => $productId,
            'provision_mode' => 'live_api',
            'route_status' => $routeStatus,
        ];
    }

    /**
     * Strip internal metadata fields before sending transfers to Razorpay APIs (`POST /v1/orders` or `/transfers`).
     */
    public static function formatTransfersForRazorpayApi(array $transfers): array
    {
        return array_map(static function (array $t): array {
            return [
                'account' => (string) $t['account'],
                'amount' => (int) $t['amount'],
                'currency' => (string) ($t['currency'] ?? 'INR'),
                'on_hold' => (bool) ($t['on_hold'] ?? false),
                'notes' => $t['notes'] ?? [],
            ];
        }, $transfers);
    }

    /**
     * Compute exact Razorpay Route Split Mechanics.
     *
     * Rule:
     * - School Share: 99% of total amount (transferred strictly to that school's razorpay_account_id).
     * - Gateway Fee: Borne EXCLUSIVELY by the school (fees_bearer = 'account').
     * - Platform Fee: 1% total:
     *   - If Co-Founder is active: 0.5% Software Owner + 0.5% Co-Founder.
     *   - If No Co-Founder: 1.0% Full to Software Owner.
     */
    public static function calculateSplits(float $amount, School $school): array
    {
        $masterConfig = self::getMasterConfig();

        // 1. Strict Validation: School must have its own linked account entered by the School Owner
        $schoolAccountId = $school->razorpay_account_id;
        if (empty($schoolAccountId)) {
            if (app()->environment('production') || self::hasRealRazorpayKeys($masterConfig)) {
                throw new DomainException("School '{$school->name}' has not configured its Razorpay linked bank account. Online payments cannot be initiated.");
            }
            Log::warning("GatewayPaymentService: School {$school->id} ({$school->name}) has no Razorpay linked account configured.");
            // In demo/test mode only, fall back to a deterministic school-specific identifier
            $schoolAccountId = 'acc_school_' . $school->id . '_' . substr(md5($school->slug ?? $school->name), 0, 8);
        }

        // 2. Compute 1% Platform Commission
        $totalPlatformFee = round($amount * 0.01, 2);

        // 3. Compute Co-Founder Split if active
        $hasCofounder = $masterConfig['has_cofounder'] && !empty($masterConfig['cofounder_razorpay_account_id']);
        if ($hasCofounder) {
            $softwareOwnerFee = round($totalPlatformFee * 0.50, 2);
            $cofounderFee = round($totalPlatformFee - $softwareOwnerFee, 2);
            $cofounderAccountId = $masterConfig['cofounder_razorpay_account_id'];
        } else {
            $softwareOwnerFee = $totalPlatformFee;
            $cofounderFee = 0.00;
            $cofounderAccountId = null;
        }

        // 4. Compute School Share & Gateway MDR Recovery
        $mdrMode = (string) ($masterConfig['gateway_mdr_mode'] ?? (app()->environment('production') ? 'deduct_from_school' : 'legacy_split'));
        $mdrRate = (float) ($masterConfig['gateway_mdr_rate'] ?? 2.36);
        $gatewayMdrAmount = 0.00;
        $convenienceFeeAmount = 0.00;
        $gatewayChargeAmount = $amount;

        if ($mdrMode === 'deduct_from_school' && $mdrRate > 0) {
            $gatewayMdrAmount = round($amount * ($mdrRate / 100), 2);
            $schoolAmount = max(0.00, round($amount - $totalPlatformFee - $gatewayMdrAmount, 2));
        } elseif ($mdrMode === 'convenience_fee' && $mdrRate > 0) {
            $convenienceFeeAmount = round($amount * ($mdrRate / 100), 2);
            $gatewayMdrAmount = $convenienceFeeAmount;
            $gatewayChargeAmount = round($amount + $convenienceFeeAmount, 2);
            $schoolAmount = round($amount - $totalPlatformFee, 2);
        } else {
            $schoolAmount = round($amount - $totalPlatformFee, 2);
        }

        // 5. Construct Razorpay Route Transfers Array
        $transfers = [];

        // Primary Transfer: To School Sub-Merchant (99% minus MDR when deducted from school)
        $transfers[] = [
            'account' => $schoolAccountId,
            'amount' => (int) round($schoolAmount * 100), // in paise
            'currency' => 'INR',
            'on_hold' => 0,
            'fees_bearer' => 'account',
            'notes' => [
                'school_id' => (string) $school->id,
                'school_name' => (string) $school->name,
                'split_type' => 'school_99_percent_settlement',
            ],
        ];

        // Secondary Transfer: To Co-Founder (0.5% if active)
        if ($hasCofounder && $cofounderFee > 0 && !empty($cofounderAccountId)) {
            $transfers[] = [
                'account' => $cofounderAccountId,
                'amount' => (int) round($cofounderFee * 100), // in paise
                'currency' => 'INR',
                'on_hold' => 0,
                'fees_bearer' => 'platform',
                'notes' => [
                    'recipient' => (string) $masterConfig['cofounder_name'],
                    'split_type' => 'cofounder_half_percent_commission',
                ],
            ];
        }

        return [
            'amount' => $amount,
            'gateway_charge_amount' => $gatewayChargeAmount,
            'convenience_fee' => $convenienceFeeAmount,
            'gateway_mdr_amount' => $gatewayMdrAmount,
            'gateway_mdr_mode' => $mdrMode,
            'school_amount' => $schoolAmount,
            'platform_fee' => $totalPlatformFee,
            'software_owner_fee' => $softwareOwnerFee,
            'cofounder_fee' => $cofounderFee,
            'has_cofounder' => $hasCofounder,
            'school_razorpay_account_id' => $schoolAccountId,
            'cofounder_razorpay_account_id' => $cofounderAccountId,
            'gateway_fee_bearer' => $mdrMode === 'convenience_fee' ? 'customer' : 'account',
            'transfers' => $transfers,
        ];
    }

    /**
     * Create an online payment gateway order with Razorpay Route Split.
     */
    public static function createOrder(PaymentRecord $pr, $amount, $gateway = 'razorpay')
    {
        $amount = round((float) $amount, 2);
        $currentBalance = $pr->balance !== null ? (float) $pr->balance : (float) ($pr->payment->amount ?? 0);
        if ($amount <= 0 || $currentBalance <= 0 || $amount > ($currentBalance + 0.01)) {
            throw new DomainException('Invalid payment amount: exceeds outstanding fee balance or balance is already settled.');
        }

        $school = School::find($pr->school_id) ?? new School(['name' => 'Default Institution']);
        $masterConfig = self::getMasterConfig();
        $shouldCallRealApi = self::shouldCallLiveRazorpay($masterConfig, (string) $gateway);

        // Self-heal bank onboarding: if school saved bank details earlier before Master Razorpay keys were added,
        // provision its live Razorpay Route linked account automatically right before creating the order.
        if ($shouldCallRealApi && $school->exists && !empty($school->bank_account_number) && !empty($school->bank_ifsc_code)) {
            $mode = $school->settings['razorpay_provision_mode'] ?? null;
            if (empty($school->razorpay_account_id) || $mode !== 'live_api') {
                $provision = self::provisionOrUpdateSchoolLinkedAccount($school, [
                    'bank_account_number' => $school->bank_account_number,
                    'bank_ifsc_code' => $school->bank_ifsc_code,
                    'bank_account_name' => $school->bank_account_name,
                ]);
                $settings = $school->settings ?? [];
                $settings['razorpay_provision_mode'] = $provision['provision_mode'];
                $settings['razorpay_product_id'] = $provision['product_id'];
                $settings['razorpay_route_status'] = $provision['route_status'];
                $school->update([
                    'razorpay_account_id' => $provision['account_id'],
                    'payment_payout_enabled' => true,
                    'settings' => $settings,
                ]);
                $school->refresh();
            }
        }

        $splits = self::calculateSplits($amount, $school);
        $gatewayChargeAmount = (float) ($splits['gateway_charge_amount'] ?? $amount);
        $orderId = 'order_' . strtolower($gateway) . '_' . time() . '_' . random_int(1000, 9999);
        $transfersAttachedOnOrder = false;

        if ($shouldCallRealApi) {
            $rzpPayload = [
                'amount' => (int) round($gatewayChargeAmount * 100),
                'currency' => 'INR',
                'receipt' => 'LUM_' . $pr->school_id . '_' . $pr->id . '_' . time(),
                'payment_capture' => 1,
                'notes' => [
                    'school_id' => (string) $pr->school_id,
                    'payment_record_id' => (string) $pr->id,
                    'student_id' => (string) $pr->student_id,
                ],
                'transfers' => self::formatTransfersForRazorpayApi($splits['transfers']),
            ];

            $rzpResponse = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                ->timeout(15)
                ->post('https://api.razorpay.com/v1/orders', $rzpPayload);

            if (!$rzpResponse->successful() || empty($rzpResponse->json('id'))) {
                $err = self::extractRazorpayError($rzpResponse);
                Log::error("GatewayPaymentService: Razorpay /v1/orders failed for School #{$pr->school_id}: {$err}");
                throw new DomainException("Unable to initiate live Razorpay checkout order: {$err}");
            }

            $orderId = (string) $rzpResponse->json('id');
            $transfersAttachedOnOrder = true;
        }

        $order = GatewayOrder::create([
            'school_id' => $pr->school_id,
            'payment_record_id' => $pr->id,
            'user_id' => Auth::id() ?: $pr->student_id,
            'gateway' => $gateway,
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => 'INR',
            'platform_fee' => $splits['platform_fee'],
            'software_owner_fee' => $splits['software_owner_fee'],
            'cofounder_fee' => $splits['cofounder_fee'],
            'school_amount' => $splits['school_amount'],
            'school_razorpay_account_id' => $splits['school_razorpay_account_id'],
            'cofounder_razorpay_account_id' => $splits['cofounder_razorpay_account_id'],
            'gateway_fee_bearer' => $splits['gateway_fee_bearer'],
            'status' => 'created',
            'payload' => json_encode([
                'student_id' => $pr->student_id,
                'fee_title' => $pr->payment->title ?? 'School Fee',
                'base_fee_amount' => $amount,
                'gateway_charge_amount' => $gatewayChargeAmount,
                'splits' => $splits,
                'transfers_attached_on_order' => $transfersAttachedOnOrder,
                'created_at' => now()->toIso8601String(),
            ]),
        ]);

        return $order;
    }

    /**
     * Verify gateway payment signature and reconcile server-side with atomic locks.
     */
    public static function verifyAndReconcile($orderId, $paymentId, $signature = null, $gateway = 'razorpay', bool $webhookVerified = false, array $webhookPaymentEntity = [])
    {
        return TenantContext::runAsPlatform(function () use ($orderId, $paymentId, $signature, $gateway, $webhookVerified, $webhookPaymentEntity) {
            $order = GatewayOrder::where('order_id', $orderId)->firstOrFail();

            if (in_array($order->status, ['captured', 'refunded', 'failed'], true)) {
                if (in_array($order->status, ['refunded', 'failed'], true)) {
                    return [
                        'status' => 'invalid_state',
                        'message' => "Order is already in '{$order->status}' state and cannot be marked as captured.",
                    ];
                }

                return [
                    'status' => 'already_processed',
                    'receipt' => self::findCapturedReceipt((string) $paymentId, (string) $orderId),
                    'order' => $order,
                ];
            }

            $actualGateway = $order->gateway ?: $gateway;
            $verified = $webhookVerified ? true : self::verifySignature($orderId, $paymentId, $signature, $actualGateway);
            if (!$verified) {
                $order->update(['status' => 'failed']);
                Log::warning("Gateway payment verification failed for Order: {$orderId}, Payment: {$paymentId}");

                return [
                    'status' => 'verification_failed',
                    'message' => 'Invalid gateway signature. Verification aborted.',
                ];
            }

            $masterConfig = self::getMasterConfig();
            if ($entityFailure = self::verifyRazorpayPaymentEntity($order, (string) $orderId, (string) $paymentId, (string) $actualGateway, $masterConfig, $webhookPaymentEntity)) {
                return $entityFailure;
            }

            return DB::transaction(function () use ($order, $paymentId, $orderId, $signature, $masterConfig) {
                $lockedOrder = GatewayOrder::where('id', $order->id)->lockForUpdate()->first();
                if ($lockedOrder->status === 'captured') {
                    return [
                        'status' => 'already_processed',
                        'receipt' => self::findCapturedReceipt((string) $paymentId, (string) $orderId),
                        'order' => $lockedOrder,
                    ];
                }
                if (in_array($lockedOrder->status, ['refunded', 'failed'], true)) {
                    return [
                        'status' => 'invalid_state',
                        'message' => "Order is already in '{$lockedOrder->status}' state and cannot be marked as captured.",
                    ];
                }

                $pr = PaymentRecord::where('id', $lockedOrder->payment_record_id)->lockForUpdate()->firstOrFail();
                $paidAmt = (float) $lockedOrder->amount;

                $payable = $pr->total_payable;
                $newTotalPaid = (float) $pr->amt_paid + $paidAmt;
                $overpaidAmount = max(0.00, round($newTotalPaid - $payable, 2));
                $balance = max(0, $payable - $newTotalPaid);
                $isPaid = $balance <= 0 ? 1 : 0;

                $pr->update([
                    'amt_paid' => $newTotalPaid,
                    'balance' => $balance,
                    'paid' => $isPaid,
                    'status' => $balance <= 0 ? 'paid' : 'partial',
                    'exam_cleared' => $isPaid ? 1 : (int) ($pr->exam_cleared ?? 0),
                ]);

                do {
                    $receiptNo = 'LUM-' . date('Y') . '-REC-' . random_int(100000, 999999);
                } while (Receipt::withoutGlobalScopes()->where('receipt_no', $receiptNo)->exists());

                $canonicalRef = $paymentId ?: ('LUM-CANONICAL-' . $pr->school_id . '-' . time() . '-' . random_int(1000, 9999));
                $splitNote = 'Razorpay Route Transfer: ₹' . (float) $lockedOrder->school_amount . " to School ({$lockedOrder->school_razorpay_account_id}) [Fee Bearer: " . ($lockedOrder->gateway_fee_bearer ?: 'account') . ']. '
                    . 'Platform Fee (1%): ₹' . (float) $lockedOrder->platform_fee . ' [Owner: ₹' . (float) $lockedOrder->software_owner_fee . ', Co-Founder: ₹' . (float) $lockedOrder->cofounder_fee . '].';

                $receipt = Receipt::create([
                    'receipt_no' => $receiptNo,
                    'canonical_reference' => $canonicalRef,
                    'pr_id' => $pr->id,
                    'year' => $pr->year,
                    'amt_paid' => $paidAmt,
                    'balance' => $balance,
                    'status' => 'issued',
                    'payment_method' => 'gateway',
                    'transaction_reference' => $paymentId,
                    'verified_by' => null,
                    'verified_at' => now(),
                    'school_id' => $pr->school_id,
                    'notes' => $splitNote,
                ]);

                if ($overpaidAmount > 0) {
                    FeeAuditLog::create([
                        'school_id' => $pr->school_id,
                        'user_id' => $lockedOrder->user_id,
                        'payment_record_id' => $pr->id,
                        'receipt_id' => $receipt->id,
                        'action' => 'overpayment_credit_recorded',
                        'amount' => $overpaidAmount,
                        'reference' => $paymentId,
                        'details' => "Excess payment of ₹{$overpaidAmount} detected from concurrent gateway order {$orderId} — review for refund or advance adjustment.",
                        'ip_address' => request()->ip(),
                    ]);
                }

                $lockedOrder->update([
                    'status' => 'captured',
                    'payment_id' => $paymentId,
                    'signature' => $signature,
                ]);

                $schoolTransfer = BeneficiaryTransfer::create([
                    'receipt_id' => $receipt->id,
                    'gateway_order_id' => $lockedOrder->order_id,
                    'beneficiary_type' => 'school',
                    'amount' => (float) $lockedOrder->school_amount,
                    'currency' => 'INR',
                    'status' => 'transferred',
                    'destination_account_id' => $lockedOrder->school_razorpay_account_id,
                    'gateway_transfer_id' => 'TRF-SCH-' . Str::random(8),
                    'settled_at' => now(),
                ]);

                BeneficiaryTransfer::create([
                    'receipt_id' => $receipt->id,
                    'gateway_order_id' => $lockedOrder->order_id,
                    'beneficiary_type' => 'software_owner',
                    'amount' => (float) $lockedOrder->software_owner_fee,
                    'currency' => 'INR',
                    'status' => 'transferred',
                    'gateway_transfer_id' => 'TRF-SW-' . Str::random(8),
                    'settled_at' => now(),
                ]);

                $cofounderTransfer = null;
                if ((float) $lockedOrder->cofounder_fee > 0) {
                    $cofounderTransfer = BeneficiaryTransfer::create([
                        'receipt_id' => $receipt->id,
                        'gateway_order_id' => $lockedOrder->order_id,
                        'beneficiary_type' => 'cofounder',
                        'amount' => (float) $lockedOrder->cofounder_fee,
                        'currency' => 'INR',
                        'status' => 'transferred',
                        'destination_account_id' => $lockedOrder->cofounder_razorpay_account_id,
                        'gateway_transfer_id' => 'TRF-CF-' . Str::random(8),
                        'settled_at' => now(),
                    ]);
                }

                self::syncLiveRazorpayTransfers($lockedOrder, (int) $pr->school_id, (string) $paymentId, $masterConfig, $schoolTransfer, $cofounderTransfer);

                FeeAuditLog::create([
                    'school_id' => $pr->school_id,
                    'user_id' => $lockedOrder->user_id,
                    'payment_record_id' => $pr->id,
                    'receipt_id' => $receipt->id,
                    'action' => 'gateway_payment_captured',
                    'amount' => $paidAmt,
                    'reference' => $paymentId,
                    'details' => "Payment ₹{$paidAmt} captured via Razorpay Route. Receipt {$receiptNo} issued. " . $splitNote,
                    'ip_address' => request()->ip(),
                ]);

                $canonicalRef = $receipt->canonical_reference ?? $receipt->receipt_no;
                DocumentStorageService::invalidate(DocumentStorageService::receiptPath((int) $pr->school_id, $canonicalRef));

                DB::afterCommit(function () use ($receipt) {
                    try {
                        WhatsAppNotificationService::queueReceiptNotification($receipt);
                    } catch (Throwable $e) {
                        Log::warning('Gateway payment committed cleanly, but WhatsApp receipt queue failed: ' . $e->getMessage());
                    }
                });

                return [
                    'status' => 'success',
                    'receipt' => $receipt,
                    'order' => $lockedOrder,
                    'receipt_no' => $receiptNo,
                ];
            });
        });
    }

    /**
     * Verify payment signature against Master credentials.
     */
    protected static function verifySignature($orderId, $paymentId, $signature, $gateway)
    {
        if ($gateway === 'mock') {
            if (app()->environment('production') || config('app.env') === 'production') {
                return false;
            }
            return ($signature === 'mock_valid_signature');
        }

        if ($gateway === 'razorpay') {
            $masterConfig = self::getMasterConfig();
            $secret = (string) ($masterConfig['key_secret'] ?? '');
            if ($secret === '' || !$signature) {
                return false;
            }
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        if ($gateway === 'cashfree') {
            $secret = config('services.cashfree.secret_key');
            if (empty($secret)) {
                return false;
            }
            $expectedSignature = hash_hmac('sha256', $orderId . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        return false;
    }

    /**
     * Process asynchronous webhook event (Razorpay Route transfers, settlements, payouts, and captures)
     */
    public static function processWebhookEvent(string $gateway, array $payload, ?string $signature = null): array
    {
        return TenantContext::runAsPlatform(function () use ($gateway, $payload, $signature) {
            $masterConfig = self::getMasterConfig();
            $gateway = strtolower(trim($gateway));

            if ($sigError = self::verifyWebhookRequestSignature($gateway, $payload, $signature, (string) ($masterConfig['webhook_secret'] ?? ''))) {
                return $sigError;
            }

            $event = $payload['event'] ?? ($payload['type'] ?? 'unknown');
            $eventId = request()?->header('X-Razorpay-Event-Id') ?: ($payload['id'] ?? null);
            $eventCacheKey = $eventId ? ('webhook_evt_' . $gateway . '_' . hash('sha256', (string) $eventId)) : null;
            if ($eventCacheKey && !Cache::add($eventCacheKey, true, 86400)) {
                return ['status' => 'already_processed', 'event' => $event, 'message' => 'Duplicate webhook event ignored.'];
            }

            try {
                if (in_array($event, ['order.paid', 'payment.captured'])) {
                    $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
                    $orderId = $paymentEntity['order_id'] ?? ($payload['order_id'] ?? null);
                    $paymentId = $paymentEntity['id'] ?? ($payload['payment_id'] ?? null);
                    if (!$orderId || !$paymentId) {
                        return ['status' => 'ignored', 'message' => 'Missing order/payment ID in capture payload'];
                    }

                    $subscriptionInvoice = SubscriptionInvoice::withoutGlobalScopes()->where('gateway_order_id', $orderId)->first();
                    if ($subscriptionInvoice) {
                        $inv = app(SubscriptionService::class)->verifyAndCompleteSubscriptionPayment(
                            $orderId,
                            $paymentId,
                            null,
                            null,
                            true,
                            is_array($paymentEntity) ? $paymentEntity : []
                        );
                        return ['status' => 'handled', 'type' => 'subscription_renewal', 'invoice' => $inv->invoice_number];
                    }

                    $res = self::verifyAndReconcile($orderId, $paymentId, $signature, $gateway, true, is_array($paymentEntity) ? $paymentEntity : []);
                    return ['status' => 'handled', 'type' => 'fee_payment', 'result' => $res];
                }

                if ($event === 'payment.failed' || $event === 'payment.authorized') {
                    $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
                    if ($orderId) {
                        GatewayOrder::where('order_id', $orderId)
                            ->where('status', 'created')
                            ->update(['status' => $event === 'payment.failed' ? 'failed' : 'authorized']);
                    }
                    return ['status' => 'handled', 'type' => $event === 'payment.failed' ? 'payment_failed' : 'payment_authorized'];
                }

                if (in_array($event, ['refund.processed', 'refund.created'], true)) {
                    $refundEntity = $payload['payload']['refund']['entity'] ?? [];
                    $paymentId = $refundEntity['payment_id'] ?? null;
                    $refundId = $refundEntity['id'] ?? null;
                    if ($paymentId) {
                        $order = GatewayOrder::where('payment_id', $paymentId)->first();
                        $receipt = self::findCapturedReceipt((string) $paymentId, (string) ($order?->order_id ?? ''));
                        $schoolId = ($order?->school_id ?: $receipt?->school_id) ? (int) ($order?->school_id ?: $receipt?->school_id) : null;
                        $actorId = self::resolveAuditActorId($schoolId);

                        if (($refundEntity['status'] ?? '') === 'processed' || $event === 'refund.processed') {
                            $refundAmtInr = isset($refundEntity['amount']) ? round(((float) $refundEntity['amount']) / 100, 2) : null;
                            $isFullRefund = $refundAmtInr === null || !$order || ($refundAmtInr >= ((float) $order->amount - 0.01));

                            $actor = User::withoutGlobalScopes()->find($actorId);
                            if ($receipt && $actor && in_array($receipt->status, ['issued', 'verified', 'partially_reversed'], true)) {
                                $customAmount = $isFullRefund ? null : min($refundAmtInr, (float) $receipt->amt_paid);
                                app(FinancialReversalService::class)->processReversal(
                                    $receipt,
                                    $actor,
                                    "Razorpay refund webhook {$refundId}",
                                    $isFullRefund ? 'full_refund' : 'partial_refund',
                                    $customAmount,
                                    $refundId ? (string) $refundId : ('RFND-' . Str::upper(Str::random(8)))
                                );
                                $receipt->refresh();
                            }

                            if ($order && ($isFullRefund || ($receipt && $receipt->status === 'reversed'))) {
                                $order->update(['status' => 'refunded']);
                            }
                        }

                        CredentialAuditLog::log([
                            'performed_by' => $actorId,
                            'school_id' => $schoolId,
                            'action' => 'gateway_refund_webhook_received',
                            'target_user_type' => 'school_owner',
                            'target_user_name' => 'Razorpay Refund Webhook',
                            'target_user_email' => 'refunds@razorpay.com',
                            'details' => "Razorpay refund webhook {$refundId} ({$event}) for payment {$paymentId}.",
                        ]);
                    }
                    return ['status' => 'handled', 'type' => 'refund_webhook'];
                }

                if (str_starts_with((string) $event, 'account.')) {
                    $accEntity = $payload['payload']['account']['entity'] ?? [];
                    if ($accId = ($accEntity['id'] ?? null)) {
                        if ($sch = School::where('razorpay_account_id', $accId)->first()) {
                            $s = $sch->settings ?? [];
                            $s['razorpay_route_status'] = $accEntity['status'] ?? ($s['razorpay_route_status'] ?? 'activated');
                            $sch->update(['settings' => $s]);
                        }
                    }
                    return ['status' => 'handled', 'type' => 'account_updated'];
                }

                if (in_array($event, ['transfer.processed', 'transfer.failed'])) {
                    return self::handleRouteTransferWebhook($event, $payload);
                }

                if (in_array($event, ['settlement.processed', 'payout.processed', 'payout.updated'])) {
                    return self::handleSettlementWebhook($payload);
                }

                return ['status' => 'ignored', 'event' => $event];
            } catch (Throwable $e) {
                if ($eventCacheKey) {
                    Cache::forget($eventCacheKey);
                }
                throw $e;
            }
        });
    }

    private static function shouldCallLiveRazorpay(array $masterConfig, string $gateway = 'razorpay'): bool
    {
        return self::hasRealRazorpayKeys($masterConfig)
            && ($gateway === 'razorpay')
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN));
    }

    private static function createLiveRazorpayLinkedAccount(
        School $school,
        array $bankData,
        $user,
        array $masterConfig,
        string $payoutEmail,
        string $rzpPhone,
        string $bankAccountNo,
        string $bankIfsc,
        string $beneficiaryName
    ): array {
        $legalName = trim((string) ($school->name ?: $beneficiaryName));
        $contactName = trim((string) ($user?->name ?? $beneficiaryName));
        $rzpBusinessType = self::mapRazorpayBusinessType($bankData['business_type'] ?? ($school->settings['business_type'] ?? 'trust'));
        $street1 = trim((string) ($bankData['bank_street1'] ?? ($school->address ?: 'Institutional Campus')));
        $city = trim((string) ($bankData['bank_city'] ?? ($school->city ?: 'New Delhi')));
        $state = strtoupper(trim((string) ($bankData['bank_state'] ?? ($school->state ?: 'DELHI'))));
        $postalRaw = preg_replace('/[^0-9]/', '', (string) ($bankData['bank_postal_code'] ?? ($school->postal_code ?: '110001')));
        $postalCode = strlen($postalRaw) === 6 ? $postalRaw : '110001';
        $pan = strtoupper(trim((string) ($bankData['bank_pan'] ?? ($school->settings['bank_pan'] ?? ''))));

        $payload = [
            'email' => $payoutEmail,
            'phone' => $rzpPhone,
            'type' => 'route',
            'tnc_accepted' => true,
            'reference_id' => 'LUM_SCH_' . $school->id . '_' . substr(md5($school->id . '|' . $bankAccountNo . '|' . $bankIfsc), 0, 8),
            'legal_business_name' => $legalName,
            'business_type' => $rzpBusinessType,
            'contact_name' => $contactName,
            'profile' => [
                'category' => 'education',
                'subcategory' => 'schools',
                'addresses' => [
                    'registered' => [
                        'street1' => $street1,
                        'city' => $city,
                        'state' => $state,
                        'postal_code' => $postalCode,
                        'country' => 'IN',
                    ],
                ],
            ],
            'settlement_accounts' => [[
                'method' => 'bank_account',
                'bank_account' => [
                    'account_number' => $bankAccountNo,
                    'beneficiary_name' => $beneficiaryName,
                    'ifsc_code' => $bankIfsc,
                    'code_type' => 'ifsc',
                    'code' => $bankIfsc,
                    'currency' => 'INR',
                    'is_default' => true,
                ],
            ]],
        ];
        if ($pan !== '' && preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
            $payload['legal_info'] = ['pan' => $pan];
        }

        $keyId = $masterConfig['key_id'];
        $keySecret = $masterConfig['key_secret'];
        $response = Http::withBasicAuth($keyId, $keySecret)->timeout(15)->post('https://api.razorpay.com/v2/accounts', $payload);

        if (!$response->successful()) {
            $err = self::extractRazorpayError($response);
            Log::error("GatewayPaymentService: Razorpay v2/accounts rejected School #{$school->id} ({$response->status()}): {$err}");
            throw new DomainException("Razorpay Route could not create Linked Account: {$err}");
        }

        $json = $response->json();
        $accId = (string) ($json['id'] ?? '');
        if (!str_starts_with($accId, 'acc_')) {
            throw new DomainException('Razorpay Route returned an invalid Linked Account identifier.');
        }

        $productId = $json['products'][0]['id'] ?? null;
        $routeStatus = $json['products'][0]['activation_status'] ?? ($json['status'] ?? 'activated');
        if (empty($productId)) {
            $syncResult = self::syncExistingRazorpayLinkedAccount($keyId, $keySecret, $accId, null, $bankAccountNo, $bankIfsc, $beneficiaryName);
            $productId = $syncResult['product_id'];
            $routeStatus = $syncResult['route_status'];
        }

        Log::info("GatewayPaymentService: Provisioned live Razorpay Route v2 account {$accId} (product: {$productId}) for School #{$school->id}");

        return [
            'account_id' => $accId,
            'product_id' => $productId,
            'provision_mode' => 'live_api',
            'route_status' => $routeStatus,
        ];
    }

    private static function findCapturedReceipt(string $paymentId, string $orderId): ?Receipt
    {
        return Receipt::withoutGlobalScopes()
            ->where(function ($q) use ($paymentId, $orderId) {
                $q->where('transaction_reference', $paymentId);
                if ($orderId !== '') {
                    $q->orWhere('notes', 'like', "%{$orderId}%");
                }
            })
            ->first();
    }

    private static function verifyRazorpayPaymentEntity(
        GatewayOrder $order,
        string $orderId,
        string $paymentId,
        string $actualGateway,
        array $masterConfig,
        array $webhookPaymentEntity
    ): ?array {
        $paymentEntity = $webhookPaymentEntity;
        if ($paymentEntity === [] && self::shouldCallLiveRazorpay($masterConfig, $actualGateway)) {
            try {
                $payRes = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                    ->timeout(10)
                    ->get("https://api.razorpay.com/v1/payments/{$paymentId}");
                if ($payRes->successful() && is_array($payRes->json())) {
                    $paymentEntity = $payRes->json();
                } else {
                    return ['status' => 'verification_failed', 'message' => 'Unable to verify captured payment state with Razorpay API.'];
                }
            } catch (Throwable $e) {
                return ['status' => 'verification_failed', 'message' => 'Razorpay payment verification request failed.'];
            }
        }

        if ($paymentEntity === [] || !isset($paymentEntity['status'])) {
            if ($paymentEntity !== [] || (app()->environment('production') && $actualGateway === 'razorpay')) {
                return ['status' => 'verification_failed', 'message' => 'Missing Razorpay payment status during gateway verification.'];
            }
            return null;
        }

        if (strtolower((string) $paymentEntity['status']) !== 'captured') {
            return ['status' => 'verification_failed', 'message' => "Payment {$paymentId} is '{$paymentEntity['status']}', not 'captured'."];
        }

        $decodedOrderPayload = json_decode((string) $order->payload, true) ?: [];
        $expectedGatewayPaise = (int) round((float) ($decodedOrderPayload['gateway_charge_amount'] ?? $order->amount) * 100);
        if (isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] !== $expectedGatewayPaise) {
            return ['status' => 'verification_failed', 'message' => 'Captured gateway payment amount mismatch.'];
        }

        $expectedCurrency = strtoupper((string) ($order->currency ?: 'INR'));
        if (isset($paymentEntity['currency']) && strtoupper((string) $paymentEntity['currency']) !== $expectedCurrency) {
            return ['status' => 'verification_failed', 'message' => 'Captured gateway payment currency mismatch.'];
        }

        if (!empty($paymentEntity['order_id']) && (string) $paymentEntity['order_id'] !== $orderId) {
            return ['status' => 'verification_failed', 'message' => 'Captured gateway payment order_id mismatch.'];
        }

        return null;
    }

    private static function syncLiveRazorpayTransfers(
        GatewayOrder $order,
        int $schoolId,
        string $paymentId,
        array $masterConfig,
        BeneficiaryTransfer $schoolTransfer,
        ?BeneficiaryTransfer $cofounderTransfer
    ): void {
        if (!self::shouldCallLiveRazorpay($masterConfig, (string) $order->gateway) || empty($order->school_razorpay_account_id)) {
            return;
        }

        $decodedPayload = json_decode((string) $order->payload, true) ?: [];
        $attachedOnOrder = !empty($decodedPayload['transfers_attached_on_order']);

        try {
            if ($attachedOnOrder) {
                $trfRes = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                    ->timeout(10)
                    ->get("https://api.razorpay.com/v1/payments/{$paymentId}/transfers");
            } else {
                $liveTransfers = [[
                    'account' => $order->school_razorpay_account_id,
                    'amount' => (int) round((float) $order->school_amount * 100),
                    'currency' => 'INR',
                    'on_hold' => false,
                    'notes' => ['school_id' => (string) $schoolId, 'split_type' => 'school_99_settlement'],
                ]];
                if ((float) $order->cofounder_fee > 0 && !empty($order->cofounder_razorpay_account_id)) {
                    $liveTransfers[] = [
                        'account' => $order->cofounder_razorpay_account_id,
                        'amount' => (int) round((float) $order->cofounder_fee * 100),
                        'currency' => 'INR',
                        'on_hold' => false,
                        'notes' => ['split_type' => 'cofounder_commission'],
                    ];
                }
                $trfRes = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                    ->timeout(10)
                    ->post("https://api.razorpay.com/v1/payments/{$paymentId}/transfers", ['transfers' => $liveTransfers]);
            }

            if (!$trfRes->successful()) {
                $err = self::extractRazorpayError($trfRes);
                self::markTransfersPendingRetry($schoolTransfer, $cofounderTransfer);
                Log::error("GatewayPaymentService: Razorpay Route transfer sync failed for Payment {$paymentId}: {$err}");
                return;
            }

            foreach ($trfRes->json('items') ?: [] as $item) {
                if (empty($item['recipient']) || empty($item['id'])) {
                    continue;
                }
                if ($item['recipient'] === $order->school_razorpay_account_id) {
                    $schoolTransfer->update(['gateway_transfer_id' => $item['id']]);
                } elseif ($cofounderTransfer && $item['recipient'] === $order->cofounder_razorpay_account_id) {
                    $cofounderTransfer->update(['gateway_transfer_id' => $item['id']]);
                }
            }
        } catch (Throwable $e) {
            self::markTransfersPendingRetry($schoolTransfer, $cofounderTransfer);
            Log::error('GatewayPaymentService: Live Razorpay Route transfer exception: ' . $e->getMessage());
        }
    }

    private static function markTransfersPendingRetry(BeneficiaryTransfer $schoolTransfer, ?BeneficiaryTransfer $cofounderTransfer): void
    {
        $schoolTransfer->update(['status' => 'pending_retry']);
        if ($cofounderTransfer) {
            $cofounderTransfer->update(['status' => 'pending_retry']);
        }
    }

    private static function verifyWebhookRequestSignature(string $gateway, array $payload, ?string $signature, string $webhookSecret): ?array
    {
        if ($gateway === 'razorpay') {
            if ($webhookSecret === '' || !$signature) {
                return ['status' => 'verification_failed', 'message' => 'Missing webhook secret or signature.'];
            }
            $rawBody = request() ? (string) request()->getContent() : json_encode($payload);
            if (!hash_equals(hash_hmac('sha256', $rawBody, $webhookSecret), (string) $signature)) {
                return ['status' => 'verification_failed', 'message' => 'Invalid Razorpay webhook signature.'];
            }
            return null;
        }

        if ($gateway === 'cashfree') {
            $cashfreeSecret = (string) config('services.cashfree.secret_key', '');
            $timestamp = request() ? (string) request()->header('x-webhook-timestamp', '') : '';
            if ($cashfreeSecret === '' || !$signature || $timestamp === '' || !is_numeric($timestamp) || abs(time() - (int) $timestamp) > 300) {
                return ['status' => 'verification_failed', 'message' => 'Missing or stale Cashfree webhook timestamp, secret, or signature.'];
            }
            $rawBody = request() ? (string) request()->getContent() : json_encode($payload);
            $expectedCfSig = base64_encode(hash_hmac('sha256', $timestamp . $rawBody, $cashfreeSecret, true));
            if (!hash_equals($expectedCfSig, (string) $signature)) {
                return ['status' => 'verification_failed', 'message' => 'Invalid Cashfree webhook signature.'];
            }
            return null;
        }

        return ['status' => 'verification_failed', 'message' => 'Unsupported webhook gateway.'];
    }

    private static function handleRouteTransferWebhook(string $event, array $payload): array
    {
        $transferEntity = $payload['payload']['transfer']['entity'] ?? [];
        $transferId = $transferEntity['id'] ?? null;
        $recipientAccount = $transferEntity['recipient'] ?? null;
        $settlementStatus = $transferEntity['settlement_status'] ?? null;
        $amountPaise = $transferEntity['amount'] ?? 0;
        $amountInr = $amountPaise > 0 ? ((float) $amountPaise / 100) : 0;

        $bTransfer = $transferId
            ? BeneficiaryTransfer::where('gateway_transfer_id', $transferId)->latest()->first()
            : ($recipientAccount
                ? BeneficiaryTransfer::where('destination_account_id', $recipientAccount)->whereIn('status', ['pending', 'pending_retry'])->latest()->first()
                : null);

        if (!$bTransfer) {
            return ['status' => 'acknowledged', 'type' => 'route_transfer', 'message' => 'No matching transfer record found'];
        }

        if ($event === 'transfer.failed' && $bTransfer->status === 'settled') {
            return ['status' => 'ignored', 'type' => 'route_transfer', 'message' => 'Cannot regress settled transfer.'];
        }

        $newStatus = $event === 'transfer.failed' ? 'failed' : ($settlementStatus === 'settled' ? 'settled' : 'transferred');
        $bTransfer->update([
            'status' => $newStatus,
            'gateway_transfer_id' => $transferId ?: $bTransfer->gateway_transfer_id,
            'settled_at' => $newStatus === 'settled' ? now() : ($bTransfer->settled_at ?: now()),
        ]);

        $resolvedSchoolId = $bTransfer->receipt?->school_id
            ?: ($recipientAccount ? School::where('razorpay_account_id', $recipientAccount)->value('id') : null);

        CredentialAuditLog::log([
            'performed_by' => self::resolveAuditActorId($resolvedSchoolId ? (int) $resolvedSchoolId : null),
            'school_id' => $resolvedSchoolId,
            'action' => 'razorpay_route_transfer_webhook_processed',
            'target_user_type' => 'school_owner',
            'target_user_name' => 'Razorpay Webhook',
            'target_user_email' => 'route@razorpay.com',
            'details' => "Razorpay Route Transfer {$transferId} ({$newStatus}) processed for account {$recipientAccount}. Amount: ₹{$amountInr}.",
        ]);

        return [
            'status' => 'handled',
            'type' => 'route_transfer',
            'transfer_id' => $transferId,
            'transfer_status' => $newStatus,
        ];
    }

    private static function handleSettlementWebhook(array $payload): array
    {
        $settlementEntity = $payload['payload']['settlement']['entity'] ?? ($payload['payload']['payout']['entity'] ?? []);
        $settlementId = $settlementEntity['id'] ?? null;
        $utr = $settlementEntity['utr'] ?? null;
        $amount = isset($settlementEntity['amount']) ? ((float) $settlementEntity['amount'] / 100) : null;
        $recipientAccount = $settlementEntity['account_id'] ?? ($settlementEntity['recipient'] ?? null);

        if ($recipientAccount) {
            $pendingTransfers = BeneficiaryTransfer::where('destination_account_id', $recipientAccount)
                ->whereIn('status', ['transferred', 'pending'])
                ->orderBy('id')
                ->get();

            $remainingBudget = $amount;
            $settledIds = [];
            foreach ($pendingTransfers as $pt) {
                if ($remainingBudget !== null && $remainingBudget <= 0.009) {
                    break;
                }
                if ($remainingBudget !== null && ((float) $pt->amount > ($remainingBudget + 0.01))) {
                    break;
                }
                $settledIds[] = $pt->id;
                if ($remainingBudget !== null) {
                    $remainingBudget = round($remainingBudget - (float) $pt->amount, 2);
                }
            }

            if ($settledIds !== []) {
                BeneficiaryTransfer::whereIn('id', $settledIds)->update([
                    'status' => 'settled',
                    'settled_at' => now(),
                ]);
            }

            $resolvedSchoolId = School::where('razorpay_account_id', $recipientAccount)->value('id')
                ?: $pendingTransfers->first()?->receipt?->school_id;

            CredentialAuditLog::log([
                'performed_by' => self::resolveAuditActorId($resolvedSchoolId ? (int) $resolvedSchoolId : null),
                'school_id' => $resolvedSchoolId,
                'action' => 'razorpay_settlement_processed',
                'target_user_type' => 'school_owner',
                'target_user_name' => 'Razorpay Settlement Engine',
                'target_user_email' => 'settlements@razorpay.com',
                'details' => "Razorpay RBI Bank Settlement {$settlementId} marked settled for account {$recipientAccount}. UTR: {$utr}. Amount: ₹{$amount}.",
            ]);
        }

        return [
            'status' => 'handled',
            'type' => 'settlement_processed',
            'settlement_id' => $settlementId,
            'utr' => $utr,
        ];
    }

    private static function resolveAuditActorId(?int $schoolId): int
    {
        return User::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->orderBy('id')
            ->value('id') ?: (User::withoutGlobalScopes()->orderBy('id')->value('id') ?: 1);
    }
}
