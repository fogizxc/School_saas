<?php

namespace App\Http\Controllers\SoftwareOwner;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\SchoolTrialRequest;
use App\Models\State;
use App\Models\SubscriptionInvoice;
use App\Services\CredentialManagementService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\GatewayPaymentService;
use App\Services\InstitutionalOnboardingService;
use App\Services\SchoolGovernanceService;
use App\Services\SubscriptionService;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SoftwareOwnerController extends Controller
{
    protected SubscriptionService $subscriptionService;
    protected CredentialManagementService $credentialService;
    protected SchoolGovernanceService $governanceService;

    public function __construct(
        SubscriptionService $subscriptionService,
        CredentialManagementService $credentialService,
        SchoolGovernanceService $governanceService
    ) {
        $this->middleware(['auth', 'software_owner']);
        $this->subscriptionService = $subscriptionService;
        $this->credentialService   = $credentialService;
        $this->governanceService   = $governanceService;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. COMMAND CENTER DASHBOARD
    // ─────────────────────────────────────────────────────────────────────────
    public function dashboard()
    {
        $schoolStatusCounts = School::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $totalSchools       = $schoolStatusCounts->sum();
        $activeSchools      = (int) ($schoolStatusCounts['active'] ?? 0);
        $suspendedSchools   = (int) ($schoolStatusCounts['suspended'] ?? 0);
        $trialSchools       = School::where('subscription_status', 'trial')->count();

        $userCounts         = User::selectRaw('user_type, count(*) as count')->groupBy('user_type')->pluck('count', 'user_type');
        $totalStudents      = (int) ($userCounts['student'] ?? 0);
        $totalTeachers      = (int) ($userCounts['teacher'] ?? 0);
        $totalAccountManagers = (int) ($userCounts['account_manager'] ?? 0);
        $totalUsers         = $userCounts->except(['super_admin', 'software_owner', 'account_manager'])->sum();

        // Revenue metrics via SubscriptionService
        $financials          = $this->subscriptionService->getRevenueMetrics();
        $currentMonthRevenue = $financials['current_month_mrr'];
        $lastMonthRevenue    = $financials['last_month_mrr'];
        $totalRevenueLtm     = $financials['total_revenue_ltm'];
        $arr                 = $financials['annualized_arr'];
        $monthlyRevenue      = $financials['monthly_velocity'];

        // Subscriptions expiring soon (next 30 days) via Domain Service
        $expiringSoon = $this->subscriptionService->getExpiringSubscriptions(30)->take(10);

        // Overdue invoices
        $overdueInvoices = SubscriptionInvoice::where('status', 'overdue')
            ->with('school')
            ->latest()
            ->take(5)
            ->get();

        // Plan distribution
        $planDistribution = School::where('status', 'active')
            ->select('subscription_plan', DB::raw('count(*) as count'))
            ->groupBy('subscription_plan')
            ->pluck('count', 'subscription_plan')
            ->toArray();

        // Recently onboarded schools
        $recentSchools = School::with(['users'])
            ->latest()
            ->take(6)
            ->get();

        // Recent credential audit logs
        $recentCredentialOps = CredentialAuditLog::with(['performer', 'school'])
            ->latest()
            ->take(8)
            ->get();

        $trialRequests = SchoolTrialRequest::orderByDesc('id')->take(10)->get();

        return view('pages.software_owner.dashboard', compact(
            'totalSchools', 'activeSchools', 'suspendedSchools', 'trialSchools',
            'totalUsers', 'totalStudents', 'totalTeachers', 'totalAccountManagers',
            'currentMonthRevenue', 'lastMonthRevenue', 'totalRevenueLtm', 'arr',
            'monthlyRevenue', 'expiringSoon', 'overdueInvoices', 'planDistribution',
            'recentSchools', 'recentCredentialOps', 'trialRequests'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. ORGANIZATIONS MANAGEMENT
    // ─────────────────────────────────────────────────────────────────────────
    public function organizations(Request $request)
    {
        $query = School::withCount(['users', 'student_records', 'my_classes']);

        if ($request->filled('search')) {
            $q = $request->search;
            $like = Qs::likeOperator();
            $query->where(function ($sq) use ($q, $like) {
                $sq->where('name', $like, "%$q%")
                   ->orWhere('code', $like, "%$q%")
                   ->orWhere('email', $like, "%$q%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan')) {
            $query->where('subscription_plan', $request->plan);
        }

        $schools = $query->latest()->paginate(15)->appends($request->query());

        return view('pages.software_owner.organizations', compact('schools'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. SUBSCRIPTION MANAGEMENT
    // ─────────────────────────────────────────────────────────────────────────
    public function subscriptions(Request $request)
    {
        $query = SubscriptionInvoice::with('school')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('plan')) {
            $query->where('plan', $request->plan);
        }

        $invoices = $query->paginate(20)->appends($request->query());

        $schools     = School::orderBy('name')->get(['id', 'name', 'subscription_plan', 'subscription_status', 'subscription_expires_at']);
        $planPrices  = SubscriptionInvoice::planPrices();
        $planCaps    = SubscriptionInvoice::planCapacities();

        $totalMrr = SubscriptionInvoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $pendingInvoices = SubscriptionInvoice::where('status', 'pending')->count();

        return view('pages.software_owner.subscriptions', compact(
            'invoices', 'schools', 'planPrices', 'planCaps', 'totalMrr', 'pendingInvoices'
        ));
    }

    public function createInvoice(Request $request)
    {
        $request->validate([
            'school_id'            => 'required|exists:schools,id',
            'plan'                 => 'required|in:starter,standard,growth,premium,mega,ultimate,enterprise',
            'months'               => 'required|integer|min:1|max:24',
            'payment_method'       => 'required|in:upi,bank_transfer,card,cash,cheque',
            'transaction_ref'      => 'nullable|string|max:100',
            'billing_period_start' => 'required|date',
            'notes'                => 'nullable|string|max:500',
        ]);

        $invoice = $this->subscriptionService->recordInvoice($request->all(), Auth::user());

        return back()->with('flash_success', "Invoice #{$invoice->invoice_number} created. ₹" . number_format($invoice->amount, 0) . " recorded for {$request->months} month(s).");
    }

    public function markInvoicePaid(SubscriptionInvoice $invoice)
    {
        $this->subscriptionService->markInvoicePaid($invoice, Auth::user());
        return back()->with('flash_success', "Invoice #{$invoice->invoice_number} marked as paid.");
    }

    public function markInvoiceOverdue(SubscriptionInvoice $invoice)
    {
        $this->subscriptionService->markInvoiceOverdue($invoice);
        return back()->with('flash_success', "Invoice #{$invoice->invoice_number} marked overdue. School subscription flagged.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. ACCESS & CREDENTIALS (Account Managers & School Owners)
    // ─────────────────────────────────────────────────────────────────────────
    public function accountManagers()
    {
        $managers = User::where('user_type', 'account_manager')
            ->with('school')
            ->latest()
            ->get();

        $schoolOwners = User::whereIn('user_type', ['school_owner', 'admin'])
            ->with('school')
            ->latest()
            ->get();

        $schools = School::orderBy('name')->get(['id', 'name']);

        $recentLogs = CredentialAuditLog::whereIn('target_user_type', ['account_manager', 'school_owner', 'admin'])
            ->with(['performer'])
            ->latest()
            ->take(15)
            ->get();

        return view('pages.software_owner.account_managers', compact('managers', 'schoolOwners', 'schools', 'recentLogs'));
    }

    public function createAccountManager(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:20',
            'school_id'=> 'nullable|exists:schools,id',
            'password' => 'required|min:8|confirmed',
        ]);

        $data = $request->only(['name', 'email', 'phone', 'school_id', 'password']);
        $data['user_type'] = 'account_manager';

        $user = $this->credentialService->createCredential(
            $data,
            Auth::user(),
            $request->school_id ? (int) $request->school_id : null
        );

        return back()->with('flash_success', "Account Manager '{$user->name}' created. Login: {$user->email}");
    }

    public function resetAccountManagerPassword(Request $request, User $user)
    {
        if ($user->user_type !== 'account_manager') {
            return back()->with('flash_danger', 'Target account is not an Account Manager.');
        }
        $request->validate(['password' => 'required|min:8|confirmed']);
        try {
            $this->credentialService->manualResetPassword($user, $request->password, Auth::user());
            return back()->with('flash_success', "Password reset for {$user->name}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        }
    }

    public function toggleAccountManagerStatus(User $user)
    {
        if ($user->user_type !== 'account_manager') {
            return back()->with('flash_danger', 'Target account is not an Account Manager.');
        }
        try {
            $newStatus = $this->credentialService->toggleUserStatus($user, Auth::user());
            return back()->with('flash_success', "Account Manager {$user->name} has been marked {$newStatus}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        }
    }

    public function createSchoolOwner(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:100',
            'email'     => 'required|email|unique:users,email',
            'phone'     => 'nullable|string|max:20',
            'school_id' => 'required|exists:schools,id',
            'password'  => 'required|min:8|confirmed',
        ]);

        $data = $request->only(['name', 'email', 'phone', 'school_id', 'password']);
        $data['user_type'] = 'school_owner';

        $user = $this->credentialService->createCredential(
            $data,
            Auth::user(),
            (int) $request->school_id
        );

        $school = School::find($request->school_id);

        return back()->with('flash_success', "School Owner '{$user->name}' created for {$school->name}. Login: {$user->email}");
    }

    public function resetSchoolOwnerPassword(Request $request, User $user)
    {
        if (!in_array($user->user_type, ['school_owner', 'admin'])) {
            return back()->with('flash_danger', 'Target account is not a School Owner.');
        }
        $request->validate(['password' => 'required|min:8|confirmed']);
        try {
            $this->credentialService->manualResetPassword($user, $request->password, Auth::user());
            return back()->with('flash_success', "Password reset for School Owner {$user->name}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        }
    }

    public function toggleSchoolOwnerStatus(User $user)
    {
        if (!in_array($user->user_type, ['school_owner', 'admin'])) {
            return back()->with('flash_danger', 'Target account is not a School Owner.');
        }
        try {
            $newStatus = $this->credentialService->toggleUserStatus($user, Auth::user());
            return back()->with('flash_success', "School Owner {$user->name} has been marked {$newStatus}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. REVENUE ANALYTICS
    // ─────────────────────────────────────────────────────────────────────────
    public function revenue(Request $request)
    {
        $year = $request->input('year', now()->year);

        $paidYearInvoices = SubscriptionInvoice::where('status', 'paid')
            ->whereYear('paid_at', $year)
            ->get(['amount', 'paid_at']);
        $paidByMonth = $paidYearInvoices->groupBy(fn($inv) => Carbon::parse($inv->paid_at)->month);

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthGroup = $paidByMonth->get($m, collect());
            $monthlyData[] = [
                'month'    => Carbon::createFromDate($year, $m, 1)->format('M'),
                'revenue'  => $monthGroup->sum('amount'),
                'invoices' => $monthGroup->count(),
            ];
        }

        $revenueByPlan = SubscriptionInvoice::where('status', 'paid')
            ->whereYear('paid_at', $year)
            ->select('plan', DB::raw('sum(amount) as total'), DB::raw('count(*) as invoices'))
            ->groupBy('plan')
            ->get();

        $totalYearRevenue   = $paidYearInvoices->sum('amount');
        $totalPendingAmount = SubscriptionInvoice::where('status', 'pending')->sum('amount');
        $totalOverdueAmount = SubscriptionInvoice::where('status', 'overdue')->sum('amount');

        $topPayingSchools = SubscriptionInvoice::where('status', 'paid')
            ->whereYear('paid_at', $year)
            ->with('school')
            ->select('school_id', DB::raw('sum(amount) as total_paid'))
            ->groupBy('school_id')
            ->orderByDesc('total_paid')
            ->take(10)
            ->get();

        $availableYears = SubscriptionInvoice::pluck('created_at')
            ->filter()
            ->map(fn($d) => Carbon::parse($d)->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();
        if (empty($availableYears)) $availableYears = [now()->year];

        return view('pages.software_owner.revenue', compact(
            'monthlyData', 'revenueByPlan', 'totalYearRevenue',
            'totalPendingAmount', 'totalOverdueAmount',
            'topPayingSchools', 'year', 'availableYears'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. PLATFORM AUDIT LOG
    // ─────────────────────────────────────────────────────────────────────────
    public function auditLog(Request $request)
    {
        $query = CredentialAuditLog::with(['performer', 'school', 'targetUser'])->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        $logs    = $query->paginate(30)->appends($request->query());
        $schools = School::orderBy('name')->get(['id', 'name']);

        return view('pages.software_owner.audit_log', compact('logs', 'schools'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. SUSPEND / ACTIVATE SCHOOL
    // ─────────────────────────────────────────────────────────────────────────
    public function suspendSchool(School $school)
    {
        $this->governanceService->suspendSchool($school, Auth::user());
        return back()->with('flash_success', "School '{$school->name}' suspended.");
    }

    public function activateSchool(School $school)
    {
        $this->governanceService->activateSchool($school, Auth::user());
        return back()->with('flash_success', "School '{$school->name}' activated.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. PAYMENT GATEWAY & CO-FOUNDER COMMISSION CONFIGURATION
    // ─────────────────────────────────────────────────────────────────────────
    public function paymentGatewaySettings()
    {
        $config = GatewayPaymentService::getMasterConfig();
        return view('pages.software_owner.payment_settings', compact('config'));
    }

    public function updatePaymentGatewaySettings(Request $request)
    {
        $existing = GatewayPaymentService::getMasterConfig();

        $request->validate([
            'razorpay_key_id'               => ['required', 'string', 'max:150', 'regex:/^rzp_(live|test)_[A-Za-z0-9_]+$/'],
            'razorpay_key_secret'           => empty($existing['key_secret']) ? 'required|string|max:150' : 'nullable|string|max:150',
            'razorpay_webhook_secret'       => 'nullable|string|max:150',
            'has_cofounder'                 => 'nullable|in:0,1',
            'cofounder_name'                => 'required_if:has_cofounder,1|nullable|string|max:150',
            'cofounder_email'               => 'required_if:has_cofounder,1|nullable|email|max:150',
            'cofounder_phone'               => 'nullable|string|max:30',
            'cofounder_razorpay_account_id' => ['required_if:has_cofounder,1', 'nullable', 'string', 'max:100', 'regex:/^acc_[A-Za-z0-9_]+$/'],
        ], [
            'razorpay_key_id.regex'               => 'Razorpay Key ID must start with "rzp_live_" or "rzp_test_".',
            'cofounder_razorpay_account_id.regex' => 'Co-Founder Razorpay Account ID must start with "acc_".',
        ]);

        $keyId = trim((string) $request->razorpay_key_id);
        $keySecret = $request->filled('razorpay_key_secret')
            ? trim((string) $request->razorpay_key_secret)
            : trim((string) ($existing['key_secret'] ?? ''));

        $tempConfig = ['key_id' => $keyId, 'key_secret' => $keySecret];
        if (
            GatewayPaymentService::hasRealRazorpayKeys($tempConfig)
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN))
        ) {
            $check = GatewayPaymentService::verifyMasterCredentials($keyId, $keySecret);
            if (!$check['ok']) {
                return back()->withInput()->with('flash_danger', $check['message']);
            }
        }

        $webhookSecret = $request->filled('razorpay_webhook_secret')
            ? trim((string) $request->razorpay_webhook_secret)
            : trim((string) ($existing['webhook_secret'] ?? ''));

        $data = [
            'razorpay_key_id'               => $keyId,
            'razorpay_key_secret'           => $keySecret,
            'razorpay_webhook_secret'       => $webhookSecret,
            'has_cofounder'                 => $request->has_cofounder == '1',
            'cofounder_name'                => $request->has_cofounder == '1' ? trim($request->cofounder_name) : null,
            'cofounder_email'               => $request->has_cofounder == '1' ? trim($request->cofounder_email) : null,
            'cofounder_phone'               => $request->has_cofounder == '1' ? trim($request->cofounder_phone ?? '') : null,
            'cofounder_razorpay_account_id' => $request->has_cofounder == '1' ? trim($request->cofounder_razorpay_account_id) : null,
        ];

        GatewayPaymentService::saveMasterConfig($data);

        $splitMessage = $data['has_cofounder']
            ? 'Co-Founder active: 1% platform commission will be split 0.5% (Software Owner) and 0.5% (Co-Founder).'
            : 'Solo Owner active: Full 1.0% platform commission will be routed to Software Owner.';

        return back()->with('flash_success', 'Master Razorpay credentials verified and updated successfully! ' . $splitMessage);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 9. OFFLINE FEE COMMISSION AUDITING & MONTHLY RECONCILIATION
    // ─────────────────────────────────────────────────────────────────────────
    public function offlineCommissions(Request $request, OfflineFeeBillingService $billingService)
    {
        $month = $request->query('month', Carbon::now()->format('Y-m'));
        $overview = $billingService->getAllSchoolsMonthlyOverview($month);

        $invoices = SubscriptionInvoice::withoutGlobalScopes()
            ->whereIn('invoice_type', ['offline_commission', 'hybrid'])
            ->with('school:id,name,code')
            ->latest()
            ->paginate(20);

        $availableMonths = [];
        for ($i = 0; $i < 12; $i++) {
            $availableMonths[] = Carbon::now()->subMonths($i)->format('Y-m');
        }

        return view('pages.software_owner.offline_commissions', compact(
            'overview',
            'month',
            'availableMonths',
            'invoices'
        ));
    }

    public function generateSchoolOfflineInvoice(Request $request, School $school, OfflineFeeBillingService $billingService)
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $invoice = $billingService->generateMonthlyInvoice($school->id, $month);

        return redirect()->back()->with('flash_success', "Offline commission invoice #{$invoice->invoice_number} generated for {$school->name} for {$month}. Amount: ₹" . number_format($invoice->amount, 2));
    }

    public function reconcileOfflineInvoice(Request $request, SubscriptionInvoice $invoice, OfflineFeeBillingService $billingService)
    {
        $request->validate([
            'payment_method'  => 'required|string|in:upi,card,netbanking,bank_transfer,cash',
            'transaction_ref' => 'nullable|string|max:100',
        ]);

        $billingService->settleCommissionInvoice(
            $invoice,
            $request->payment_method,
            $request->transaction_ref,
            Auth::id()
        );

        return redirect()->back()->with('flash_success', "Invoice #{$invoice->invoice_number} successfully reconciled and marked as paid.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 10. UNIFIED INSTITUTION ONBOARDING & DUAL CREDENTIAL GENERATION
    // ─────────────────────────────────────────────────────────────────────────
    public function onboardForm(Request $request)
    {
        $states = State::orderBy('name')->get();
        $prefillTrial = $request->filled('trial_id')
            ? SchoolTrialRequest::find((int) $request->input('trial_id'))
            : null;
        return view('pages.software_owner.onboard', compact('states', 'prefillTrial'));
    }

    public function updateTrialStatus(Request $request, SchoolTrialRequest $trial)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,contacted,onboarded,dismissed',
        ]);
        $trial->update([
            'status'      => $validated['status'],
            'reviewed_by' => Auth::id(),
        ]);
        return back()->with('flash_success', "Trial lead '{$trial->school_name}' marked as " . ucfirst($validated['status']) . '.');
    }

    public function storeOnboard(Request $request, InstitutionalOnboardingService $onboardingService)
    {
        $data = $request->all();
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo');
        }

        $result = $onboardingService->provisionInstitution($data, Auth::user());

        if ($request->filled('trial_id')) {
            SchoolTrialRequest::where('id', (int) $request->input('trial_id'))
                ->update([
                    'status'      => 'onboarded',
                    'reviewed_by' => Auth::id(),
                ]);
        }

        return view('pages.software_owner.onboard_success', $result)
            ->with('flash_success', "Educational Institution '{$result['school']->name}' successfully onboarded with dual credentials!");
    }
}
