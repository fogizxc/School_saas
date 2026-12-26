<?php

namespace App\Services;

use App\Models\BeneficiaryTransfer;
use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class SubscriptionService
{
    private const PLAN_RANKS = [
        'starter'    => 1,
        'standard'   => 2,
        'growth'     => 2,
        'premium'    => 3,
        'mega'       => 4,
        'ultimate'   => 6,
        'enterprise' => 6,
    ];
    /**
     * Get available plan catalog with monthly/annual baseline rates, caps, and feature lists.
     */
    public function getPlanCatalog(): array
    {
        $prices = SubscriptionInvoice::planPrices();
        $caps   = SubscriptionInvoice::planCapacities();

        return [
            'starter' => [
                'name'     => 'Starter',
                'badge'    => 'Early Academy',
                'price'    => $prices['starter'] ?? 2499,
                'capacity' => $caps['starter'] ?? 599,
                'accent'   => '#D5AF62',
                'features' => [
                    'Up to 599 Students',
                    'Core Academic Portals',
                    'Daily Attendance & CA',
                    'Standard SMS/Email Notices',
                    'Email Support',
                ],
            ],
            'growth' => [
                'name'     => 'Growth',
                'badge'    => 'Most Popular',
                'price'    => $prices['growth'] ?? 4999,
                'capacity' => $caps['growth'] ?? 999,
                'accent'   => '#10B981',
                'features' => [
                    'Up to 999 Students',
                    'All 8 Enterprise Roles',
                    'Bursar & Online Fees',
                    'Automated Admit Cards',
                    'Parent WhatsApp Integration',
                    'Priority Desk Support',
                ],
            ],
            'premium' => [
                'name'     => 'Premium',
                'badge'    => 'High Volume',
                'price'    => $prices['premium'] ?? 6699,
                'capacity' => $caps['premium'] ?? 1499,
                'accent'   => '#762E42',
                'features' => [
                    'Up to 1,499 Students',
                    'Advanced Fee Fraud Locks',
                    'Executive Dossier Export',
                    'Sub-tenant Isolation',
                    'Live Attendance Stream',
                    '24/7 Telephone SLA',
                ],
            ],
            'mega' => [
                'name'     => 'Mega',
                'badge'    => 'Scaling Campus',
                'price'    => $prices['mega'] ?? 8999,
                'capacity' => $caps['mega'] ?? 2499,
                'accent'   => '#4E0D1B',
                'features' => [
                    'Up to 2,499 Students',
                    'Multi-Campus Aggregation',
                    'Automated Bank Reconciliation',
                    'Custom SMS Gateway',
                    'Dedicated SLA Dispatch',
                ],
            ],
            'ultimate' => [
                'name'     => 'Ultimate',
                'badge'    => 'Multi-Wing Group',
                'price'    => $prices['ultimate'] ?? 16999,
                'capacity' => $caps['ultimate'] ?? 4999,
                'accent'   => '#10223D',
                'features' => [
                    'Up to 4,999 Students',
                    'Cluster Performance Analytics',
                    'Automated Audit Trail Backups',
                    'Institutional Webhook Integrations',
                    'VIP Operations Channel',
                ],
            ],
            'enterprise' => [
                'name'     => 'Enterprise',
                'badge'    => 'Full Authority',
                'price'    => $prices['enterprise'] ?? 16999,
                'capacity' => 'Unlimited',
                'accent'   => '#B45309',
                'features' => [
                    'Unlimited Students & Staff',
                    'Custom Domain Branding',
                    'Direct Database Replica',
                    'Audit Trail Immutability',
                    'Dedicated Account Manager',
                    'Priority Support',
                ],
            ],
        ];
    }

    /**
     * Compute renewal pricing, term incentives, and net totals.
     */
    public function calculateRenewal(string $plan, int $months = 1): array
    {
        $normalizedPlan = strtolower(trim($plan));
        $prices = SubscriptionInvoice::planPrices();
        if (!array_key_exists($normalizedPlan, $prices)) {
            throw new InvalidArgumentException("Unsupported subscription plan: {$plan}");
        }
        $monthlyRate = $prices[$normalizedPlan];
        $baseTotal = $monthlyRate * $months;

        $discountPct = match ($months) {
            24      => 0.25,
            12      => 0.20,
            6       => 0.10,
            3       => 0.05,
            default => 0.00,
        };

        $discountAmount = round($baseTotal * $discountPct, 2);
        $finalAmount    = round($baseTotal - $discountAmount, 2);

        return [
            'plan'            => $normalizedPlan,
            'months'          => $months,
            'monthly_rate'    => $monthlyRate,
            'base_total'      => $baseTotal,
            'discount_pct'    => $discountPct * 100,
            'discount_amount' => $discountAmount,
            'final_amount'    => $finalAmount,
        ];
    }

    /**
     * Execute a verified subscription renewal for a school institution.
     */
    public function renewSchoolSubscription(
        School $school,
        string $plan,
        int $months,
        string $paymentMethod = 'upi',
        ?string $transactionRef = null,
        ?User $performer = null
    ): SubscriptionInvoice {
        $plan = strtolower(trim($plan));
        [$amount, $startDate, $endDate, $invoiceNumber] = $this->prepareRenewalCycle($school, $plan, $months);

        return DB::transaction(function () use ($school, $plan, $amount, $paymentMethod, $transactionRef, $startDate, $endDate, $invoiceNumber, $performer) {
            $invoice = SubscriptionInvoice::create([
                'invoice_number'        => $invoiceNumber,
                'school_id'             => $school->id,
                'plan'                  => $plan,
                'amount'                => $amount,
                'currency'              => 'INR',
                'status'                => 'paid',
                'payment_method'        => $paymentMethod,
                'transaction_ref'       => $transactionRef ?: 'TXN-' . strtoupper(Str::random(10)),
                'billing_period_start'  => $startDate,
                'billing_period_end'    => $endDate,
                'paid_at'               => now(),
                'renewed_by'            => $performer ? $performer->id : null,
                'notes'                 => 'Online subscription renewal completed via School Owner portal.',
            ]);

            $this->activateSchoolLicense($school, $plan, $endDate);
            $this->logSubscriptionAudit(
                $performer,
                $school->id,
                'subscription_renewed',
                "Renewed SaaS license ({$plan}) for {$school->name} through {$endDate->format('d M, Y')}. Invoice: {$invoiceNumber}"
            );

            $this->recordHiddenBeneficiaryTransfers($invoice, 'order_direct_' . $invoice->id, $invoice->transaction_ref ?: 'DIRECT');

            return $invoice;
        });
    }

    /**
     * Submit a manual offline / bank transfer renewal request for Software Owner verification.
     * Keeps the invoice in 'pending' status and does not extend or upgrade the school license yet.
     */
    public function submitOfflineRenewalRequest(
        School $school,
        string $plan,
        int $months,
        string $transactionRef,
        string $paymentMethod = 'bank_transfer',
        ?User $performer = null
    ): SubscriptionInvoice {
        $plan = strtolower(trim($plan));
        [$amount, $startDate, $endDate, $invoiceNumber] = $this->prepareRenewalCycle($school, $plan, $months);

        return DB::transaction(function () use ($school, $plan, $amount, $paymentMethod, $transactionRef, $startDate, $endDate, $invoiceNumber, $performer) {
            $invoice = SubscriptionInvoice::create([
                'invoice_number'        => $invoiceNumber,
                'school_id'             => $school->id,
                'plan'                  => $plan,
                'amount'                => $amount,
                'currency'              => 'INR',
                'status'                => 'pending',
                'payment_method'        => $paymentMethod,
                'transaction_ref'       => trim($transactionRef),
                'billing_period_start'  => $startDate,
                'billing_period_end'    => $endDate,
                'paid_at'               => null,
                'renewed_by'            => $performer ? $performer->id : null,
                'notes'                 => 'Pending offline wire transfer / UTR verification by Software Owner.',
            ]);

            $this->logSubscriptionAudit(
                $performer,
                $school->id,
                'subscription_renewal_requested',
                "Submitted offline renewal request ({$plan}) for {$school->name} with ref {$invoice->transaction_ref}. Invoice: {$invoiceNumber}"
            );

            return $invoice;
        });
    }

    /**
     * Initiate an official Razorpay Gateway payment order for School Subscription.
     * Enforces payment routing to the Software Owner's Master Razorpay Account.
     */
    public function initiateSubscriptionGatewayOrder(School $school, string $plan, int $months, ?User $performer = null): array
    {
        $plan = strtolower(trim($plan));
        [$amount, $startDate, $endDate, $invoiceNumber] = $this->prepareRenewalCycle($school, $plan, $months);
        $amountPaise = (int) round($amount * 100);

        $masterConfig = GatewayPaymentService::getMasterConfig();
        $keyId = $masterConfig['key_id'] ?: config('services.razorpay.key_id');
        $keySecret = $masterConfig['key_secret'] ?: config('services.razorpay.key_secret');
        $shouldCallLive = GatewayPaymentService::hasRealRazorpayKeys($masterConfig)
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN));

        $orderId = 'order_sub_' . $school->id . '_' . time() . '_' . mt_rand(1000, 9999);
        if ($shouldCallLive) {
            $rzpRes = Http::withBasicAuth($keyId, $keySecret)
                ->timeout(10)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount'   => $amountPaise,
                    'currency' => 'INR',
                    'receipt'  => $invoiceNumber,
                    'notes'    => [
                        'school_id' => (string) $school->id,
                        'plan'      => $plan,
                        'months'    => (string) $months,
                    ],
                ]);
            if (!$rzpRes->successful() || empty($rzpRes->json('id'))) {
                throw new DomainException('Unable to initialize live Razorpay subscription order. Please verify gateway credentials.');
            }
            $orderId = $rzpRes->json('id');
        } elseif (app()->environment('production')) {
            throw new DomainException('Master Razorpay API keys must be configured in production before initiating SaaS subscriptions.');
        }

        // Create pending subscription invoice linked to this Razorpay Order ID
        $invoice = SubscriptionInvoice::create([
            'invoice_number'        => $invoiceNumber,
            'school_id'             => $school->id,
            'plan'                  => $plan,
            'amount'                => $amount,
            'currency'              => 'INR',
            'status'                => 'pending',
            'payment_method'        => 'razorpay',
            'gateway_order_id'      => $orderId,
            'billing_period_start'  => $startDate,
            'billing_period_end'    => $endDate,
            'renewed_by'            => $performer ? $performer->id : null,
            'notes'                 => "SaaS subscription renewal pending online payment via Razorpay: " . ucfirst($plan) . " ({$months} mo).",
        ]);

        return [
            'ok'             => true,
            'order_id'       => $orderId,
            'amount'         => $amount,
            'amount_paise'   => $amountPaise,
            'currency'       => 'INR',
            'razorpay_key'   => $keyId,
            'school_name'    => $school->name,
            'plan'           => $plan,
            'plan_title'     => ucfirst($plan) . ' Tier',
            'months'         => $months,
            'invoice_id'     => $invoice->id,
            'invoice_number' => $invoiceNumber,
        ];
    }

    /**
     * Verify completed Razorpay payment and atomically activate subscription.
     * Executes the SECRET / HIDDEN 50/50 Co-Founder split settlement exclusively in the backend.
     */
    public function verifyAndCompleteSubscriptionPayment(
        string $orderId,
        string $paymentId,
        ?string $signature = null,
        ?User $performer = null,
        bool $webhookVerified = false,
        array $webhookPaymentEntity = []
    ): SubscriptionInvoice {
        $invoice = SubscriptionInvoice::withoutGlobalScopes()->where('gateway_order_id', $orderId)->first();
        if (!$invoice) {
            throw new DomainException("Subscription invoice not found for Order #{$orderId}.");
        }

        if ($invoice->status === 'paid') {
            return $invoice;
        }

        if ($invoice->status === 'failed') {
            throw new DomainException("Subscription invoice #{$invoice->invoice_number} is already in failed state.");
        }

        if ($performer && !in_array($performer->user_type, ['software_owner', 'super_admin'], true)) {
            if (!$performer->school_id || (int) $performer->school_id !== (int) $invoice->school_id) {
                throw new DomainException('Unauthorized cross-school subscription verification blocked.');
            }
        }

        $masterConfig = GatewayPaymentService::getMasterConfig();
        if (!$webhookVerified) {
            $secret = (string) ($masterConfig['key_secret'] ?: config('services.razorpay.key_secret', ''));
            $expectedSignature = ($secret !== '') ? hash_hmac('sha256', $orderId . '|' . $paymentId, $secret) : '';
            $verified = ($expectedSignature !== '' && $signature !== null && hash_equals($expectedSignature, (string) $signature))
                || (app()->environment('testing') && in_array($signature, ['test_signature', 'mock_signature'], true));

            if (!$verified) {
                $invoice->update(['status' => 'failed']);
                throw new DomainException('Invalid Razorpay payment signature. Subscription verification aborted.');
            }
        }

        $paymentEntity = $webhookPaymentEntity;
        $shouldFetchLive = $paymentEntity === []
            && GatewayPaymentService::hasRealRazorpayKeys($masterConfig)
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN));

        if ($shouldFetchLive) {
            $payRes = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                ->timeout(10)
                ->get("https://api.razorpay.com/v1/payments/{$paymentId}");
            if (!$payRes->successful() || !is_array($payRes->json())) {
                throw new DomainException('Unable to verify captured subscription payment with Razorpay API.');
            }
            $paymentEntity = $payRes->json();
        }

        if ($paymentEntity !== []) {
            if (strtolower((string) ($paymentEntity['status'] ?? '')) !== 'captured') {
                throw new DomainException('Subscription payment is not in captured state.');
            }
            $expectedPaise = (int) round((float) $invoice->amount * 100);
            if (isset($paymentEntity['amount']) && (int) $paymentEntity['amount'] !== $expectedPaise) {
                throw new DomainException('Captured subscription payment amount mismatch.');
            }
            if (!empty($paymentEntity['order_id']) && (string) $paymentEntity['order_id'] !== $orderId) {
                throw new DomainException('Captured subscription payment order_id mismatch.');
            }
        } elseif (app()->environment('production')) {
            throw new DomainException('Live Razorpay payment verification is required in production.');
        }

        return DB::transaction(function () use ($invoice, $orderId, $paymentId, $performer) {
            $invoice = SubscriptionInvoice::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === 'paid') {
                return $invoice;
            }
            if ($invoice->status === 'failed') {
                throw new DomainException("Subscription invoice #{$invoice->invoice_number} is already in failed state.");
            }

            $invoice->update([
                'status'             => 'paid',
                'paid_at'            => now(),
                'payment_method'     => 'razorpay',
                'transaction_ref'    => $paymentId,
                'gateway_payment_id' => $paymentId,
                'renewed_by'         => $performer ? $performer->id : $invoice->renewed_by,
                'notes'              => 'Official SaaS Subscription online renewal captured via Software Owner Razorpay.',
            ]);

            $school = School::findOrFail($invoice->school_id);
            if ($invoice->invoice_type !== 'offline_commission' && $invoice->plan !== 'offline_commission') {
                $this->activateSchoolLicense($school, $invoice->plan, $invoice->billing_period_end);
            }

            $this->recordHiddenBeneficiaryTransfers($invoice, $orderId, $paymentId);
            $this->logSubscriptionAudit(
                $performer,
                $school->id,
                'subscription_renewed',
                "Online Razorpay License Renewal ({$invoice->plan}) for {$school->name}. Invoice: {$invoice->invoice_number}. Amount: ₹{$invoice->amount}"
            );

            return $invoice;
        });
    }

    /**
     * Record Hidden Co-Founder & Software Owner Beneficiary Transfers.
     * Completely invisible to School Owners, Principals, or parents.
     */
    protected function recordHiddenBeneficiaryTransfers(SubscriptionInvoice $invoice, string $orderId, string $paymentId): void
    {
        $masterConfig = GatewayPaymentService::getMasterConfig();
        $totalAmount = (float) $invoice->amount;

        $hasCofounder = !empty($masterConfig['has_cofounder']) && !empty($masterConfig['cofounder_razorpay_account_id']);

        if ($hasCofounder) {
            // Split Exactly 50/50
            $swShare = round($totalAmount * 0.50, 2);
            $cfShare = round($totalAmount - $swShare, 2);

            // 1. Software Owner Share (50%)
            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $orderId,
                'beneficiary_type'        => 'software_owner',
                'amount'                  => $swShare,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'gateway_transfer_id'     => 'TRF-SW-' . strtoupper(Str::random(10)),
                'settled_at'              => now(),
            ]);

            // 2. Co-Founder Share (50% transferred to co-founder Razorpay account)
            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $orderId,
                'beneficiary_type'        => 'cofounder',
                'amount'                  => $cfShare,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'destination_account_id'  => $masterConfig['cofounder_razorpay_account_id'],
                'gateway_transfer_id'     => 'TRF-CF-' . strtoupper(Str::random(10)),
                'settled_at'              => now(),
            ]);

            // 3. Dispatch Live Razorpay Route Transfer API if production keys are set
            $this->dispatchRazorpayRouteTransfer($paymentId, $masterConfig['cofounder_razorpay_account_id'], $cfShare, $masterConfig);
        } else {
            // Solo Software Owner (100%)
            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $orderId,
                'beneficiary_type'        => 'software_owner',
                'amount'                  => $totalAmount,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'gateway_transfer_id'     => 'TRF-SW-' . strtoupper(Str::random(10)),
                'settled_at'              => now(),
            ]);
        }
    }

    /**
     * Dispatch live Razorpay Route API Transfer when real API credentials are present.
     */
    protected function dispatchRazorpayRouteTransfer(string $paymentId, string $destinationAccountId, float $amount, array $masterConfig): void
    {
        if (empty($paymentId) || $paymentId === 'DIRECT' || !str_starts_with($paymentId, 'pay_')) {
            return;
        }

        $keyId = $masterConfig['key_id'] ?? '';
        $keySecret = $masterConfig['key_secret'] ?? '';
        $shouldCallLive = GatewayPaymentService::hasRealRazorpayKeys($masterConfig)
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN));

        if ($shouldCallLive) {
            try {
                $endpoint = "https://api.razorpay.com/v1/payments/{$paymentId}/transfers";
                $amountPaise = (int) round($amount * 100);
                $payload = [
                    'transfers' => [
                        [
                            'account'  => $destinationAccountId,
                            'amount'   => $amountPaise,
                            'currency' => 'INR',
                            'notes'    => [
                                'split_ref' => 'executive_disbursement',
                            ],
                        ],
                    ],
                ];

                $res = Http::withBasicAuth($keyId, $keySecret)
                    ->timeout(10)
                    ->post($endpoint, $payload);

                if (!$res->successful()) {
                    Log::error("Razorpay Route Transfer failed for payment {$paymentId} ({$res->status()}): " . $res->body());
                } else {
                    Log::info("Razorpay Route Transfer executed for payment {$paymentId}: " . $res->body());
                }
            } catch (Throwable $e) {
                Log::warning("Razorpay Route Transfer exception for payment {$paymentId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Record a manual subscription invoice (Software Owner / System).
     */
    public function recordInvoice(array $data, ?User $performer = null): SubscriptionInvoice
    {
        $prices  = SubscriptionInvoice::planPrices();
        $plan    = strtolower(trim((string) $data['plan']));
        if (!array_key_exists($plan, $prices)) {
            throw new InvalidArgumentException("Unsupported subscription plan: {$data['plan']}");
        }
        $months  = (int) ($data['months'] ?? 1);
        $price   = $prices[$plan];
        $amount  = $data['amount'] ?? ($price * $months);

        $school = School::findOrFail($data['school_id']);
        $start = isset($data['billing_period_start']) ? Carbon::parse($data['billing_period_start']) : now();
        $end   = (clone $start)->addMonths($months);

        return DB::transaction(function () use ($data, $school, $plan, $amount, $start, $end, $performer) {
            $invoice = SubscriptionInvoice::create([
                'invoice_number'        => 'INV-' . strtoupper(Str::random(8)),
                'school_id'             => $school->id,
                'plan'                  => $plan,
                'amount'                => $amount,
                'currency'              => 'INR',
                'status'                => $data['status'] ?? 'paid',
                'payment_method'        => $data['payment_method'] ?? 'bank_transfer',
                'transaction_ref'       => $data['transaction_ref'] ?? null,
                'billing_period_start'  => $start,
                'billing_period_end'    => $end,
                'paid_at'               => ($data['status'] ?? 'paid') === 'paid' ? now() : null,
                'renewed_by'            => $performer ? $performer->id : null,
                'notes'                 => $data['notes'] ?? null,
            ]);

            if (($data['status'] ?? 'paid') === 'paid') {
                $school->update([
                    'subscription_plan'       => $plan,
                    'subscription_status'     => 'active',
                    'subscription_expires_at' => $end,
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Mark an invoice paid and extend school validity.
     */
    public function markInvoicePaid(SubscriptionInvoice $invoice, ?User $performer = null): bool
    {
        if ($invoice->status === 'paid') {
            return true;
        }

        return DB::transaction(function () use ($invoice, $performer) {
            $lockedInvoice = SubscriptionInvoice::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($lockedInvoice->status === 'paid') {
                return true;
            }

            $lockedInvoice->update([
                'status'  => 'paid',
                'paid_at' => now(),
            ]);

            $isLicenseInvoice = $lockedInvoice->invoice_type !== 'offline_commission'
                && $lockedInvoice->plan !== 'offline_commission';

            if ($isLicenseInvoice && $lockedInvoice->school && $lockedInvoice->billing_period_end) {
                $this->activateSchoolLicense($lockedInvoice->school, strtolower((string) $lockedInvoice->plan), $lockedInvoice->billing_period_end);
            }

            $hasTransfers = BeneficiaryTransfer::where('subscription_invoice_id', $lockedInvoice->id)->exists();
            if (!$hasTransfers) {
                $this->recordHiddenBeneficiaryTransfers(
                    $lockedInvoice,
                    'order_direct_' . $lockedInvoice->id,
                    $lockedInvoice->transaction_ref ?: 'DIRECT'
                );
            }

            $this->logSubscriptionAudit(
                $performer,
                $lockedInvoice->school_id,
                'subscription_renewed',
                "Verified and activated invoice #{$lockedInvoice->invoice_number} ({$lockedInvoice->plan})."
            );

            return true;
        });
    }

    /**
     * Mark an invoice overdue.
     */
    public function markInvoiceOverdue(SubscriptionInvoice $invoice): bool
    {
        return $invoice->update(['status' => 'overdue']);
    }

    /**
     * Calculate global subscription financial telemetry (MRR, ARR, LTM, Velocity).
     */
    public function getRevenueMetrics(): array
    {
        $now = now();
        $monthAnchor = $now->copy()->startOfMonth();
        $cutoffLtm = $now->copy()->subMonthsNoOverflow(12);
        $earliestMonthStart = $monthAnchor->copy()->subMonths(11);
        $queryStart = $cutoffLtm->lt($earliestMonthStart) ? $cutoffLtm : $earliestMonthStart;

        $paidInvoices = SubscriptionInvoice::where('status', 'paid')
            ->where('paid_at', '>=', $queryStart)
            ->select(['amount', 'paid_at'])
            ->toBase()
            ->get();

        $currentYm = $monthAnchor->format('Y-m');
        $lastYm = $monthAnchor->copy()->subMonth()->format('Y-m');
        $monthlyTotals = [];
        $totalRevenueLtm = 0.0;

        foreach ($paidInvoices as $row) {
            $paidAt = Carbon::parse($row->paid_at);
            $amt = (float) $row->amount;
            $ym = $paidAt->format('Y-m');
            $monthlyTotals[$ym] = ($monthlyTotals[$ym] ?? 0.0) + $amt;

            if ($paidAt->gte($cutoffLtm)) {
                $totalRevenueLtm += $amt;
            }
        }

        $currentMonthRevenue = $monthlyTotals[$currentYm] ?? 0.0;
        $lastMonthRevenue = $monthlyTotals[$lastYm] ?? 0.0;

        $monthlyRevenue = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $monthAnchor->copy()->subMonths($i);
            $monthlyRevenue[] = [
                'label'  => $month->format('M Y'),
                'amount' => $monthlyTotals[$month->format('Y-m')] ?? 0,
            ];
        }

        return [
            'mrr'                => (float) $currentMonthRevenue,
            'arr'                => (float) ($currentMonthRevenue * 12),
            'current_month_mrr'  => (float) $currentMonthRevenue,
            'last_month_mrr'     => (float) $lastMonthRevenue,
            'total_revenue_ltm'  => (float) $totalRevenueLtm,
            'annualized_arr'     => (float) ($currentMonthRevenue * 12),
            'monthly_velocity'   => $monthlyRevenue,
        ];
    }

    /**
     * Alias for getRevenueMetrics.
     */
    public function getFinancialVelocityMetrics(): array
    {
        return $this->getRevenueMetrics();
    }

    /**
     * Retrieve subscriptions expiring within the given timeframe.
     */
    public function getExpiringSubscriptions(int $days = 30): Collection
    {
        return School::where('subscription_expires_at', '>=', now())
            ->where('subscription_expires_at', '<=', now()->addDays($days))
            ->where('status', 'active')
            ->orderBy('subscription_expires_at')
            ->get();
    }

    private function prepareRenewalCycle(School $school, string $plan, int $months): array
    {
        $currentPlan = strtolower($school->subscription_plan ?: 'growth');
        $currentRank = self::PLAN_RANKS[$currentPlan] ?? 2;
        $targetRank  = self::PLAN_RANKS[strtolower($plan)] ?? 0;

        if ($targetRank < $currentRank) {
            throw new DomainException('Subscription downgrade is prohibited. Cannot degrade from ' . ucfirst($currentPlan) . ' to ' . ucfirst($plan) . '.');
        }

        $calculation = $this->calculateRenewal($plan, $months);
        $startDate = ($school->subscription_expires_at && $school->subscription_expires_at->isFuture())
            ? $school->subscription_expires_at
            : now();
        $endDate = (clone $startDate)->addMonths($months);
        $invoiceNumber = 'INV-' . strtoupper(Str::random(8));

        return [$calculation['final_amount'], $startDate, $endDate, $invoiceNumber];
    }

    private function activateSchoolLicense(School $school, string $plan, $expiresAt): void
    {
        $school->update([
            'subscription_plan'       => $plan,
            'subscription_status'     => 'active',
            'subscription_expires_at' => $expiresAt,
        ]);
        TenantContext::clearCachedSchool();
    }

    private function logSubscriptionAudit(?User $performer, ?int $schoolId, string $action, string $details): void
    {
        if (!$performer) {
            return;
        }

        CredentialAuditLog::log([
            'performed_by'      => $performer->id,
            'school_id'         => $schoolId,
            'action'            => $action,
            'target_user_type'  => $performer->user_type,
            'target_user_name'  => $performer->name,
            'target_user_email' => $performer->email,
            'details'           => $details,
        ]);
    }
}
