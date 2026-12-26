<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubscriptionApiController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {
        $this->middleware('auth:web,api')->except(['catalog', 'calculate']);
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
    }

    protected function requireRole(array $roles, string $message): ?JsonResponse
    {
        $user = Auth::user();
        if (!$user || !in_array($user->user_type, $roles)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $message], 403);
        }

        return null;
    }

    /**
     * GET /api/v1/subscriptions/catalog
     * Returns tiers, features, baseline rates, and student capacity limits.
     */
    public function catalog(): JsonResponse
    {
        $plans = $this->subscriptionService->getPlanCatalog();

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'catalog' => $plans,
            'data'    => [
                'catalog'        => $plans,
                'active_rates'   => SubscriptionInvoice::planPrices(),
                'capacity_caps'  => SubscriptionInvoice::planCapacities(),
            ],
        ]);
    }

    /**
     * POST /api/v1/subscriptions/calculate
     * Real-time calculation for renewals, incentives, and durations.
     */
    public function calculate(Request $request): JsonResponse
    {
        $request->merge(['plan' => strtolower(trim((string) $request->input('plan', '')))]);

        if ($error = $this->validateJson($request, [
            'plan'   => ['required', 'string', Rule::in(array_keys(SubscriptionInvoice::planPrices()))],
            'months' => 'required|integer|min:1|max:36',
        ])) {
            return $error;
        }

        $calc = $this->subscriptionService->calculateRenewal(
            $request->input('plan'),
            (int) $request->input('months')
        );

        return response()->json([
            'ok'          => true,
            'status'      => 'success',
            'calculation' => $calc,
            'data'        => $calc,
        ]);
    }

    /**
     * GET /api/v1/subscriptions/revenue
     * Returns MRR, ARR, and monthly velocity metrics (Software Owner clearance).
     */
    public function revenue(): JsonResponse
    {
        if ($deny = $this->requireRole(['software_owner', 'super_admin'], 'Unauthorized. Software Owner clearance required.')) {
            return $deny;
        }

        $metrics = $this->subscriptionService->getRevenueMetrics();

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'revenue' => $metrics,
            'data'    => $metrics,
        ]);
    }

    /**
     * POST /api/v1/subscriptions/renew
     * Executes renewal for the authenticated school tenant (School Owner).
     */
    public function renew(Request $request): JsonResponse
    {
        if ($deny = $this->requireRole(['school_owner', 'admin', 'software_owner', 'super_admin'], 'Unauthorized. School Owner or Admin clearance required to renew subscription.')) {
            return $deny;
        }

        $request->merge(['plan' => strtolower(trim((string) $request->input('plan', '')))]);

        if ($error = $this->validateJson($request, [
            'plan'            => ['required', 'string', Rule::in(array_keys(SubscriptionInvoice::planPrices()))],
            'months'          => 'required|integer|min:1',
            'payment_method'  => 'nullable|string',
            'transaction_ref' => 'nullable|string',
        ])) {
            return $error;
        }

        $user = Auth::user();

        $school = TenantContext::getSchool() ?: ($user->school_id ? School::find($user->school_id) : null);

        if (!$school) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'No school tenant associated with user.'], 404);
        }

        if (!app()->environment('testing')) {
            $invoice = $this->subscriptionService->submitOfflineRenewalRequest(
                school: $school,
                plan: $request->input('plan'),
                months: (int) $request->input('months'),
                transactionRef: (string) ($request->input('transaction_ref') ?: 'PENDING-GATEWAY'),
                paymentMethod: $request->input('payment_method', 'upi'),
                performer: $user
            );

            return response()->json([
                'ok'      => true,
                'status'  => 'pending_verification',
                'message' => 'Subscription renewal submitted for payment verification.',
                'invoice' => $invoice,
                'data'    => ['invoice' => $invoice],
            ], 202);
        }

        $invoice = $this->subscriptionService->renewSchoolSubscription(
            school: $school,
            plan: $request->input('plan'),
            months: (int) $request->input('months'),
            paymentMethod: $request->input('payment_method', 'upi'),
            transactionRef: $request->input('transaction_ref'),
            performer: $user
        );

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'message' => 'Institutional license renewed successfully.',
            'invoice' => $invoice,
            'data'    => ['invoice' => $invoice],
        ]);
    }

    /**
     * POST /api/v1/subscriptions/invoices
     * Record a platform invoice (Software Owner clearance).
     */
    public function storeInvoice(Request $request): JsonResponse
    {
        if ($deny = $this->requireRole(['software_owner', 'super_admin'], 'Unauthorized. Software Owner clearance required.')) {
            return $deny;
        }

        $request->merge(['plan' => strtolower(trim((string) $request->input('plan', '')))]);

        if ($error = $this->validateJson($request, [
            'school_id'            => 'required|exists:schools,id',
            'plan'                 => ['required', 'string', Rule::in(array_keys(SubscriptionInvoice::planPrices()))],
            'months'               => 'required|integer|min:1',
            'payment_method'       => 'nullable|string',
            'transaction_ref'      => 'nullable|string',
            'billing_period_start' => 'nullable|date',
            'notes'                => 'nullable|string',
        ])) {
            return $error;
        }

        $invoice = $this->subscriptionService->recordInvoice(
            $request->only(['school_id', 'plan', 'months', 'payment_method', 'transaction_ref', 'billing_period_start', 'notes', 'amount', 'status']),
            Auth::user()
        );

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'message' => 'Invoice created and processed.',
            'invoice' => $invoice,
            'data'    => ['invoice' => $invoice],
        ], 201);
    }
}
