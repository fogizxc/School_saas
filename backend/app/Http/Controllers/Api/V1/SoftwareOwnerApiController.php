<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\GatewayPaymentService;
use App\Services\InstitutionalOnboardingService;
use App\Services\SubscriptionService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class SoftwareOwnerApiController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {
        $this->middleware(['auth:api', 'software_owner']);
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json([
            'ok'      => false,
            'message' => 'Validation error',
            'errors'  => $validator->errors(),
        ], 422);
    }

    /**
     * GET /api/v1/platform/dashboard
     * High-level operational telemetry for software owner.
     */
    public function dashboard(): JsonResponse
    {
        $schoolCounts = School::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $userCounts = User::selectRaw('user_type, count(*) as count')
            ->groupBy('user_type')
            ->pluck('count', 'user_type');

        $financials = $this->subscriptionService->getRevenueMetrics();
        $paymentConfig = GatewayPaymentService::getMasterConfig();

        return response()->json([
            'ok'   => true,
            'data' => [
                'schools' => [
                    'total'     => $schoolCounts->sum(),
                    'active'    => (int) ($schoolCounts['active'] ?? 0),
                    'suspended' => (int) ($schoolCounts['suspended'] ?? 0),
                    'trial'     => School::where('subscription_status', 'trial')->count(),
                ],
                'users' => [
                    'students'         => (int) ($userCounts['student'] ?? 0),
                    'teachers'         => (int) ($userCounts['teacher'] ?? 0),
                    'account_managers' => (int) ($userCounts['account_manager'] ?? 0),
                    'total_users'      => $userCounts->except(['super_admin', 'account_manager'])->sum(),
                ],
                'financials' => $financials,
                'platform_split' => [
                    'has_cofounder' => (bool) ($paymentConfig['has_cofounder'] ?? false),
                    'cofounder_name' => $paymentConfig['cofounder_name'] ?? null,
                    'software_owner_percent' => !empty($paymentConfig['has_cofounder']) ? 0.5 : 1.0,
                    'cofounder_percent'      => !empty($paymentConfig['has_cofounder']) ? 0.5 : 0.0,
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/platform/revenue
     */
    public function revenue(): JsonResponse
    {
        $metrics = $this->subscriptionService->getRevenueMetrics();
        $invoices = SubscriptionInvoice::with('school:id,name,code')
            ->latest()
            ->take(20)
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => [
                'mrr'      => $metrics['mrr'],
                'arr'      => $metrics['arr'],
                'metrics'  => $metrics,
                'invoices' => $invoices,
            ],
        ]);
    }

    /**
     * GET /api/v1/platform/payment-settings
     */
    public function paymentSettings(): JsonResponse
    {
        $config = GatewayPaymentService::getMasterConfig();

        return response()->json([
            'ok'   => true,
            'data' => [
                'razorpay_key_id'                => $config['key_id'] ?? '',
                'razorpay_key_secret_configured' => !empty($config['key_secret']),
                'razorpay_webhook_configured'    => !empty($config['webhook_secret']),
                'gateway_mdr_mode'               => $config['gateway_mdr_mode'] ?? 'deduct_from_school',
                'gateway_mdr_rate'               => (float) ($config['gateway_mdr_rate'] ?? 2.36),
                'has_cofounder'                  => (bool) ($config['has_cofounder'] ?? false),
                'cofounder_name'                => $config['cofounder_name'] ?? '',
                'cofounder_email'               => $config['cofounder_email'] ?? '',
                'cofounder_phone'               => $config['cofounder_phone'] ?? '',
                'cofounder_razorpay_account_id' => $config['cofounder_razorpay_account_id'] ?? '',
                'split_model'                   => !empty($config['has_cofounder'])
                    ? '1.0% platform fee -> 0.5% Owner / 0.5% Co-Founder'
                    : '1.0% platform fee -> 1.0% Solo Software Owner',
            ],
        ]);
    }

    /**
     * POST /api/v1/platform/payment-settings
     */
    public function updatePaymentSettings(Request $request): JsonResponse
    {
        $existing = GatewayPaymentService::getMasterConfig();

        if ($error = $this->validateJson($request, [
            'razorpay_key_id'               => ['required', 'string', 'max:150', 'regex:/^rzp_(live|test)_[A-Za-z0-9_]+$/'],
            'razorpay_key_secret'           => empty($existing['key_secret']) ? 'required|string|max:150' : 'nullable|string|max:150',
            'razorpay_webhook_secret'       => 'nullable|string|max:150',
            'has_cofounder'                 => 'nullable|boolean',
            'cofounder_name'                => 'required_if:has_cofounder,true,1|nullable|string|max:150',
            'cofounder_email'               => 'required_if:has_cofounder,true,1|nullable|email|max:150',
            'cofounder_phone'               => 'nullable|string|max:30',
            'cofounder_razorpay_account_id' => ['required_if:has_cofounder,true,1', 'nullable', 'string', 'max:100', 'regex:/^acc_[A-Za-z0-9_]+$/'],
            'gateway_mdr_mode'              => 'nullable|in:deduct_from_school,legacy_split',
            'gateway_mdr_rate'              => 'nullable|numeric|min:0|max:10',
        ])) {
            return $error;
        }

        $keyId = trim((string) $request->input('razorpay_key_id'));
        $keySecret = $request->filled('razorpay_key_secret')
            ? trim((string) $request->input('razorpay_key_secret'))
            : trim((string) ($existing['key_secret'] ?? ''));

        $tempConfig = ['key_id' => $keyId, 'key_secret' => $keySecret];
        if (
            GatewayPaymentService::hasRealRazorpayKeys($tempConfig)
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN))
        ) {
            $check = GatewayPaymentService::verifyMasterCredentials($keyId, $keySecret);
            if (!$check['ok']) {
                return response()->json(['ok' => false, 'message' => $check['message']], 422);
            }
        }

        $webhookSecret = $request->filled('razorpay_webhook_secret')
            ? trim((string) $request->input('razorpay_webhook_secret'))
            : trim((string) ($existing['webhook_secret'] ?? ''));

        $hasCofounder = (bool) $request->input('has_cofounder', false);

        $data = [
            'razorpay_key_id'               => $keyId,
            'razorpay_key_secret'           => $keySecret,
            'razorpay_webhook_secret'       => $webhookSecret,
            'has_cofounder'                 => $hasCofounder,
            'cofounder_name'                => $hasCofounder ? trim($request->input('cofounder_name')) : null,
            'cofounder_email'               => $hasCofounder ? trim($request->input('cofounder_email')) : null,
            'cofounder_phone'               => $hasCofounder ? trim($request->input('cofounder_phone', '')) : null,
            'cofounder_razorpay_account_id' => $hasCofounder ? trim($request->input('cofounder_razorpay_account_id')) : null,
            'gateway_mdr_mode'              => $request->filled('gateway_mdr_mode')
                ? trim((string) $request->input('gateway_mdr_mode'))
                : ($existing['gateway_mdr_mode'] ?? 'deduct_from_school'),
            'gateway_mdr_rate'              => $request->filled('gateway_mdr_rate')
                ? (float) $request->input('gateway_mdr_rate')
                : (float) ($existing['gateway_mdr_rate'] ?? 2.36),
        ];

        GatewayPaymentService::saveMasterConfig($data);

        return response()->json([
            'ok'      => true,
            'message' => 'Platform payment gateway and commission routing settings verified and updated successfully.',
            'split'   => $hasCofounder
                ? 'Co-Founder active: 1% fee split 50/50 (0.5% each)'
                : 'Solo Owner active: Full 1% fee routed to Software Owner',
        ]);
    }

    /**
     * GET /api/v1/platform/organizations
     */
    public function organizations(Request $request): JsonResponse
    {
        $schools = School::withCount(['users as student_count' => function ($q) {
            $q->where('user_type', 'student');
        }, 'users as students_count' => function ($q) {
            $q->where('user_type', 'student');
        }, 'users as teacher_count' => function ($q) {
            $q->where('user_type', 'teacher');
        }])->latest()->paginate(25);

        return response()->json([
            'ok'   => true,
            'data' => $schools,
        ]);
    }

    /**
     * GET /api/v1/platform/audit-log
     */
    public function auditLog(Request $request): JsonResponse
    {
        $query = CredentialAuditLog::with(['actor:id,name,username', 'school:id,name']);

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->input('school_id'));
        }

        $logs = $query->latest()->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $logs,
        ]);
    }

    /**
     * GET /api/v1/platform/offline-commissions
     * GET /api/v1/software-owner/offline-commissions
     */
    public function offlineCommissions(Request $request, OfflineFeeBillingService $billingService): JsonResponse
    {
        $month = $request->query('month', now()->format('Y-m'));
        $overview = $billingService->getAllSchoolsMonthlyOverview($month);

        $invoices = SubscriptionInvoice::withoutGlobalScopes()
            ->whereIn('invoice_type', ['offline_commission', 'hybrid'])
            ->with('school:id,name,code')
            ->latest()
            ->paginate(20);

        return response()->json([
            'ok'   => true,
            'data' => [
                'overview' => $overview,
                'invoices' => $invoices,
            ],
        ]);
    }

    /**
     * POST /api/v1/platform/offline-commissions/generate/{school_id}
     * POST /api/v1/software-owner/offline-commissions/generate/{school_id}
     */
    public function generateSchoolOfflineInvoice(Request $request, $school_id, OfflineFeeBillingService $billingService): JsonResponse
    {
        $school = School::withoutGlobalScopes()->findOrFail($school_id);
        $month = $request->input('month', now()->format('Y-m'));

        $invoice = $billingService->generateMonthlyInvoice($school->id, $month);

        return response()->json([
            'ok'      => true,
            'message' => "Offline commission invoice generated successfully for {$school->name}.",
            'data'    => $invoice,
        ]);
    }

    /**
     * POST /api/v1/platform/offline-commissions/{invoice_id}/reconcile
     * POST /api/v1/software-owner/offline-commissions/{invoice_id}/reconcile
     */
    public function reconcileOfflineInvoice(Request $request, $invoice_id, OfflineFeeBillingService $billingService): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'payment_method'  => 'required|string|in:upi,card,netbanking,bank_transfer,cash,razorpay',
            'transaction_ref' => 'nullable|string|max:100',
        ])) {
            return $error;
        }

        $invoice = SubscriptionInvoice::withoutGlobalScopes()->findOrFail($invoice_id);

        $settled = $billingService->settleCommissionInvoice(
            $invoice,
            $request->payment_method,
            $request->transaction_ref,
            $request->user()->id
        );

        return response()->json([
            'ok'      => true,
            'message' => "Invoice #{$settled->invoice_number} reconciled and marked as paid.",
            'data'    => $settled,
        ]);
    }

    /**
     * POST /api/v1/platform/onboard
     * POST /api/v1/software-owner/onboard
     */
    public function onboard(Request $request, InstitutionalOnboardingService $onboardingService): JsonResponse
    {
        try {
            $result = $onboardingService->provisionInstitution($request->all(), $request->user());
            return response()->json([
                'ok'      => true,
                'message' => 'Institution onboarded with School Owner and Account Manager credentials.',
                'data'    => $result,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
