<?php

namespace App\Services;

use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\CredentialAuditLog;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionService
{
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
                    'Chancellor VIP Hotline',
                ],
            ],
        ];
    }

    /**
     * Compute renewal pricing, term incentives, and net totals.
     */
    public function calculateRenewal(string $plan, int $months = 1): array
    {
        $prices = SubscriptionInvoice::planPrices();
        $monthlyRate = $prices[$plan] ?? 4999;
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
            'plan'            => $plan,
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
        $calculation = $this->calculateRenewal($plan, $months);
        $amount = $calculation['final_amount'];

        $startDate = ($school->subscription_expires_at && $school->subscription_expires_at->isFuture())
            ? $school->subscription_expires_at
            : now();

        $endDate = (clone $startDate)->addMonths($months);
        $invoiceNumber = 'INV-' . strtoupper(Str::random(8));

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
                'notes'                 => 'Online institutional license renewal processed via Chancellor portal.',
            ]);

            $school->update([
                'subscription_plan'       => $plan,
                'subscription_status'     => 'active',
                'subscription_expires_at' => $endDate,
            ]);

            if ($performer) {
                CredentialAuditLog::log([
                    'performed_by'      => $performer->id,
                    'school_id'         => $school->id,
                    'action'            => 'subscription_renewed',
                    'target_user_type'  => $performer->user_type,
                    'target_user_name'  => $performer->name,
                    'target_user_email' => $performer->email,
                    'details'           => "Renewed SaaS license ({$plan}) for {$school->name} through {$endDate->format('d M, Y')}. Invoice: {$invoiceNumber}",
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Record a manual subscription invoice (Software Owner / System).
     */
    public function recordInvoice(array $data, ?User $performer = null): SubscriptionInvoice
    {
        $prices  = SubscriptionInvoice::planPrices();
        $plan    = $data['plan'];
        $months  = (int) ($data['months'] ?? 1);
        $price   = $prices[$plan] ?? 4999;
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

        return DB::transaction(function () use ($invoice) {
            $invoice->update([
                'status'  => 'paid',
                'paid_at' => now(),
            ]);

            if ($invoice->school && $invoice->billing_period_end) {
                $invoice->school->update([
                    'subscription_plan'       => $invoice->plan,
                    'subscription_status'     => 'active',
                    'subscription_expires_at' => $invoice->billing_period_end,
                ]);
            }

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
        $currentMonthRevenue = SubscriptionInvoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $lastMonthRevenue = SubscriptionInvoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->subMonth()->month)
            ->whereYear('paid_at', now()->subMonth()->year)
            ->sum('amount');

        $totalRevenueLtm = SubscriptionInvoice::where('status', 'paid')
            ->where('paid_at', '>=', now()->subMonths(12))
            ->sum('amount');

        $arr = $currentMonthRevenue * 12;

        $monthlyRevenue = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyRevenue[] = [
                'label'  => $month->format('M Y'),
                'amount' => SubscriptionInvoice::where('status', 'paid')
                    ->whereMonth('paid_at', $month->month)
                    ->whereYear('paid_at', $month->year)
                    ->sum('amount'),
            ];
        }

        return [
            'current_month_mrr'  => (float) $currentMonthRevenue,
            'last_month_mrr'     => (float) $lastMonthRevenue,
            'total_revenue_ltm'  => (float) $totalRevenueLtm,
            'annualized_arr'     => (float) $arr,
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
}
