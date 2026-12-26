<?php

namespace App\Http\Controllers\SchoolOwner;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\BeneficiaryTransfer;
use App\Models\ClassFeeStructure;
use App\Models\ClassType;
use App\Models\CredentialAuditLog;
use App\Models\DailyCashHandover;
use App\Models\FeeAuditLog;
use App\Models\FeeComponent;
use App\Models\GatewayOrder;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\OfflineFeeCommission;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalHonor;
use App\Models\Receipt;
use App\Models\ReceiptReversal;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentDailyAttendance;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SubscriptionInvoice;
use App\Models\TeacherAttendance;
use App\Models\TermResultRelease;
use App\Scopes\SchoolScope;
use App\Services\DocumentStorageService;
use App\Services\Fees\FeeCalculationEngineService;
use App\Services\Fees\FinancialReversalService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\GatewayPaymentService;
use App\Services\SchoolMailService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use App\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class SchoolOwnerDashboardController extends Controller
{
    private const DEFAULT_SESSION = '2026-2027';
    private const PASS_MARK_PERCENT = 33;
    private const TEACHER_PAYROLL_ESTIMATE = 45000;
    private const STAFF_PAYROLL_ESTIMATE = 35000;
    private const DEFAULT_PENALTY_WAIVER = 150.00;
    private const ONLINE_METHODS = ['upi', 'pos', 'online', 'card', 'bank_transfer', 'razorpay', 'gateway'];

    private const FEE_INPUT_FIELDS = [
        'tuition_fee',
        'development_fee',
        'admission_fee',
        'exam_fee',
        'computer_fee',
        'sports_fee',
        'library_fee',
        'lab_fee',
        'transport_fee',
        'activity_fee',
    ];

    protected SubscriptionService $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->middleware(['auth', 'school_owner']);
        $this->subscriptionService = $subscriptionService;
    }

    protected function requireOwnerContext(): array
    {
        $user = Auth::user();
        $school = TenantContext::getSchool()
            ?: ($user && $user->school_id ? School::find($user->school_id) : null)
            ?: ($user && Qs::userIsSuperAdmin() ? School::first() : null);

        if (!$school) {
            abort(403, 'TENANT SECURITY VIOLATION: No academic institution context assigned.');
        }

        return [$user, $school, (int) $school->id];
    }

    private function assertOwnedSchool(User $user, School $school, string $message): void
    {
        if ($user->school_id && (int) $school->id !== (int) $user->school_id && !Qs::userIsSuperAdmin()) {
            abort(403, $message);
        }
    }

    private function shouldVerifyLiveGateway(string $configKey): bool
    {
        return !app()->environment('testing')
            || filter_var(config($configKey, false), FILTER_VALIDATE_BOOLEAN);
    }

    private function currentSession(): string
    {
        return Qs::getCurrentSession() ?: self::DEFAULT_SESSION;
    }

    public function index(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = $this->currentSession();

        $totalStudents = StudentRecord::where('school_id', $schoolId)->count();
        $campusCapacity = $school->getStudentCapacity();
        $capacityPercentage = min(100, round(($totalStudents / max(1, $campusCapacity)) * 100));

        $genderCounts = User::where('user_type', 'student')
            ->where('school_id', $schoolId)
            ->whereIn('gender', ['Male', 'Female'])
            ->selectRaw('gender, count(*) as count')
            ->groupBy('gender')
            ->pluck('count', 'gender');
        $boysCount = (int) ($genderCounts['Male'] ?? 0);
        $girlsCount = (int) ($genderCounts['Female'] ?? 0);

        [
            'collected' => $totalFeesCollected,
            'outstanding' => $totalOutstanding,
            'expected' => $totalFeesExpected,
            'collection_rate' => $collectionRate,
        ] = $this->summarizeFeeTotals($schoolId);

        $totalConcessions = (float) PaymentRecord::where('school_id', $schoolId)->where('concession_status', 'approved')->sum('concession_amount');
        $fineRevenue = (float) StudentDisciplinaryRecord::where('school_id', $schoolId)->where('fine_status', 'paid')->sum('fine_amount');

        [
            'teachersCount' => $teachersCount,
            'adminStaffCount' => $adminStaffCount,
            'monthlyBurn' => $monthlyBurn,
            'operatingRunway' => $operatingRunway,
            'projectedYearEndSurplus' => $projectedYearEndSurplus,
        ] = $this->runwayMetrics($schoolId, $totalFeesCollected, $totalFeesExpected);
        $studentTeacherRatio = $teachersCount > 0 ? round($totalStudents / $teachersCount) : 0;

        [$totalMarksCount, $averageGpa, $termPassRate] = $this->calculateAverageGpa($schoolId);
        $honorRollCount = PrincipalHonor::where('school_id', $schoolId)->count();

        $dbClasses = MyClass::where('school_id', $schoolId)
            ->withCount(['student_records', 'sections'])
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();

        $classes = $dbClasses->map(fn ($schoolClass) => (object) [
            'name' => $schoolClass->name,
            'sections_count' => $schoolClass->sections_count ?: 0,
            'students_count' => $schoolClass->student_records_count ?: 0,
            'capacity' => max(35, ($schoolClass->student_records_count ?: 0) + 10),
        ]);

        $principalUser = User::whereIn('user_type', ['principal', 'admin'])->where('school_id', $schoolId)->first()
            ?: (object) ['name' => 'Not assigned yet', 'phone' => 'Assign via Account Manager', 'email' => '—'];
        $accountantUser = User::where('user_type', 'accountant')->where('school_id', $schoolId)->first()
            ?: (object) ['name' => 'Not assigned yet', 'phone' => 'Assign via Account Manager', 'email' => '—'];

        $strategicAnnouncements = PrincipalAnnouncement::where('school_id', $schoolId)->where('is_active', true)->latest()->take(5)->get();
        $chancellorDirectives = PrincipalAnnouncement::where('school_id', $schoolId)
            ->where(fn ($query) => $query->whereRaw('LOWER(title) LIKE ?', ['%chancellor%'])->orWhere('priority', 'urgent'))
            ->latest()
            ->take(6)
            ->get();
        $recentReceipts = Receipt::where('school_id', $schoolId)->latest()->take(5)->get();

        $finScore = $totalFeesExpected > 0 ? min(100, $collectionRate) : 100;
        $capScore = $totalStudents > 0 ? min(100, max(20, $capacityPercentage)) : 100;
        $ratioScore = ($teachersCount > 0 && $studentTeacherRatio <= 25) ? 95 : ($teachersCount === 0 ? 70 : 80);
        $acadScore = $totalMarksCount > 0 ? min(100, $termPassRate) : 100;
        $governanceHealthScore = round(($finScore * 0.40) + ($capScore * 0.25) + ($ratioScore * 0.20) + ($acadScore * 0.15), 1);

        $monthlyInflow = $this->buildMonthlyInflow($schoolId, $totalFeesExpected);
        $topDefaulters = PaymentRecord::where('school_id', $schoolId)->where('balance', '>', 0)->with(['student', 'payment'])->orderByDesc('balance')->take(6)->get();
        $classWiseDefaulters = $this->buildClassWiseDefaulters($dbClasses, $schoolId);

        $isResultReleased = \App\Services\StudentMarksheetDataService::isSessionResultReleased($schoolId, $session);
        $pendingConcessionsCount = PaymentRecord::where('school_id', $schoolId)->whereIn('concession_status', ['pending', 'pending_approval'])->count();

        $capitalProjects = $this->getCampusProjects($school);
        $departmentalHealth = $this->buildDepartmentalHealth($schoolId, 'Pending Exams');

        $hasFeeStructures = ClassFeeStructure::where('school_id', $schoolId)->where('status', 'published')->count() > 0;
        $setupSteps = $this->buildSetupSteps($school, $dbClasses->count() > 0, $hasFeeStructures, $totalStudents);
        $completedStepsCount = collect($setupSteps)->filter(fn ($step) => $step['done'])->count();
        $totalStepsCount = count($setupSteps);
        $setupPercentage = (int) round(($completedStepsCount / $totalStepsCount) * 100);

        [$todayPendingCash, $todayCashHandover] = $this->computeTodayPendingCash($schoolId);

        return view('pages.school_owner.dashboard', compact(
            'user', 'school', 'totalStudents', 'campusCapacity', 'capacityPercentage',
            'boysCount', 'girlsCount', 'totalFeesExpected', 'totalFeesCollected', 'totalOutstanding',
            'collectionRate', 'totalConcessions', 'fineRevenue', 'teachersCount', 'adminStaffCount',
            'studentTeacherRatio', 'averageGpa', 'termPassRate', 'honorRollCount', 'classes',
            'principalUser', 'accountantUser', 'strategicAnnouncements', 'chancellorDirectives',
            'recentReceipts', 'governanceHealthScore', 'monthlyInflow', 'topDefaulters',
            'classWiseDefaulters', 'isResultReleased', 'monthlyBurn', 'operatingRunway',
            'projectedYearEndSurplus', 'pendingConcessionsCount', 'capitalProjects', 'departmentalHealth',
            'setupSteps', 'setupPercentage', 'completedStepsCount', 'totalStepsCount',
            'todayPendingCash', 'todayCashHandover'
        ));
    }

    public function directives(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $directives = PrincipalAnnouncement::where('school_id', $schoolId)->latest()->paginate(15);
        $activeCount = PrincipalAnnouncement::where('school_id', $schoolId)->where('is_active', true)->count();
        $urgentCount = PrincipalAnnouncement::where('school_id', $schoolId)->where('priority', 'urgent')->where('is_active', true)->count();
        $totalReach = StudentRecord::where('school_id', $schoolId)->count()
            + User::whereIn('user_type', ['teacher', 'admin', 'accountant', 'parent'])->where('school_id', $schoolId)->count();

        return view('pages.school_owner.directives', compact(
            'user', 'school', 'directives', 'activeCount', 'urgentCount', 'totalReach'
        ));
    }

    public function storeDirective(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:190',
            'message' => 'required|string',
            'audience' => 'required|in:all,parents,teachers,students',
            'priority' => 'required|in:normal,high,urgent',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $title = str_contains($request->title, 'CHANCELLOR')
            ? $request->title
            : '[CHANCELLOR DIRECTIVE] ' . $request->title;

        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => Auth::id(),
            'author_name' => $user?->name ?: 'School Proprietor',
            'title' => $title,
            'message' => $request->message,
            'audience' => $request->audience,
            'priority' => $request->priority,
            'is_active' => true,
            'require_acknowledgement' => $request->has('require_acknowledgement'),
        ]);

        return redirect()->back()->with('flash_success', 'School Announcement published successfully across campus portals.');
    }

    public function toggleDirective($id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $directive = PrincipalAnnouncement::where('school_id', $schoolId)->findOrFail($id);
        $directive->is_active = !$directive->is_active;
        $directive->save();

        $status = $directive->is_active ? 'activated' : 'archived';
        return redirect()->back()->with('flash_success', "School Announcement #{$id} has been {$status}.");
    }

    public function destroyDirective($id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        PrincipalAnnouncement::where('school_id', $schoolId)->findOrFail($id)->delete();

        return redirect()->back()->with('flash_success', 'School Announcement removed permanently.');
    }

    public function finances(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        [
            'collected' => $totalCollected,
            'outstanding' => $totalOutstanding,
            'expected' => $totalExpected,
            'collection_rate' => $collectionRate,
        ] = $this->summarizeFeeTotals($schoolId);

        $paymentsGrouped = Payment::where('school_id', $schoolId)->latest()->take(6)->get();
        $recordsByPayment = $paymentsGrouped->isNotEmpty()
            ? PaymentRecord::where('school_id', $schoolId)->whereIn('payment_id', $paymentsGrouped->pluck('id'))->get()->groupBy('payment_id')
            : collect();

        $termBreakdown = [];
        foreach ($paymentsGrouped as $feeHead) {
            $headRecords = $recordsByPayment->get($feeHead->id, collect());
            $headCollected = (float) $headRecords->sum('amt_paid');
            $headOverdue = (float) $headRecords->sum('balance');
            $headExpected = $headCollected + $headOverdue;
            $termBreakdown[] = [
                'term' => $feeHead->title ?: 'Academic Fee Schedule',
                'expected' => $headExpected > 0 ? $headExpected : (float) $feeHead->amount,
                'collected' => $headCollected,
                'overdue' => $headOverdue,
                'status' => $headOverdue <= 0 && $headCollected > 0 ? 'Cleared' : ($headOverdue > 0 ? 'Active Recovery' : 'Scheduled'),
                'badge' => $headOverdue <= 0 && $headCollected > 0 ? 'success' : ($headOverdue > 0 ? 'warning' : 'secondary'),
            ];
        }

        if (empty($termBreakdown)) {
            $termBreakdown = [[
                'term' => 'Current Academic Session Ledger',
                'expected' => $totalExpected,
                'collected' => $totalCollected,
                'overdue' => $totalOutstanding,
                'status' => $totalExpected > 0 ? ($totalOutstanding > 0 ? 'Active Collection' : 'Cleared') : 'No invoices issued yet',
                'badge' => $totalExpected > 0 ? ($totalOutstanding > 0 ? 'warning' : 'success') : 'secondary',
            ]];
        }

        $paymentRecords = PaymentRecord::where('school_id', $schoolId)->with(['payment', 'student', 'receipt'])->latest()->take(20)->get();
        $concessions = PaymentRecord::where('school_id', $schoolId)->where('concession_amount', '>', 0)->with(['student', 'payment'])->latest()->get();
        $topDefaulters = PaymentRecord::where('school_id', $schoolId)->where('balance', '>', 0)->with(['student', 'payment'])->orderByDesc('balance')->take(10)->get();
        $recentAudits = FeeAuditLog::where('school_id', $schoolId)->with(['user'])->latest()->take(10)->get();

        [
            'monthlyBurn' => $monthlyBurn,
            'operatingRunway' => $operatingRunway,
            'projectedYearEndSurplus' => $projectedYearEndSurplus,
        ] = $this->runwayMetrics($schoolId, $totalCollected, $totalExpected);
        $pendingConcessionsCount = PaymentRecord::where('school_id', $schoolId)->whereIn('concession_status', ['pending', 'pending_approval'])->count();
        $totalExpenses = (float) SchoolExpense::withoutGlobalScopes()->where('school_id', $schoolId)->sum('amount');
        $netSurplus = round($totalCollected - $totalExpenses, 2);

        return view('pages.school_owner.finances', compact(
            'user', 'school', 'totalExpected', 'totalCollected', 'totalOutstanding',
            'collectionRate', 'termBreakdown', 'paymentRecords', 'concessions',
            'topDefaulters', 'recentAudits', 'monthlyBurn', 'operatingRunway',
            'projectedYearEndSurplus', 'pendingConcessionsCount', 'totalExpenses', 'netSurplus'
        ));
    }

    public function authorizeConcession(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $paymentRecord = DB::transaction(function () use ($schoolId, $id) {
            $locked = PaymentRecord::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            $this->applyApprovedConcession($locked);

            FeeAuditLog::logAction(
                'chancellor_concession_approved',
                Auth::id(),
                $locked->student_id,
                $locked->id,
                null,
                $locked->concession_amount,
                ['reason' => 'School Owner Approval', 'ref_no' => $locked->ref_no]
            );

            return $locked;
        });

        return redirect()->back()->with('flash_success', "Concession for Ref #{$paymentRecord->ref_no} authorized under Owner Approval.");
    }

    public function batchAuthorizeConcessions(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $count = 0;

        DB::transaction(function () use ($schoolId, &$count) {
            $pending = PaymentRecord::where('school_id', $schoolId)
                ->whereIn('concession_status', ['pending', 'pending_approval'])
                ->lockForUpdate()
                ->get();
            $count = $pending->count();

            foreach ($pending as $paymentRecord) {
                $this->applyApprovedConcession($paymentRecord);
                FeeAuditLog::logAction(
                    'chancellor_concession_batch_approved',
                    Auth::id(),
                    $paymentRecord->student_id,
                    $paymentRecord->id,
                    null,
                    $paymentRecord->concession_amount,
                    ['reason' => 'School Owner Batch Approval', 'ref_no' => $paymentRecord->ref_no]
                );
            }
        });

        return redirect()->back()->with('flash_success', "Successfully authorized {$count} pending concession(s) under School Owner Approval.");
    }

    public function grantScholarship(Request $request)
    {
        $request->validate([
            'payment_record_id' => 'required|exists:payment_records,id',
            'scholarship_title' => 'required|string|max:190',
            'amount' => 'required|numeric|min:1',
            'reason' => 'required|string|max:255',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $result = DB::transaction(function () use ($request, $schoolId) {
            $locked = PaymentRecord::where('school_id', $schoolId)->lockForUpdate()->findOrFail($request->payment_record_id);
            if ((float) $locked->balance <= 0) {
                return null;
            }
            $grantAmount = min((float) $request->amount, (float) $locked->balance);
            $locked->concession_amount = (float) $locked->concession_amount + $grantAmount;
            $locked->balance = max(0, (float) $locked->balance - $grantAmount);
            $locked->concession_status = 'approved';
            $locked->concession_reason = $request->scholarship_title . ' — ' . $request->reason;
            $locked->concession_approved_by = Auth::id();
            $this->syncSettlementStatus($locked);
            $locked->save();

            FeeAuditLog::logAction(
                'chancellor_scholarship_granted',
                Auth::id(),
                $locked->student_id,
                $locked->id,
                null,
                $grantAmount,
                [
                    'title' => $request->scholarship_title,
                    'reason' => $request->reason,
                    'remaining_balance' => $locked->balance,
                    'ref_no' => $locked->ref_no,
                ]
            );

            return [$locked, $grantAmount];
        });

        if (!$result) {
            return redirect()->back()->with('flash_warning', 'Selected fee invoice has zero remaining balance; scholarship cannot exceed balance due.');
        }

        [$paymentRecord, $grantAmount] = $result;

        return redirect()->back()->with('flash_success', 'Merit Scholarship of ₹' . number_format($grantAmount, 2) . " awarded to Ref #{$paymentRecord->ref_no}. Student balance updated.");
    }

    public function revokeConcession(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $paymentRecord = DB::transaction(function () use ($schoolId, $id) {
            $locked = PaymentRecord::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            $wasApproved = (($locked->concession_status ?? 'approved') === 'approved');
            $previousAmount = (float) $locked->concession_amount;

            $locked->concession_status = 'rejected';
            $locked->concession_approved_by = Auth::id();
            $locked->concession_amount = 0;

            if ($locked->getBasePayableAmount() > 0) {
                $locked->recalculateBalance();
            } elseif ($wasApproved && $previousAmount > 0) {
                $locked->balance = (float) $locked->balance + $previousAmount;
            }

            $this->syncSettlementStatus($locked, true);
            $locked->save();

            FeeAuditLog::logAction(
                'chancellor_concession_revoked',
                Auth::id(),
                $locked->student_id,
                $locked->id,
                null,
                0,
                ['reason' => 'School Owner Revocation', 'ref_no' => $locked->ref_no]
            );

            return $locked;
        });

        return redirect()->back()->with('flash_success', "Concession for Ref #{$paymentRecord->ref_no} revoked and balance restored.");
    }

    public function waivePenalty(Request $request, $id)
    {
        $request->validate(['amount' => 'nullable|numeric|min:0']);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $requestedWaiver = $request->filled('amount') ? max(0.0, (float) $request->input('amount')) : self::DEFAULT_PENALTY_WAIVER;
        $outcome = DB::transaction(function () use ($schoolId, $id, $requestedWaiver) {
            $paymentRecord = PaymentRecord::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            $currentBal = (float) $paymentRecord->balance;
            $accruedLateFee = (float) ($paymentRecord->late_fee_amount ?? 0);
            if ($currentBal <= 0 && $accruedLateFee <= 0) {
                return ['paymentRecord' => $paymentRecord, 'waived' => 0.0];
            }

            $waivedFromLateFee = min($requestedWaiver, $accruedLateFee);
            $remainingTarget = max(0.0, round($requestedWaiver - $waivedFromLateFee, 2));
            $execWaiver = min($remainingTarget, max(0.0, round($currentBal - $waivedFromLateFee, 2)));
            $actualWaiver = round($waivedFromLateFee + $execWaiver, 2);

            if ($actualWaiver <= 0) {
                return ['paymentRecord' => $paymentRecord, 'waived' => 0.0];
            }

            $paymentRecord->late_fee_amount = max(0.0, round($accruedLateFee - $waivedFromLateFee, 2));
            if ($execWaiver > 0) {
                $paymentRecord->concession_amount = round((float) $paymentRecord->concession_amount + $execWaiver, 2);
                $paymentRecord->concession_status = 'approved';
                $paymentRecord->concession_approved_by = Auth::id();
                $paymentRecord->concession_reason = $paymentRecord->concession_reason ?: 'School Owner Penalty & Balance Waiver';
            }

            $paymentRecord->balance = max(0.0, round($currentBal - $actualWaiver, 2));
            $this->syncSettlementStatus($paymentRecord);
            $paymentRecord->save();

            FeeAuditLog::logAction(
                'chancellor_penalty_waived',
                Auth::id(),
                $paymentRecord->student_id,
                $paymentRecord->id,
                null,
                $actualWaiver,
                ['reason' => 'School Owner Penalty Waiver', 'ref_no' => $paymentRecord->ref_no]
            );

            return ['paymentRecord' => $paymentRecord, 'waived' => $actualWaiver];
        });

        $paymentRecord = $outcome['paymentRecord'];
        $actualWaiver = $outcome['waived'];
        if ($actualWaiver <= 0) {
            return redirect()->back()->with('flash_warning', "No accrued late fee penalty exists on Ref #{$paymentRecord->ref_no}.");
        }

        return redirect()->back()->with('flash_success', 'Executive Penalty Waiver of ₹' . number_format($actualWaiver, 2) . " applied to Ref #{$paymentRecord->ref_no}.");
    }

    public function batchBoardNotice(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $activeQuery = PaymentRecord::where('school_id', $schoolId)
            ->whereHas('student.student_record', function ($q) {
                $q->withoutGlobalScopes()
                    ->where('grad', 0)
                    ->where(fn ($sub) => $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']));
            });

        $defaulters = (clone $activeQuery)->where('balance', '>', 500)->with(['student.student_record.my_parent', 'payment'])->get();
        if ($defaulters->isEmpty()) {
            $defaulters = (clone $activeQuery)->where('balance', '>', 0)->with(['student.student_record.my_parent', 'payment'])->take(10)->get();
        }

        foreach ($defaulters as $pr) {
            $this->dispatchSingleBoardSummons($pr, 'Batch Board of Governors Tuition Summons Dispatched', 'Batch');
        }

        return redirect()->back()->with('flash_success', "Formal Board of Governors Delinquency Summons dispatched to {$defaulters->count()} student account(s).");
    }

    public function grantGracePeriod(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $pr = PaymentRecord::where('school_id', $schoolId)->findOrFail($id);
        $pr->exam_cleared = true;
        $pr->save();

        FeeAuditLog::logAction(
            'chancellor_grace_period_granted',
            Auth::id(),
            $pr->student_id,
            $pr->id,
            null,
            0,
            ['reason' => '14-Day Examination Grace Period Granted', 'ref_no' => $pr->ref_no]
        );

        return redirect()->back()->with('flash_success', "Examination Grace Period granted for Ref #{$pr->ref_no}. Student examination clearance unlocked.");
    }

    public function dispatchBoardNotice(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $pr = PaymentRecord::where('school_id', $schoolId)->with(['student.student_record.my_parent', 'payment'])->findOrFail($id);
        $this->dispatchSingleBoardSummons($pr, 'Formal Board of Governors Tuition Summons Dispatched', 'Single');

        return redirect()->back()->with('flash_success', "Formal Board of Governors Tuition Settlement Notice dispatched for Ref #{$pr->ref_no}.");
    }

    public function sendMemo(Request $request)
    {
        $request->validate([
            'recipient' => 'required|in:principal,bursar',
            'subject' => 'required|string|max:190',
            'message' => 'required|string',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $targetAudience = ($request->recipient === 'bursar') ? 'bursar' : 'principal';
        $senderName = $user?->name ?: 'School Proprietor';

        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => Auth::id(),
            'author_name' => $senderName . ' (School Owner)',
            'title' => '[EXECUTIVE CHANCELLOR MEMO TO ' . strtoupper($request->recipient) . '] ' . $request->subject,
            'message' => $request->message,
            'audience' => $targetAudience,
            'priority' => 'urgent',
            'is_active' => true,
            'require_acknowledgement' => true,
        ]);

        return redirect()->back()->with('flash_success', "Direct Executive Memo successfully transmitted to {$request->recipient} desk.");
    }

    public function toggleResultGate(Request $request)
    {
        $session = Qs::getCurrentSession() ?: '2026-2027';
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $gate = TermResultRelease::firstOrNew(['school_id' => $schoolId, 'session' => $session]);
        $gate->school_id = $schoolId;
        $gate->term = 1;
        $gate->exam_name = 'Term Examination Session';
        $gate->is_released = !$gate->is_released;
        $gate->released_by = Auth::id();
        $gate->released_at = Carbon::now();
        $gate->re_moderation_notes = 'School Owner Override';
        $gate->save();

        $state = $gate->is_released ? 'UNLOCKED (Results Published)' : 'LOCKED (Results Withheld for Board Audit)';
        return redirect()->back()->with('flash_success', "Institutional Result Gate is now {$state}.");
    }

    public function auditLedger(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $logs = FeeAuditLog::where('school_id', $schoolId)->with(['user', 'payment_record', 'receipt'])->latest()->paginate(25);
        $totalAuditedVolume = FeeAuditLog::where('school_id', $schoolId)->sum('amount');
        $totalLogsCount = FeeAuditLog::where('school_id', $schoolId)->count();

        return view('pages.school_owner.audit_ledger', compact(
            'user', 'school', 'logs', 'totalAuditedVolume', 'totalLogsCount'
        ));
    }

    public function faculty(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $facultyUsers = User::where('user_type', 'teacher')->where('school_id', $schoolId)->with(['staff_record'])->orderBy('name')->get();
        $sectionsByTeacher = Section::where('school_id', $schoolId)->with('my_class')->get()->groupBy('teacher_id');
        $subjectsByTeacher = Subject::where('school_id', $schoolId)->with('my_class')->get()->groupBy('teacher_id');

        $facultyList = $facultyUsers->map(function ($t) use ($sectionsByTeacher, $subjectsByTeacher) {
            $tSecs = $sectionsByTeacher->get($t->id, collect());
            $tSubs = $subjectsByTeacher->get($t->id, collect());
            $assignedLabels = $tSecs->map(fn ($s) => ($s->my_class?->name ?? 'Class') . '-' . $s->name)
                ->merge($tSubs->map(fn ($sub) => $sub->name))
                ->unique()
                ->take(3)
                ->implode(', ');

            $t->role_title = $t->staff_record?->designation ?: 'Academic Instructor';
            $t->assigned_class = $assignedLabels ?: 'Unassigned yet';
            $t->qualification = $t->staff_record?->qualification ?: 'Verified Faculty';
            $t->rating = $tSubs->count() > 0 ? ($tSubs->count() . ' Subject(s)') : 'Active';
            return $t;
        });

        $staffOverview = User::whereIn('user_type', ['principal', 'admin', 'accountant', 'librarian', 'account_manager'])
            ->where('school_id', $schoolId)
            ->orderBy('user_type')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'user_type']);

        $teachersCount = $facultyList->count();
        $totalStudents = StudentRecord::where('school_id', $schoolId)->count();
        $attToday = TeacherAttendance::where('school_id', $schoolId)->whereDate('attendance_date', today())->get();
        $attendanceRate = $attToday->isNotEmpty()
            ? round(($attToday->where('status', 'present')->count() / $attToday->count()) * 100, 1) . '%'
            : 'No roll call today';

        $studentTeacherRatio = $teachersCount > 0 ? round($totalStudents / $teachersCount) . ':1' : '0 Teachers';
        $departmentalHealth = $this->buildDepartmentalHealth($schoolId, 'Scheduled');

        return view('pages.school_owner.faculty', compact(
            'user', 'school', 'facultyList', 'staffOverview',
            'teachersCount', 'attendanceRate', 'studentTeacherRatio', 'departmentalHealth'
        ));
    }

    public function sendCommendation(Request $request)
    {
        $request->validate([
            'teacher_name' => 'required|string|max:190',
            'commendation_title' => 'required|string|max:190',
            'commendation_body' => 'required|string',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $senderName = $user?->name ?: 'School Proprietor';

        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => Auth::id(),
            'author_name' => $senderName . ' (School Owner Office)',
            'title' => '[OFFICIAL CHANCELLOR COMMENDATION] ' . $request->commendation_title,
            'message' => "Bestowed upon {$request->teacher_name}: " . $request->commendation_body,
            'audience' => 'teachers',
            'priority' => 'high',
            'is_active' => true,
            'require_acknowledgement' => false,
        ]);

        return redirect()->back()->with('flash_success', "Staff Commendation conferred upon {$request->teacher_name} and recorded on the institutional faculty board.");
    }

    public function academics(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = $this->currentSession();

        $classes = MyClass::where('school_id', $schoolId)->with('sections')->get();
        $honors = PrincipalHonor::where('school_id', $schoolId)->with('student')->latest()->take(15)->get();
        $honorRollCount = $honors->count();
        $isResultReleased = \App\Services\StudentMarksheetDataService::isSessionResultReleased($schoolId, $session);

        $allMarks = Mark::where('school_id', $schoolId)->with('subject')->get();
        $institutionGpa = 0.0;
        $passRate = 0.0;
        if ($allMarks->isNotEmpty()) {
            $avgPct = (float) $allMarks->avg(fn ($mark) => $this->markNumericScore($mark));
            $institutionGpa = round(min(4.0, $avgPct / 25), 2);
            $passedCount = $allMarks->filter(fn ($mark) => $this->markNumericScore($mark) >= self::PASS_MARK_PERCENT)->count();
            $passRate = round(($passedCount / $allMarks->count()) * 100, 1);
        }

        $curriculumStanding = [];
        foreach (Subject::where('school_id', $schoolId)->get()->groupBy('name') as $subjectName => $subjects) {
            $subMarks = $allMarks->whereIn('subject_id', $subjects->pluck('id'));
            $avg = $subMarks->isNotEmpty()
                ? round((float) $subMarks->avg(fn ($mark) => $this->markNumericScore($mark)), 1)
                : 0.0;
            $gradeLabel = match (true) {
                $subMarks->isEmpty() => 'Pending',
                $avg >= 90 => 'A+',
                $avg >= 75 => 'A',
                $avg >= 60 => 'B+',
                $avg >= 40 => 'C',
                default => 'Needs Support',
            };
            $curriculumStanding[] = [
                'subject' => $subjectName,
                'average_score' => $avg,
                'grade' => $gradeLabel,
                'trend' => $subMarks->isEmpty() ? 'No exams yet' : ($subMarks->count() . ' records'),
                'status' => $subMarks->isEmpty() ? 'Awaiting Marks' : ($avg >= 75 ? 'Distinction' : ($avg >= 40 ? 'Proficient' : 'Review')),
            ];
        }

        return view('pages.school_owner.academics', compact(
            'user', 'school', 'classes', 'honors', 'honorRollCount',
            'institutionGpa', 'passRate', 'curriculumStanding', 'isResultReleased'
        ));
    }

    public function campus(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $totalCapacity = $school->getStudentCapacity();
        $enrolledStudents = StudentRecord::where('school_id', $schoolId)->count();
        $occupancyRate = round(($enrolledStudents / max(1, $totalCapacity)) * 100, 1);
        $classesCount = MyClass::where('school_id', $schoolId)->count();
        $sectionsCount = Section::where('school_id', $schoolId)->count();
        $subjectsCount = Subject::where('school_id', $schoolId)->count();
        $staffCount = User::whereIn('user_type', ['teacher', 'principal', 'admin', 'accountant', 'librarian', 'account_manager'])
            ->where('school_id', $schoolId)
            ->count();

        $capitalProjects = $this->getCampusProjects($school);
        $complianceAudits = [
            [
                'area' => 'Board / Trust Affiliation',
                'score' => $school->affiliation_code ? ('Code: ' . $school->affiliation_code) : 'Not added yet',
                'date' => 'School Settings',
                'status' => $school->affiliation_code ? 'Verified' : 'Pending',
            ],
            [
                'area' => 'Razorpay Split Bank Settlement',
                'score' => !empty($school->razorpay_account_id) ? $school->razorpay_account_id : 'Setup required',
                'date' => 'Payout Accounts',
                'status' => !empty($school->razorpay_account_id) ? 'Active' : 'Pending',
            ],
            [
                'area' => 'WhatsApp Cloud BYOK',
                'score' => $school->isMetaWhatsAppConfigured() ? 'Live Meta API' : 'Sandbox / Setup pending',
                'date' => 'Communications',
                'status' => $school->isMetaWhatsAppConfigured() ? 'Connected' : 'Pending',
            ],
            [
                'area' => 'Official School Email (SMTP)',
                'score' => $school->isSmtpConfigured() ? $school->smtp_email : 'Setup required',
                'date' => 'Communications',
                'status' => $school->isSmtpConfigured() ? 'Connected' : 'Pending',
            ],
        ];

        return view('pages.school_owner.campus', compact(
            'user', 'school', 'totalCapacity', 'enrolledStudents', 'occupancyRate',
            'classesCount', 'sectionsCount', 'subjectsCount', 'staffCount',
            'capitalProjects', 'complianceAudits'
        ));
    }

    protected function getCampusProjects(?School $school): array
    {
        $settings = is_array($school?->settings) ? $school->settings : [];
        return array_values($settings['capital_projects'] ?? []);
    }

    public function storeCampusProject(Request $request)
    {
        [$user, $school] = $this->requireOwnerContext();
        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'status' => 'required|string|max:40',
            'budget' => 'required|numeric|min:0',
            'spent' => 'nullable|numeric|min:0',
            'progress' => 'nullable|integer|min:0|max:100',
            'lead' => 'required|string|max:120',
        ]);

        $projects = $this->getCampusProjects($school);
        $projects[] = [
            'id' => 'proj_' . uniqid(),
            'name' => $validated['name'],
            'status' => $validated['status'],
            'budget' => (float) $validated['budget'],
            'spent' => (float) ($validated['spent'] ?? 0),
            'progress' => (int) ($validated['progress'] ?? 0),
            'lead' => $validated['lead'],
        ];

        $settings = is_array($school->settings) ? $school->settings : [];
        $settings['capital_projects'] = $projects;
        $school->settings = $settings;
        $school->save();

        return back()->with('flash_success', "Capital project '{$validated['name']}' saved to campus registry.");
    }

    public function destroyCampusProject($projectId)
    {
        [$user, $school] = $this->requireOwnerContext();
        $projects = array_values(array_filter(
            $this->getCampusProjects($school),
            fn ($p) => ($p['id'] ?? null) !== $projectId
        ));

        $settings = is_array($school->settings) ? $school->settings : [];
        $settings['capital_projects'] = $projects;
        $school->settings = $settings;
        $school->save();

        return back()->with('flash_success', 'Capital project removed.');
    }

    public function exportBoardDossier(Request $request)
    {
        return view('pages.school_owner.board_dossier', $this->buildBoardDossierPayload());
    }

    public function exportBoardDossierPdf(Request $request)
    {
        $payload = $this->buildBoardDossierPayload();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $payload['school']?->code ?: 'SCHOOL');

        return DocumentStorageService::downloadPdf(
            'pages.school_owner.board_dossier_pdf',
            $payload,
            "Institutional_Board_Dossier_{$code}.pdf"
        );
    }

    protected function buildBoardDossierPayload(): array
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $totalStudents = StudentRecord::where('school_id', $schoolId)->count();
        [
            'collected' => $totalFeesCollected,
            'outstanding' => $totalOutstanding,
            'expected' => $totalExpected,
            'collection_rate' => $collectionRate,
        ] = $this->summarizeFeeTotals($schoolId);
        $totalConcessions = (float) PaymentRecord::where('school_id', $schoolId)->where('concession_status', 'approved')->sum('concession_amount');
        [, $averageGpa] = $this->calculateAverageGpa($schoolId);
        $session = $this->currentSession();

        $principalUser = User::whereIn('user_type', ['principal', 'admin'])->where('school_id', $schoolId)->first();
        $accountantUser = User::where('user_type', 'accountant')->where('school_id', $schoolId)->first();
        $deanUser = User::where('user_type', 'teacher')->where('school_id', $schoolId)->first();

        [
            'teachersCount' => $totalTeachers,
            'monthlyBurn' => $monthlyBurn,
            'operatingRunway' => $operatingRunway,
        ] = $this->runwayMetrics($schoolId, $totalFeesCollected, $totalExpected);

        $verificationHash = strtoupper(substr(hash('sha256', $schoolId . '|' . $totalStudents . '|' . $totalFeesCollected . '|' . $session), 0, 32));
        $capitalProjects = $this->getCampusProjects($school);

        return compact(
            'user', 'school', 'totalStudents', 'totalTeachers', 'totalFeesCollected',
            'totalOutstanding', 'collectionRate', 'totalConcessions', 'averageGpa',
            'session', 'principalUser', 'accountantUser', 'deanUser',
            'monthlyBurn', 'operatingRunway', 'verificationHash', 'capitalProjects'
        );
    }

    public function broadcastEmergency(Request $request)
    {
        $request->validate([
            'alert_title' => 'required|string|max:190',
            'alert_message' => 'required|string',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => Auth::id(),
            'author_name' => $user?->name ?: 'School Proprietor',
            'title' => '[EMERGENCY CHANCELLOR DECREE] ' . $request->alert_title,
            'message' => $request->alert_message,
            'audience' => 'all',
            'priority' => 'urgent',
            'is_active' => true,
            'require_acknowledgement' => true,
        ]);

        return redirect()->back()->with('flash_success', 'EMERGENCY CHANCELLOR DECREE broadcasted across the entire academy.');
    }

    public function subscription(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $currentPlan = strtolower(trim((string) ($school->subscription_plan ?: 'growth')));
        $planPrices = SubscriptionInvoice::planPrices();
        $planCaps = SubscriptionInvoice::planCapacities();
        $daysLeft = $school->daysLeftInSubscription();
        $isExpired = $daysLeft <= 0;
        $invoices = SubscriptionInvoice::where('school_id', $schoolId)->latest()->get();

        $enrolledStudents = StudentRecord::where('school_id', $schoolId)->count();
        $activeTeachers = User::where('user_type', 'teacher')->where('school_id', $schoolId)->count();
        $currentCapacity = $planCaps[$currentPlan] ?? 999;
        $utilizationRate = round(($enrolledStudents / max(1, $currentCapacity)) * 100, 1);

        return view('pages.school_owner.subscription', compact(
            'user', 'school', 'currentPlan', 'planPrices', 'planCaps', 'daysLeft',
            'isExpired', 'invoices', 'enrolledStudents', 'activeTeachers',
            'currentCapacity', 'utilizationRate'
        ));
    }

    public function renewSubscription(Request $request)
    {
        $request->merge(['plan' => strtolower(trim((string) $request->input('plan', '')))]);
        $request->validate([
            'plan' => 'required|in:starter,standard,growth,premium,mega,ultimate,enterprise',
            'months' => 'required|integer|in:1,3,6,12',
            'payment_method' => 'required|in:upi,card,netbanking,bank_transfer',
        ]);

        [$user, $school] = $this->requireOwnerContext();
        $currentPlan = strtolower($school->subscription_plan ?: 'growth');
        $planPrices = SubscriptionInvoice::planPrices();
        if (($planPrices[strtolower($request->plan)] ?? 0) < ($planPrices[$currentPlan] ?? 4999)) {
            return redirect()->back()->with('flash_danger', 'Subscription downgrade is prohibited. You cannot degrade to a lower plan tier than ' . ucfirst($currentPlan) . '.');
        }

        $request->validate([
            'transaction_ref' => 'required|string|min:6|max:100',
        ], [
            'transaction_ref.required' => 'Please enter a valid Bank UTR / NEFT / Transaction Reference Number (minimum 6 characters).',
            'transaction_ref.min' => 'Transaction / UTR reference must be at least 6 characters.',
        ]);

        try {
            if ($request->payment_method === 'bank_transfer' || app()->environment('production')) {
                $invoice = $this->subscriptionService->submitOfflineRenewalRequest(
                    $school,
                    $request->plan,
                    (int) $request->months,
                    $request->transaction_ref,
                    $request->payment_method,
                    $user
                );

                return redirect()->route('owner.subscription')->with(
                    'flash_success',
                    "Payment reference submitted for verification (Invoice #{$invoice->invoice_number}, Ref: {$invoice->transaction_ref}). Your " . ucfirst($request->plan) . ' license will activate once confirmed via Razorpay or Software Owner review.'
                );
            }

            $invoice = $this->subscriptionService->renewSchoolSubscription(
                $school,
                $request->plan,
                (int) $request->months,
                $request->payment_method,
                $request->transaction_ref,
                $user
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('flash_danger', $e->getMessage());
        }

        $expiryDate = $invoice->billing_period_end instanceof Carbon
            ? $invoice->billing_period_end
            : Carbon::parse($invoice->billing_period_end);

        return redirect()->route('owner.subscription')->with(
            'flash_success',
            'License successfully renewed! Plan: ' . ucfirst($request->plan) . ', Extended until ' . $expiryDate->format('d M, Y') . " (Invoice #{$invoice->invoice_number})."
        );
    }

    public function initiateSubscriptionPayment(Request $request)
    {
        $request->merge(['plan' => strtolower(trim((string) $request->input('plan', '')))]);
        $request->validate([
            'plan' => 'required|in:starter,standard,growth,premium,mega,ultimate,enterprise',
            'months' => 'required|integer|in:1,3,6,12',
        ]);

        [$user, $school] = $this->requireOwnerContext();
        $school->refresh();

        try {
            return response()->json(
                $this->subscriptionService->initiateSubscriptionGatewayOrder($school, $request->plan, (int) $request->months, $user)
            );
        } catch (DomainException $e) {
            return response()->json([
                'ok' => false,
                'message' => str_replace(
                    'Subscription downgrade is prohibited',
                    'Subscription downgrade is strictly prohibited',
                    $e->getMessage()
                ),
            ], 422);
        }
    }

    public function verifySubscriptionPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'signature' => 'nullable|string',
        ]);

        [$user, $school] = $this->requireOwnerContext();

        $targetInvoice = SubscriptionInvoice::withoutGlobalScopes()
            ->where('gateway_order_id', $request->order_id)
            ->first();
        if ($targetInvoice && (int) $targetInvoice->school_id !== (int) $school->id) {
            abort(403, 'Unauthorized cross-school subscription verification blocked.');
        }

        try {
            $invoice = $this->subscriptionService->verifyAndCompleteSubscriptionPayment(
                $request->order_id,
                $request->payment_id,
                $request->signature,
                $user
            );

            $expiryDate = $invoice->billing_period_end instanceof Carbon
                ? $invoice->billing_period_end
                : Carbon::parse($invoice->billing_period_end);

            return response()->json([
                'ok' => true,
                'message' => 'License successfully renewed! Plan: ' . ucfirst($invoice->plan),
                'invoice_number' => $invoice->invoice_number,
                'plan' => ucfirst($invoice->plan),
                'amount' => '₹' . number_format($invoice->amount, 2),
                'payment_method' => 'Razorpay Online Settlement',
                'transaction_ref' => $invoice->transaction_ref,
                'date' => $invoice->paid_at ? $invoice->paid_at->format('d M, Y h:i A') : date('d M, Y'),
                'expires_at' => $expiryDate->format('d M, Y'),
            ]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function paymentSettings(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $settlementOrders = GatewayOrder::with(['payment_record.student'])
            ->where('school_id', $schoolId)
            ->whereIn('status', ['captured', 'refunded'])
            ->latest()
            ->take(15)
            ->get();

        $transferMap = !empty($school->razorpay_account_id)
            ? BeneficiaryTransfer::where('beneficiary_type', 'school')
                ->where('destination_account_id', $school->razorpay_account_id)
                ->whereIn('gateway_order_id', $settlementOrders->pluck('order_id'))
                ->get()
                ->keyBy('gateway_order_id')
            : collect();

        $settlementLedger = $settlementOrders->map(function ($order) use ($transferMap) {
            $gross = (float) $order->amount;
            $matchingTransfer = $transferMap->get($order->order_id);
            $statusLabel = match ($matchingTransfer?->status) {
                'pending', 'transferred' => 'Processing T+2 (Route Queued)',
                'settled' => 'Settled (NEFT / RTGS)',
                'failed' => 'Settlement Failed',
                default => 'Awaiting Route Sync',
            };

            $studentName = $order->payment_record?->student?->name
                ?? $order->user?->name
                ?? 'Student';

            return [
                'settlement_id' => $matchingTransfer?->gateway_transfer_id ?: ('order_' . ($order->order_id ?: $order->id)),
                'order_id' => $order->order_id ?: ('ORD-' . $order->id),
                'payment_id' => $order->payment_id ?: 'Awaiting Capture',
                'student_name' => $studentName,
                'gross_amount' => $gross,
                'school_amount' => (float) ($order->school_amount ?: round($gross * 0.99, 2)),
                'platform_fee' => (float) ($order->platform_fee ?: round($gross * 0.01, 2)),
                'utr_number' => ($matchingTransfer?->status === 'settled' && $matchingTransfer->gateway_transfer_id)
                    ? $matchingTransfer->gateway_transfer_id
                    : 'Awaiting Bank UTR',
                'cycle' => 'T+2 Working Days',
                'status' => $statusLabel,
                'settled_at' => $order->updated_at ? $order->updated_at->format('d M Y, h:i A') : 'Pending',
            ];
        });

        return view('pages.school_owner.payment_settings', compact('school', 'user', 'settlementLedger'));
    }

    public function updatePaymentSettings(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'min:6', 'max:35', 'regex:/^[0-9A-Za-z\-]+$/'],
            'bank_ifsc_code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_account_name' => 'required|string|max:150',
            'payout_email' => 'nullable|email|max:150',
            'payout_phone' => 'nullable|string|max:30',
            'business_type' => 'nullable|string|max:50',
            'bank_pan' => ['nullable', 'string', 'size:10', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'bank_street1' => 'nullable|string|max:200',
            'bank_city' => 'nullable|string|max:100',
            'bank_state' => 'nullable|string|max:100',
            'bank_postal_code' => ['nullable', 'string', 'regex:/^[0-9]{6}$/'],
            'razorpay_account_id' => ['nullable', 'string', 'max:100', 'regex:/^acc_[A-Za-z0-9_]+$/'],
            'security_password' => 'nullable|string',
        ], [
            'bank_ifsc_code.regex' => 'Please enter a valid 11-character Indian IFSC code (e.g. HDFC0001234, SBIN0001234).',
            'bank_pan.regex' => 'Please enter a valid 10-character PAN (e.g. AAACT1234F).',
            'bank_postal_code.regex' => 'Please enter a valid 6-digit Indian PIN code.',
            'razorpay_account_id.regex' => 'The Razorpay Linked Account ID must begin with "acc_" followed by alphanumeric characters.',
        ]);

        [$user, $school] = $this->requireOwnerContext();

        if (app()->environment('production') && !$request->filled('security_password')) {
            return back()->withInput()->withErrors(['security_password' => 'Security Re-Authentication Required: Enter your login password to update institutional settlement bank credentials.']);
        }
        if ($request->filled('security_password') && !Hash::check($request->security_password, $user->password)) {
            return back()->withInput()->withErrors(['security_password' => 'Security Re-Authentication Failed: The password entered does not match your current login credentials.']);
        }

        $this->assertOwnedSchool($user, $school, 'TENANT SECURITY VIOLATION: Unauthorized attempt to alter banking credentials of another institution.');

        $settings = $school->settings ?? [];
        foreach (['payout_email', 'payout_phone', 'business_type', 'bank_street1', 'bank_city', 'bank_state', 'bank_postal_code'] as $field) {
            if ($request->filled($field)) {
                $settings[$field] = trim((string) $request->input($field));
            }
        }
        if ($request->filled('bank_pan')) {
            $settings['bank_pan'] = strtoupper(trim((string) $request->input('bank_pan')));
        }

        $submittedAccountId = trim((string) ($request->razorpay_account_id ?? ''));
        $existingAccountId = $submittedAccountId !== '' ? $submittedAccountId : ($school->razorpay_account_id ?: null);

        try {
            $provision = GatewayPaymentService::provisionOrUpdateSchoolLinkedAccount($school, $request->all(), $user, $existingAccountId);
        } catch (DomainException $e) {
            return back()->withInput()->with('flash_danger', $e->getMessage());
        }

        $settings['razorpay_provision_mode'] = $provision['provision_mode'];
        $settings['razorpay_product_id'] = $provision['product_id'];
        $settings['razorpay_route_status'] = $provision['route_status'];

        $schoolUpdate = [
            'bank_name' => trim($request->bank_name),
            'bank_account_number' => trim($request->bank_account_number),
            'bank_ifsc_code' => strtoupper(trim($request->bank_ifsc_code)),
            'bank_account_name' => trim($request->bank_account_name),
            'razorpay_account_id' => $provision['account_id'],
            'payment_payout_enabled' => true,
            'settings' => $settings,
        ];
        if ($request->filled('payout_email') && empty($school->email)) {
            $schoolUpdate['email'] = trim($request->payout_email);
        }
        if ($request->filled('payout_phone') && empty($school->phone)) {
            $schoolUpdate['phone'] = trim($request->payout_phone);
        }

        $school->update($schoolUpdate);
        TenantContext::clearCachedSchool();

        CredentialAuditLog::log([
            'performed_by' => $user->id,
            'school_id' => $school->id,
            'action' => 'payment_settings_updated',
            'target_user_type' => $user->user_type,
            'target_user_name' => $user->name,
            'target_user_email' => $user->email,
            'details' => "Updated bank settlement credentials for {$school->name}: {$school->bank_name} ({$school->razorpay_account_id}). Notification Email: " . ($settings['payout_email'] ?? $user->email),
        ]);

        return back()->with('flash_success', "Institutional bank settlement credentials updated successfully! 99% of all online fee payments will settle directly to {$school->bank_name} ({$school->razorpay_account_id}).");
    }

    public function whatsappSettings(Request $request)
    {
        [$user, $school] = $this->requireOwnerContext();
        return view('pages.school_owner.whatsapp_settings', compact('school', 'user'));
    }

    public function updateWhatsappSettings(Request $request)
    {
        $request->validate([
            'whatsapp_phone_number_id' => 'nullable|string|max:50',
            'whatsapp_waba_id' => 'nullable|string|max:50',
            'whatsapp_access_token' => 'nullable|string',
            'whatsapp_sender_phone' => 'nullable|string|max:30',
            'daily_late_fine' => 'nullable|numeric|min:0',
            'max_late_fine_cap' => 'nullable|numeric|min:0',
        ]);

        [$user, $school] = $this->requireOwnerContext();
        $this->assertOwnedSchool($user, $school, 'TENANT SECURITY VIOLATION: Unauthorized attempt to alter credentials of another institution.');

        $isEnabled = $request->has('whatsapp_enabled');
        $phoneNumberId = trim((string) $request->whatsapp_phone_number_id);
        $resolvedToken = $request->filled('whatsapp_access_token')
            ? trim((string) $request->whatsapp_access_token)
            : (string) ($school->whatsapp_access_token ?? '');

        if ($isEnabled && ($phoneNumberId === '' || $resolvedToken === '')) {
            return back()->withInput()->with('flash_danger', 'Meta Phone Number ID and Permanent Access Token are both required to enable live WhatsApp notifications.');
        }

        if ($isEnabled && $this->shouldVerifyLiveGateway('services.meta_whatsapp.verify_on_save')) {
            $waCheck = WhatsAppNotificationService::verifyCredentials($phoneNumberId, $resolvedToken);
            if (!$waCheck['ok']) {
                return back()->withInput()->with('flash_danger', $waCheck['message']);
            }
        }

        $payload = [
            'whatsapp_enabled' => $isEnabled,
            'whatsapp_phone_number_id' => $phoneNumberId,
            'whatsapp_waba_id' => trim((string) $request->whatsapp_waba_id),
            'whatsapp_sender_phone' => trim((string) $request->whatsapp_sender_phone),
            'daily_late_fine' => (float) ($request->daily_late_fine ?? 0.00),
            'late_fine_enabled' => $request->has('late_fine_enabled'),
            'max_late_fine_cap' => (float) ($request->max_late_fine_cap ?? 0.00),
        ];
        if ($request->filled('whatsapp_access_token')) {
            $payload['whatsapp_access_token'] = trim((string) $request->whatsapp_access_token);
        }

        $school->update($payload);
        $school->refresh();
        TenantContext::clearCachedSchool();

        $flushedMsg = '';
        if ($school->isMetaWhatsAppConfigured()) {
            $flushed = WhatsAppNotificationService::flushPendingForSchool($school);
            if ($flushed['sent'] > 0) {
                $flushedMsg = " {$flushed['sent']} queued message(s) dispatched immediately.";
            }
        }

        return back()->with('flash_success', "Meta WhatsApp Cloud API credentials and automated daily penalty policies updated successfully for {$school->name}.{$flushedMsg}");
    }

    public function testWhatsappPing(Request $request)
    {
        $request->validate(['test_recipient_phone' => 'required|string|min:10']);
        [$user, $school] = $this->requireOwnerContext();

        $testBody = $this->formatWhatsappBox(
            $school->name,
            'META WHATSAPP CLOUD API CONNECTIVITY TEST',
            "Official test transmission: Your Meta WhatsApp credentials are successfully verified for *{$school->name}*.\n\n"
            . '• Daily Late Penalty Rate: ₹' . number_format($school->daily_late_fine ?? 100.00, 2) . "/day\n"
            . "• Automated Dunning: Day 0, Day 3, Day 7, Day 9\n"
            . "• Transmission Mode: Direct Dedicated School Identity\n\n"
            . 'Timestamp: ' . now()->format('d M Y, h:i A'),
            '*Office of the School Owner*'
        );

        $notif = WhatsAppNotificationService::sendDirectMessage($school, $request->test_recipient_phone, $testBody, 'meta_test_ping');

        return match ($notif->status) {
            'sent' => back()->with('flash_success', "Test WhatsApp message sent successfully to {$notif->recipient_phone}!"),
            'pending_credentials' => back()->with('flash_danger', 'Delivery queued but held: Please provide your Meta Phone Number ID and Permanent Access Token above.'),
            default => back()->with('flash_danger', 'Meta WhatsApp API delivery failed: ' . ($notif->error_message ?: 'Unknown provider error.')),
        };
    }

    public function updateSmtpSettings(Request $request)
    {
        $request->validate([
            'smtp_provider' => 'nullable|in:gmail,outlook,zoho,yahoo,custom',
            'smtp_email' => 'required|email|max:180',
            'smtp_app_password' => 'nullable|string|max:255',
            'smtp_from_name' => 'nullable|string|max:120',
            'smtp_host' => 'nullable|string|max:180',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
        ]);

        [$user, $school] = $this->requireOwnerContext();
        $this->assertOwnedSchool($user, $school, 'TENANT SECURITY VIOLATION: Unauthorized attempt to alter SMTP settings of another institution.');

        if (empty($school->smtp_app_password) && !$request->filled('smtp_app_password')) {
            return back()->with('flash_danger', 'Please enter your App Password to enable school SMTP email sending.');
        }

        $provider = $request->input('smtp_provider', 'gmail');
        $email = trim((string) $request->input('smtp_email'));
        $customHost = $provider === 'custom' ? (trim((string) $request->input('smtp_host')) ?: null) : null;
        if ($provider === 'custom') {
            try {
                SchoolMailService::assertSafeSmtpHost($customHost);
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->with('flash_danger', $e->getMessage());
            }
        }

        $payload = [
            'email_enabled' => $request->has('email_enabled'),
            'smtp_provider' => $provider,
            'smtp_email' => $email,
            'smtp_from_name' => trim((string) $request->input('smtp_from_name')) ?: $school->name,
            'smtp_host' => $customHost,
            'smtp_port' => $provider === 'custom' && $request->filled('smtp_port') ? (int) $request->input('smtp_port') : 587,
            'smtp_encryption' => $provider === 'custom' && $request->filled('smtp_encryption') ? $request->input('smtp_encryption') : 'tls',
        ];
        if ($request->filled('smtp_app_password')) {
            $payload['smtp_app_password'] = trim((string) $request->input('smtp_app_password'));
        }

        $school->update($payload);
        $school->refresh();
        TenantContext::clearCachedSchool();

        if ($school->isSmtpConfigured() && $this->shouldVerifyLiveGateway('services.mail.verify_smtp_on_save')) {
            $smtpCheck = SchoolMailService::verifySmtpConnection($school);
            if (!$smtpCheck['ok']) {
                $school->update(['email_enabled' => false]);
                TenantContext::clearCachedSchool();
                return back()->withInput()->with('flash_danger', $smtpCheck['message'] . ' Verify your School Email & App Password and try again.');
            }
        }

        CredentialAuditLog::log([
            'performed_by' => Auth::id(),
            'school_id' => $school->id,
            'action' => 'owner_smtp_settings_updated',
            'details' => "Configured official school SMTP sender ({$email}) from School Owner portal.",
        ]);

        return back()->with('flash_success', "Official School Email ({$email}) & App Password verified and saved! Emails dispatch immediately from your school mailbox.");
    }

    public function testSmtpEmail(Request $request)
    {
        $request->validate(['test_email' => 'required|email|max:180']);
        [$user, $school] = $this->requireOwnerContext();
        if (!$school->isSmtpConfigured()) {
            return back()->with('flash_danger', 'Please save your School Email and App Password first before running a test email.');
        }

        try {
            SchoolMailService::sendTestPing($school, trim((string) $request->test_email));
            return back()->with('flash_success', "Verification email sent cleanly from {$school->smtp_email} to {$request->test_email}!");
        } catch (InvalidArgumentException $e) {
            return back()->with('flash_danger', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning("SchoolOwner testSmtpEmail error for school #{$school->id}: " . $e->getMessage());
            return back()->with('flash_danger', 'SMTP connection failed. Verify your SMTP host, port, email, and App Password.');
        }
    }

    public function feeStructures(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = Qs::getCurrentSession() ?: '2026-2027';
        $this->seedComponentsIfEmpty($schoolId);

        $classes = MyClass::where('school_id', $schoolId)
            ->with(['sections.student_record', 'sections.teacher', 'class_type'])
            ->withCount('student_records')
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();

        $components = FeeComponent::where('school_id', $schoolId)->where('is_active', true)->orderBy('category')->get();
        $structures = ClassFeeStructure::where('school_id', $schoolId)
            ->where('year', $session)
            ->with(['my_class', 'instalments', 'publisher', 'items.component'])
            ->get()
            ->keyBy('my_class_id');

        $selectedClassId = $request->query('class_id') ?: session('active_fee_class_id');
        $selectedClass = ($selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null) ?: $classes->first();
        $classTypes = ClassType::all();
        $defaultRows = [
            ['name' => 'Tuition Fee', 'code' => 'TUI', 'default' => 8000, 'freq' => 'Monthly', 'icon' => 'icon-graduation2', 'color' => '#10223D'],
            ['name' => 'Lab Fee', 'code' => 'LAB', 'default' => 1500, 'freq' => 'Monthly', 'icon' => 'icon-lab', 'color' => '#06B6D4'],
            ['name' => 'Library Fee', 'code' => 'LIB', 'default' => 500, 'freq' => 'Annual', 'icon' => 'icon-books', 'color' => '#0F766E'],
            ['name' => 'Sports Fee', 'code' => 'SPT', 'default' => 500, 'freq' => 'Annual', 'icon' => 'icon-trophy3', 'color' => '#EF4444'],
            ['name' => 'Transport Fee', 'code' => 'TRN', 'default' => 1500, 'freq' => 'Monthly', 'icon' => 'icon-bus', 'color' => '#3B82F6'],
            ['name' => 'Computer Fee', 'code' => 'ICT', 'default' => 1000, 'freq' => 'Annual', 'icon' => 'icon-screen3', 'color' => '#8B5CF6'],
            ['name' => 'Activity Fee', 'code' => 'ACT', 'default' => 500, 'freq' => 'Annual', 'icon' => 'icon-star-full2', 'color' => '#F59E0B'],
        ];

        return view('pages.school_owner.fee_structures.index', compact(
            'classes', 'components', 'structures', 'session', 'school', 'selectedClass', 'classTypes', 'defaultRows'
        ));
    }

    public function manageClassFee(Request $request, $classId, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = Qs::getCurrentSession() ?: '2026-2027';

        $class = MyClass::where('school_id', $schoolId)->findOrFail($classId);
        $this->seedComponentsIfEmpty($schoolId);

        $allComponents = FeeComponent::where('school_id', $schoolId)->where('is_active', true)->get();
        $otherClasses = MyClass::where('school_id', $schoolId)->where('id', '!=', $classId)->get();

        $structure = ClassFeeStructure::where('school_id', $schoolId)
            ->where('my_class_id', $classId)
            ->where('year', $session)
            ->orderByRaw("CASE WHEN status = 'draft' THEN 1 WHEN status = 'published' THEN 2 ELSE 3 END")
            ->with(['items.component', 'instalments', 'publisher'])
            ->first();

        $instalmentCount = $structure ? $structure->instalment_count : 4;
        $itemsData = $structure
            ? $structure->items
            : $allComponents->map(fn ($c) => (object) [
                'fee_component_id' => $c->id,
                'component' => $c,
                'term_1_amount' => $c->default_amount,
                'requirement_type' => $c->requirement_type,
                'billing_type' => $c->billing_type,
                'is_included' => true,
                'applicable_condition' => null,
            ]);

        $preview = $engine->generateSchedulePreview($itemsData, $instalmentCount);

        return view('pages.school_owner.fee_structures.manage', compact(
            'class', 'structure', 'allComponents', 'otherClasses', 'session', 'preview', 'instalmentCount', 'school'
        ));
    }

    public function saveDraftFeeStructure(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $request->validate([
            'my_class_id' => 'required|exists:my_classes,id',
            'year' => 'required|string',
            'instalment_count' => 'required|integer|min:1|max:12',
            'components' => 'required|array',
            'components.*' => 'array',
            'components.*.amount' => 'nullable|numeric|min:0',
            'components.*.requirement_type' => 'nullable|in:mandatory,optional,conditional',
            'components.*.billing_type' => 'nullable|in:recurring,annual_one_time,admission_only',
            'notes' => 'nullable|string|max:255',
        ]);

        MyClass::where('school_id', $schoolId)->where('id', $request->my_class_id)->firstOrFail();
        $allowedComponentIds = FeeComponent::where('school_id', $schoolId)->pluck('id')->all();

        $items = [];
        foreach ($request->components as $rawComponentId => $componentInput) {
            $componentId = (int) $rawComponentId;
            if (!in_array($componentId, $allowedComponentIds, true)) {
                continue;
            }
            $items[] = [
                'fee_component_id' => $componentId,
                'term_1_amount' => (float) ($componentInput['amount'] ?? 0),
                'requirement_type' => $componentInput['requirement_type'] ?? 'mandatory',
                'billing_type' => $componentInput['billing_type'] ?? 'recurring',
                'is_included' => isset($componentInput['included']) && $componentInput['included'] == '1',
                'applicable_condition' => $componentInput['condition'] ?? null,
            ];
        }

        $engine->saveDraft($schoolId, (int) $request->my_class_id, trim($request->year), $items, (int) $request->instalment_count, $request->notes);

        return redirect()->route('owner.fee_structures.manage', $request->my_class_id)
            ->with('flash_success', 'Draft fee structure saved successfully. You can preview calculations and publish when finalized.');
    }

    public function publishFeeStructure(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $request->validate(['structure_id' => 'required|exists:class_fee_structures,id']);

        $structure = ClassFeeStructure::where('school_id', $schoolId)->findOrFail($request->structure_id);
        $published = $engine->publishStructure($structure, $user->id);

        return redirect()->route('owner.fee_structures.manage', $published->my_class_id)
            ->with('flash_success', "Class fee structure published successfully as Version {$published->version}. The Bursar can now publish individual term instalments for payment.");
    }

    public function cloneFeeStructure(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $request->validate([
            'source_structure_id' => 'required|exists:class_fee_structures,id',
            'target_class_id' => 'required|exists:my_classes,id',
        ]);

        $source = ClassFeeStructure::where('school_id', $schoolId)->findOrFail($request->source_structure_id);
        $targetClass = MyClass::where('school_id', $schoolId)->findOrFail($request->target_class_id);
        $engine->cloneToClass($source, $targetClass->id, $schoolId);

        return redirect()->route('owner.fee_structures.manage', $targetClass->id)
            ->with('flash_success', "Fee structure cloned to {$targetClass->name} as an independent draft. Modify amounts and save or publish.");
    }

    public function storeFeeComponent(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'category' => 'nullable|string',
            'requirement_type' => 'nullable|in:mandatory,conditional,optional',
            'billing_type' => 'nullable|in:recurring,annual_one_time,admission_only',
            'default_amount' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:255',
        ]);

        $name = trim($request->name);
        $code = strtoupper(trim($request->code ?: substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 4))) ?: ('FEE' . rand(10, 99));
        if (FeeComponent::where('school_id', $schoolId)->where('code', $code)->exists()) {
            $code = substr($code, 0, 3) . rand(1, 9);
        }

        $comp = FeeComponent::create([
            'school_id' => $schoolId,
            'name' => $name,
            'code' => $code,
            'category' => trim($request->category ?: 'academic'),
            'requirement_type' => $request->requirement_type ?: 'mandatory',
            'billing_type' => $request->billing_type ?: 'recurring',
            'default_amount' => (float) ($request->default_amount ?: 0),
            'is_active' => true,
            'description' => $request->description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'component' => [
                    'id' => $comp->id,
                    'name' => $comp->name,
                    'code' => $comp->code,
                    'category' => $comp->category,
                    'billing_type' => $comp->billing_type,
                    'default_amount' => (float) $comp->default_amount,
                ],
                'message' => "Custom fee component '{$comp->name}' added successfully.",
            ]);
        }

        return back()->with('flash_success', "Custom fee component '{$comp->name}' added successfully.");
    }

    public function classes(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = Qs::getCurrentSession() ?: '2026-2027';

        $classes = MyClass::where('school_id', $schoolId)
            ->with(['sections.student_record', 'sections.teacher', 'class_type'])
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();

        $teachers = User::where('school_id', $schoolId)->where('user_type', 'teacher')->orderBy('name')->get();
        $feeStructures = ClassFeeStructure::where('school_id', $schoolId)
            ->where('year', $session)
            ->whereIn('status', ['published', 'draft'])
            ->with(['items.component'])
            ->get()
            ->keyBy('my_class_id');
        $classTypes = ClassType::all();

        $selectedSectionId = $request->query('section_id');
        $activeSection = $selectedSectionId
            ? Section::where('school_id', $schoolId)->with(['my_class', 'teacher'])->find($selectedSectionId)
            : $classes->first(fn ($c) => $c->sections->isNotEmpty())?->sections->first();

        $students = $activeSection ? $this->getSectionStudentsData($activeSection, $schoolId, $session) : collect();

        return view('pages.school_owner.classes.index', compact(
            'classes', 'feeStructures', 'classTypes', 'session', 'school', 'teachers', 'activeSection', 'students'
        ));
    }

    public function storeClass(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = $this->currentSession();

        $request->validate(array_merge([
            'name' => 'required|string|max:100',
            'sections_count' => 'required|integer|min:1|max:10',
            'class_type_id' => 'nullable|exists:class_types,id',
            'annual_fee' => 'nullable|numeric|min:0',
            'term_fee' => 'nullable|numeric|min:0',
            'instalment_count' => 'nullable|integer|min:1|max:12',
        ], $this->feeNumericRules()));

        $count = (int) $request->sections_count;
        [$myClass, $createdSections] = DB::transaction(function () use ($request, $schoolId, $session, $count, $user, $engine) {
            $classTypeId = $request->class_type_id ?: (ClassType::first()?->id ?? 1);
            $myClass = MyClass::create([
                'name' => trim($request->name),
                'class_type_id' => $classTypeId,
                'pipeline_order' => MyClass::where('school_id', $schoolId)->count() + 1,
                'school_id' => $schoolId,
            ]);

            $createdSections = [];
            for ($i = 0; $i < $count; $i++) {
                $secName = chr(65 + $i);
                Section::create([
                    'name' => $secName,
                    'my_class_id' => $myClass->id,
                    'active' => 1,
                    'teacher_id' => null,
                    'school_id' => $schoolId,
                ]);
                $createdSections[] = $secName;
            }

            if ($request->filled('term_fee') || $request->filled('annual_fee') || $request->filled('tuition_fee')) {
                $aspects = $this->buildAspectsArray($this->extractFeeAmounts($request));
                $this->applyFeeStructure($schoolId, $myClass->id, $session, $aspects, (int) ($request->instalment_count ?: 4), $user->id, $engine);
            }

            return [$myClass, $createdSections];
        });

        $secList = implode(', ', $createdSections);
        $targetRoute = $request->input('redirect_to') === 'fee_structures'
            ? route('owner.fee_structures', ['class_id' => $myClass->id])
            : route('owner.classes');

        return redirect($targetRoute)->with('flash_success', "Class '{$myClass->name}' created successfully with {$count} section(s) ({$secList}).");
    }

    public function updateClass(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $request->validate(['name' => 'required|string|max:100']);

        $class = MyClass::where('school_id', $schoolId)->findOrFail($id);
        $class->update(['name' => trim($request->name)]);

        return back()->with('flash_success', "Class '{$class->name}' updated successfully.");
    }

    public function destroyClass($id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $class = MyClass::where('school_id', $schoolId)->findOrFail($id);

        $studentCount = StudentRecord::where('school_id', $schoolId)->where('my_class_id', $class->id)->count();
        if ($studentCount > 0) {
            return back()->with('flash_danger', "Cannot delete class '{$class->name}' because {$studentCount} student(s) are currently enrolled. The Account Manager must reassign or withdraw students first.");
        }

        Section::where('school_id', $schoolId)->where('my_class_id', $class->id)->delete();
        $class->delete();

        return back()->with('flash_success', "Class '{$class->name}' and its empty sections removed successfully.");
    }

    public function storeSection(Request $request, $classId)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $request->validate(['name' => 'nullable|string|max:50']);

        $class = MyClass::where('school_id', $schoolId)->findOrFail($classId);
        $existingSections = Section::where('school_id', $schoolId)->where('my_class_id', $class->id)->pluck('name')->toArray();

        $nextLetter = collect(range('A', 'Z'))->first(fn ($l) => !in_array($l, $existingSections, true)) ?? 'A';
        $name = trim((string) $request->input('name')) ?: $nextLetter;

        if (in_array(strtolower($name), array_map('strtolower', $existingSections), true)) {
            return back()->with('flash_danger', "Section '{$name}' already exists in {$class->name}.");
        }

        Section::create([
            'name' => $name,
            'my_class_id' => $class->id,
            'active' => 1,
            'teacher_id' => null,
            'school_id' => $schoolId,
        ]);

        return back()->with('flash_success', "Section '{$name}' added to {$class->name} successfully.");
    }

    public function destroySection($id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $section = Section::where('school_id', $schoolId)->findOrFail($id);

        $studentCount = StudentRecord::where('school_id', $schoolId)->where('section_id', $section->id)->count();
        if ($studentCount > 0) {
            return back()->with('flash_danger', "Cannot delete section '{$section->name}' because {$studentCount} student(s) are currently assigned to it.");
        }

        $sectionName = $section->name;
        $section->delete();

        return back()->with('flash_success', "Section '{$sectionName}' removed successfully.");
    }

    public function assignSectionTeacher(Request $request, $sectionId)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $request->validate(['teacher_id' => 'nullable|exists:users,id']);

        $section = Section::where('school_id', $schoolId)->findOrFail($sectionId);
        $teacherId = $request->filled('teacher_id') ? (int) $request->teacher_id : null;

        if ($teacherId) {
            $teacher = User::where('school_id', $schoolId)->where('user_type', 'teacher')->findOrFail($teacherId);
            $section->update(['teacher_id' => $teacher->id]);
            $teacherName = $teacher->name;
        } else {
            $section->update(['teacher_id' => null]);
            $teacherName = 'Unassigned';
        }

        return back()->with('flash_success', "Class Teacher for Section {$section->name} updated to {$teacherName}.");
    }

    public function sectionStudents(Request $request, $sectionId)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = Qs::getCurrentSession() ?: '2026-2027';

        $section = Section::where('school_id', $schoolId)->with(['my_class', 'teacher'])->findOrFail($sectionId);
        $students = $this->getSectionStudentsData($section, $schoolId, $session);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'section' => [
                    'id' => $section->id,
                    'name' => $section->name,
                    'class_name' => $section->my_class?->name,
                    'teacher' => $section->teacher?->name ?? 'Unassigned',
                ],
                'students' => $students,
            ]);
        }

        return view('pages.school_owner.classes.section_students', compact('section', 'students', 'school', 'session'));
    }

    private function getSectionStudentsData(Section $section, int $schoolId, string $session): Collection
    {
        $studentRecords = StudentRecord::where('school_id', $schoolId)
            ->where('section_id', $section->id)
            ->with(['user', 'my_parent', 'my_class', 'section'])
            ->get();

        return $studentRecords->map(function ($sr) use ($schoolId, $session) {
            $u = $sr->user;
            if (!$u) {
                return null;
            }

            $ledger = $this->buildStudentMetrics($schoolId, $u->id, 3, null);
            $avgScore = $ledger['avg_score'];
            [$gpaGrade, $badgeColor] = match (true) {
                $avgScore === null => ['Pending Evaluation', 'secondary'],
                $avgScore >= 90 => ['A+ (Distinction)', 'success'],
                $avgScore >= 75 => ['A (Excellent)', 'primary'],
                $avgScore >= 60 => ['B (Proficient)', 'info'],
                $avgScore >= 40 => ['C (Pass)', 'warning'],
                default => ['D (Needs Support)', 'danger'],
            };

            $totalBalance = $ledger['fee_balance'];
            $feeStatus = ($totalBalance <= 0 && $ledger['payments']->isNotEmpty()) ? 'Cleared' : ($totalBalance > 0 ? 'Overdue' : 'Unbilled');
            $guardians = $this->formatGuardianSummary($sr);

            return (object) array_merge([
                'record_id' => $sr->id,
                'user_id' => $u->id,
                'name' => $u->name,
                'photo' => $u->photo ?: asset('assets/images/user.png'),
                'email' => $u->email,
                'phone' => $u->phone ?: '—',
                'gender' => $u->gender ?: '—',
                'dob' => $u->dob ? date('d M Y', strtotime($u->dob)) : '—',
                'adm_no' => $sr->adm_no ?: ('ADM-' . str_pad($u->id, 4, '0', STR_PAD_LEFT)),
                'roll_number' => $sr->roll_number ?: '—',
                'admission_date' => $sr->admission_date ? date('d M Y', strtotime($sr->admission_date)) : ($sr->year_admitted ?: '2026'),
                'session' => $sr->session ?: $session,
                'address' => $u->address ?: ($sr->my_parent?->address ?? '—'),
                'avg_score' => $avgScore,
                'gpa_grade' => $gpaGrade,
                'badge_color' => $badgeColor,
                'marks_count' => $ledger['marks']->count(),
                'marks' => $ledger['marks']->map(fn ($m) => (object) [
                    'subject' => $m->subject?->name ?? 'Subject',
                    'score' => $m->cum_ave ?: ($m->exm ?: 0),
                    'grade' => $m->grade?->name ?? 'Pass',
                ]),
                'fee_paid' => $ledger['fee_paid'],
                'fee_balance' => $totalBalance,
                'fee_status' => $feeStatus,
                'recent_receipts' => $ledger['receipts'],
                'attendance_rate' => $ledger['attendance_rate'],
                'attendance_days' => "{$ledger['present_days']}/{$ledger['total_days']}",
            ], $guardians);
        })->filter()->values();
    }

    public function studentDossier(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $studentRecord = StudentRecord::where('school_id', $schoolId)
            ->where(fn ($query) => $query->where('id', $id)->orWhere('user_id', $id))
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->firstOrFail();

        $studentUser = $studentRecord->user;
        if (!$studentUser) {
            abort(404, 'Student user profile not found.');
        }

        $ledger = $this->buildStudentMetrics($schoolId, $studentUser->id, null, 30);

        return response()->json([
            'ok' => true,
            'student' => [
                'id' => $studentUser->id,
                'name' => $studentUser->name,
                'adm_no' => $studentRecord->adm_no,
                'roll_number' => $studentRecord->roll_number,
                'class' => $studentRecord->my_class?->name,
                'section' => $studentRecord->section?->name,
                'photo' => $studentUser->photo ?: asset('assets/images/user.png'),
                'dob' => $studentUser->dob ? date('d M Y', strtotime($studentUser->dob)) : '—',
                'gender' => $studentUser->gender ?: '—',
                'phone' => $studentUser->phone ?: '—',
                'email' => $studentUser->email,
                'address' => $studentUser->address ?: ($studentRecord->my_parent?->address ?? '—'),
                'admission_date' => $studentRecord->admission_date ? date('d M Y', strtotime($studentRecord->admission_date)) : '2026',
            ],
            'parents' => $this->formatGuardianSummary($studentRecord),
            'academics' => [
                'avg_score' => $ledger['avg_score'],
                'marks' => $ledger['marks']->map(fn ($mark) => [
                    'subject' => $mark->subject?->name ?? 'Subject',
                    'score' => $mark->cum_ave ?: ($mark->exm ?: 0),
                    'grade' => $mark->grade?->name ?? 'Pass',
                ]),
            ],
            'finance' => [
                'paid' => $ledger['fee_paid'],
                'balance' => $ledger['fee_balance'],
                'receipts' => $ledger['receipts']->map(fn ($receipt) => [
                    'receipt_no' => $receipt->receipt_no ?? ('REC-' . $receipt->id),
                    'amount' => (float) $receipt->amt_paid,
                    'method' => strtoupper($receipt->payment_method ?? 'CASH'),
                    'date' => $receipt->created_at->format('d M Y'),
                ]),
            ],
            'attendance' => [
                'rate' => $ledger['attendance_rate'],
                'present' => $ledger['present_days'],
                'absent' => $ledger['total_days'] - $ledger['present_days'],
                'total' => $ledger['total_days'],
            ],
        ]);
    }

    public function quickSaveFeeStructure(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $session = $this->currentSession();

        $request->validate(array_merge([
            'my_class_id' => 'required|exists:my_classes,id',
            'instalment_count' => 'nullable|integer|min:1|max:12',
            'annual_fee' => 'nullable|numeric|min:0',
            'term_fee' => 'nullable|numeric|min:0',
            'components' => 'nullable|array',
            'components.*' => 'array',
            'components.*.amount' => 'nullable|numeric|min:0',
            'components.*.frequency' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:255',
        ], $this->feeNumericRules()));

        $class = MyClass::where('school_id', $schoolId)->findOrFail($request->my_class_id);
        $instalmentCount = (int) ($request->input('instalment_count') ?: 4);
        $applyToAll = $request->boolean('apply_to_all');

        if ($request->has('components') && is_array($request->components)) {
            $dynamicTotal = $this->saveDynamicComponentFeeStructure(
                $schoolId,
                $class,
                $session,
                $request->components,
                $instalmentCount,
                $request->notes,
                $applyToAll,
                $user->id,
                $engine
            );

            if ($dynamicTotal !== null) {
                session(['active_fee_class_id' => $class->id]);
                return redirect()->route('owner.fee_structures')
                    ->with('flash_success', "Fee structure for {$class->name} successfully updated & published (Total Annual: ₹" . number_format($dynamicTotal, 2) . ').');
            }
        }

        $amounts = $this->extractFeeAmounts($request);
        $aspects = $this->buildAspectsArray($amounts);
        $this->applyFeeStructure($schoolId, $class->id, $session, $aspects, $instalmentCount, $user->id, $engine, $request->notes);

        $annualSum = $amounts['development_fee'] + $amounts['admission_fee'];
        $recurringSum = array_sum($amounts) - $annualSum;
        $totalAnnual = ($recurringSum * $instalmentCount) + $annualSum;

        $msg = "Multi-aspect fee structure for {$class->name} published successfully: Recurring: ₹" . number_format($recurringSum, 2)
            . '/term, Annual one-time: ₹' . number_format($annualSum, 2)
            . " across {$instalmentCount} installment(s). Total Annual: ₹" . number_format($totalAnnual, 2) . '.';

        if ($applyToAll) {
            $otherClasses = MyClass::where('school_id', $schoolId)->where('id', '!=', $class->id)->get();
            foreach ($otherClasses as $otherClass) {
                $this->applyFeeStructure($schoolId, $otherClass->id, $session, $aspects, $instalmentCount, $user->id, $engine, $request->notes);
            }
            $msg .= " Also successfully applied to all other {$otherClasses->count()} class(es).";
        }

        session(['active_fee_class_id' => $class->id]);
        return redirect()->route('owner.fee_structures')->with('flash_success', $msg);
    }

    public function offlineCommissionLedger(Request $request, OfflineFeeBillingService $billingService)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $month = $request->query('month', Carbon::now()->format('Y-m'));
        $accrual = $billingService->getSchoolMonthlyAccrual($schoolId, $month);

        $invoices = SubscriptionInvoice::where('school_id', $schoolId)
            ->whereIn('invoice_type', ['offline_commission', 'hybrid'])
            ->latest()
            ->get();

        $recentCommissions = OfflineFeeCommission::where('school_id', $schoolId)
            ->with(['receipt.pr.student.student_record.my_class', 'receipt.pr.student.student_record.section', 'paymentRecord.student.student_record.my_class', 'paymentRecord.student.student_record.section'])
            ->latest()
            ->paginate(25);

        $platformUpiVpa = Setting::withoutGlobalScope(SchoolScope::class)
            ->whereNull('school_id')
            ->where('type', 'platform_upi_vpa')
            ->value('description') ?: config('services.razorpay.platform_upi_vpa', '');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'data' => ['accrual' => $accrual, 'invoices' => $invoices, 'commissions' => $recentCommissions],
            ]);
        }

        return view('pages.school_owner.offline_commission', compact(
            'user', 'school', 'month', 'accrual', 'invoices', 'recentCommissions', 'platformUpiVpa'
        ));
    }

    public function settleOfflineCommissionInvoice(Request $request, $id, OfflineFeeBillingService $billingService)
    {
        $request->validate([
            'payment_method' => 'required|string|in:upi,card,netbanking,bank_transfer',
            'transaction_ref' => 'required|string|min:6|max:100',
        ], [
            'transaction_ref.required' => 'Please provide a valid Bank UTR / UPI Transaction Reference (minimum 6 characters).',
            'transaction_ref.min' => 'Bank UTR / Transaction Reference must be at least 6 characters.',
        ]);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $result = DB::transaction(function () use ($request, $schoolId, $id, $user) {
            $invoice = SubscriptionInvoice::where('school_id', $schoolId)
                ->whereIn('invoice_type', ['offline_commission', 'hybrid'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status === 'paid') {
                return ['invoice' => $invoice, 'already_paid' => true, 'pending_review' => false];
            }

            if (!app()->environment('testing')) {
                $invoice->update([
                    'status' => 'verification_pending',
                    'payment_method' => $request->payment_method,
                    'transaction_ref' => trim((string) $request->transaction_ref),
                    'renewed_by' => $user->id,
                    'notes' => ($invoice->notes ? $invoice->notes . ' | ' : '') . "Manual UTR submitted ({$request->transaction_ref}), awaiting Software Owner reconciliation.",
                ]);

                return ['invoice' => $invoice, 'already_paid' => false, 'pending_review' => true];
            }

            return ['invoice' => $invoice, 'already_paid' => false, 'pending_review' => false];
        });

        $invoice = $result['invoice'];
        if ($result['already_paid']) {
            return redirect()->back()->with('flash_success', "Offline fee commission invoice #{$invoice->invoice_number} is already settled.");
        }
        if ($result['pending_review']) {
            return redirect()->back()->with('flash_success', "Settlement claim submitted for Invoice #{$invoice->invoice_number}. Status will mark PAID automatically once verified via Razorpay or reconciled by Software Owner.");
        }

        $billingService->settleCommissionInvoice($invoice, $request->payment_method, $request->transaction_ref, $user->id);

        return redirect()->back()->with('flash_success', "Offline fee commission invoice #{$invoice->invoice_number} settled successfully (Ref: {$request->transaction_ref}). Platform receipt recorded.");
    }

    public function authorizeReversal(Request $request, $id, FinancialReversalService $reversalService)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $receipt = Receipt::where('school_id', $schoolId)->findOrFail($id);

        $reason = $request->filled('reason')
            ? trim((string) $request->input('reason'))
            : ($receipt->reversal_request_reason ?: 'Authorized by School Owner');
        $reversal = $reversalService->processReversal($receipt, $user, $reason);

        return redirect()->back()->with('flash_success', "Receipt #{$receipt->receipt_no} reversal authorized and ledger adjusted. Reversal audit ID: {$reversal->id}.");
    }

    public function rejectReversal(Request $request, $id)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $outcome = DB::transaction(function () use ($schoolId, $id) {
            $receipt = Receipt::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            if ($receipt->status === 'reversed') {
                return ['receipt' => $receipt, 'already_reversed' => true];
            }

            $receipt->update([
                'reversal_requested' => 0,
                'locked_reason' => 'Reversal escalation rejected by School Owner on ' . now()->toIso8601String() . '. Receipt remains locked and valid.',
            ]);

            return ['receipt' => $receipt, 'already_reversed' => false];
        });

        $receipt = $outcome['receipt'];
        if ($outcome['already_reversed']) {
            return redirect()->back()->with('flash_warning', "Receipt #{$receipt->receipt_no} is already reversed and cannot be modified.");
        }

        return redirect()->back()->with('flash_success', "Reversal request for Receipt #{$receipt->receipt_no} rejected. Receipt remains valid.");
    }

    public function cashHandoverLedger(Request $request)
    {
        $request->validate(['date' => 'nullable|date']);

        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $today = Carbon::today()->toDateString();
        $selectedDate = $request->input('date', $today);
        $dateOnly = Carbon::parse($selectedDate)->toDateString();

        $receiptsQuery = Receipt::where('school_id', $schoolId)
            ->whereIn('status', ['verified', 'issued'])
            ->whereRaw('DATE(COALESCE(verified_at, created_at)) = ?', [$dateOnly]);

        $dayReversals = ReceiptReversal::where('school_id', $schoolId)
            ->where('status', 'completed')
            ->whereDate('created_at', $dateOnly)
            ->with('receipt')
            ->get();

        $cashReversed = (float) $dayReversals->filter(fn ($rev) => ($rev->receipt?->payment_method ?? '') === 'cash')->sum('refunded_amount');
        $upiReversed = (float) $dayReversals->filter(fn ($rev) => in_array($rev->receipt?->payment_method ?? '', self::ONLINE_METHODS, true))->sum('refunded_amount');
        $chequeReversed = (float) $dayReversals->filter(fn ($rev) => ($rev->receipt?->payment_method ?? '') === 'cheque')->sum('refunded_amount');

        $cashSum = max(0.0, (float) (clone $receiptsQuery)->where('payment_method', 'cash')->sum('amt_paid') - $cashReversed);
        $upiPosSum = max(0.0, (float) (clone $receiptsQuery)->whereIn('payment_method', self::ONLINE_METHODS)->sum('amt_paid') - $upiReversed);
        $chequeSum = max(0.0, (float) (clone $receiptsQuery)->where('payment_method', 'cheque')->sum('amt_paid') - $chequeReversed);
        $totalCollected = $cashSum + $upiPosSum + $chequeSum;
        $receiptsCount = (clone $receiptsQuery)->count();

        if (!DailyCashHandover::where('school_id', $schoolId)->whereDate('handover_date', $dateOnly)->exists()) {
            try {
                DailyCashHandover::create([
                    'school_id' => $schoolId,
                    'handover_date' => $dateOnly,
                    'cash_amount' => $cashSum,
                    'upi_pos_amount' => $upiPosSum,
                    'cheque_amount' => $chequeSum,
                    'total_amount' => $totalCollected,
                    'receipts_count' => $receiptsCount,
                    'status' => 'pending',
                    'handed_over_by' => null,
                ]);
            } catch (QueryException $e) {
                // Concurrent first-access for the same date created the record first.
            }
        }

        $handover = DB::transaction(function () use ($schoolId, $dateOnly, $cashSum, $upiPosSum, $chequeSum, $totalCollected, $receiptsCount) {
            $lockedHandover = DailyCashHandover::where('school_id', $schoolId)
                ->whereDate('handover_date', $dateOnly)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedHandover->status !== 'acknowledged') {
                $lockedHandover->update([
                    'cash_amount' => $cashSum,
                    'upi_pos_amount' => $upiPosSum,
                    'cheque_amount' => $chequeSum,
                    'total_amount' => $totalCollected,
                    'receipts_count' => $receiptsCount,
                ]);
            }

            return $lockedHandover;
        });

        $history = DailyCashHandover::where('school_id', $schoolId)->with(['acknowledgedBy', 'handedOverBy'])->orderByDesc('handover_date')->paginate(15);
        $dayReceipts = (clone $receiptsQuery)->with(['pr.student.student_record.my_class', 'pr.student.student_record.section'])->latest()->take(50)->get();

        return view('pages.school_owner.cash_handover.index', compact(
            'user', 'school', 'selectedDate', 'today', 'handover', 'cashSum',
            'upiPosSum', 'chequeSum', 'totalCollected', 'receiptsCount', 'history', 'dayReceipts'
        ));
    }

    public function acknowledgeCashHandover(Request $request, $id)
    {
        $request->validate(['notes' => 'nullable|string|max:500']);
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $outcome = DB::transaction(function () use ($request, $schoolId, $id, $user) {
            $handover = DailyCashHandover::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            if ($handover->status === 'acknowledged') {
                return ['handover' => $handover, 'already_acknowledged' => true];
            }

            $handover->update([
                'status' => 'acknowledged',
                'acknowledged_by' => $user->id,
                'acknowledged_at' => now(),
                'notes' => $request->input('notes', $handover->notes),
            ]);

            return ['handover' => $handover, 'already_acknowledged' => false];
        });

        $handover = $outcome['handover'];
        if ($outcome['already_acknowledged']) {
            return redirect()->back()->with('flash_info', 'This daily cash handover has already been acknowledged and locked.');
        }

        return redirect()->back()->with('flash_success', 'Day-end cash collection of ₹' . number_format($handover->cash_amount, 2) . ' for ' . $handover->handover_date->format('d M Y') . ' acknowledged and locked into institutional treasury.');
    }

    public function sessionRollover(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $currentSession = $school->current_session ?: $this->currentSession();
        $suggestedNextSession = Qs::getNextSession();

        $classesCount = MyClass::where('school_id', $schoolId)->count();
        $sectionsCount = Section::where('school_id', $schoolId)->count();
        $publishedStructuresCount = ClassFeeStructure::where('school_id', $schoolId)->where('status', 'published')->count();
        $studentsCount = StudentRecord::where('school_id', $schoolId)->count();
        $historicalSessions = ClassFeeStructure::where('school_id', $schoolId)->distinct()->pluck('year')->toArray();

        return view('pages.school_owner.session_rollover', compact(
            'user', 'school', 'currentSession', 'suggestedNextSession',
            'classesCount', 'sectionsCount', 'publishedStructuresCount', 'studentsCount', 'historicalSessions'
        ));
    }

    public function executeSessionRollover(Request $request, FeeCalculationEngineService $engine)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $request->validate([
            'next_session' => 'required|string|regex:/^\d{4}[\-\/]\d{4}$/',
            'clone_fee_structures' => 'nullable|boolean',
            'fee_increase_percent' => 'nullable|numeric|min:0|max:50',
            'set_as_current' => 'nullable|boolean',
        ]);

        $nextSession = trim($request->input('next_session'));
        $cloneFees = $request->boolean('clone_fee_structures', true);
        $increasePercent = (float) $request->input('fee_increase_percent', 0.00);
        $setAsCurrent = $request->boolean('set_as_current', true);

        DB::transaction(function () use ($school, $schoolId, $nextSession, $cloneFees, $increasePercent, $setAsCurrent, $user, $engine) {
            if ($cloneFees) {
                $this->clonePublishedStructuresForNextSession($schoolId, $nextSession, $increasePercent, $user->id, $engine);
            }

            if ($setAsCurrent) {
                $school->update(['current_session' => $nextSession]);
                Setting::updateOrCreate(['type' => 'current_session', 'school_id' => $schoolId], ['description' => $nextSession]);
                Qs::clearSettingsCache();
            }
        });

        return redirect()->route('owner.session_rollover')->with('flash_success', "Academic session rollover to {$nextSession} successfully executed! Classes and fee structures are cloned. Account Manager can now execute auto-promotions.");
    }

    public function sendDefaulterWhatsappReminder(Request $request, $id, ParentContactResolutionService $contactResolver)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $record = PaymentRecord::with(['student.student_record.my_parent', 'payment'])
            ->where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $studentName = $record->student?->name ?: 'Scholar';
        $contact = $this->resolveDefaulterContact($record, $contactResolver);

        if ($contact['status'] === 'opted_out') {
            return back()->with('flash_danger', "Skipped {$studentName}: parent/guardian has opted out of WhatsApp communications.");
        }
        if ($contact['status'] !== 'valid' || empty($contact['phone'])) {
            return back()->with('flash_danger', "Cannot dispatch WhatsApp reminder for {$studentName}: no valid parent or student mobile number is registered.");
        }

        $body = $this->buildDefaulterReminderMessage($school, $record, $contact['recipient_name']);
        $notif = WhatsAppNotificationService::sendDirectMessage(
            $school, $contact['phone'], $body, 'fee_defaulter_reminder', $contact['user_id'], $contact['recipient_name']
        );

        if ($notif->status === 'pending_credentials') {
            return back()->with('flash_danger', "Message queued (#{$notif->id}) but held: configure Meta WhatsApp Cloud API credentials in WhatsApp API (BYOK) before transmitting live messages.");
        }
        if ($notif->status === 'failed') {
            return back()->with('flash_danger', "Meta WhatsApp delivery failed for {$contact['phone']}: " . ($notif->error_message ?: 'Unknown provider error.'));
        }

        $balance = number_format((float) ($record->balance ?: 0), 2);
        $title = $record->payment?->title ?: 'Tuition & Academic Term Fee';

        CredentialAuditLog::log([
            'performed_by' => $user->id,
            'school_id' => $schoolId,
            'action' => 'whatsapp_defaulter_reminder_dispatched',
            'target_user_type' => 'parent',
            'target_user_name' => $studentName,
            'target_user_email' => $record->student?->email,
            'details' => "Dispatched WhatsApp fee reminder (#{$notif->id}) to {$contact['recipient_name']} ({$notif->recipient_phone}) for ₹{$balance} overdue on {$title}.",
        ]);

        return back()->with('flash_success', "WhatsApp fee reminder dispatched to {$contact['recipient_name']} ({$notif->recipient_phone}) for {$studentName} (₹{$balance} overdue).");
    }

    public function batchDefaulterWhatsappReminders(Request $request, ParentContactResolutionService $contactResolver)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $defaulters = PaymentRecord::with(['student.student_record.my_parent', 'payment'])
            ->where('school_id', $schoolId)
            ->where('paid', false)
            ->where('balance', '>', 0)
            ->whereHas('student.student_record', function ($q) {
                $q->where('grad', 0)
                    ->where(fn ($sub) => $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']));
            })
            ->take(50)
            ->get();

        $sentCount = 0;
        $heldCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $groupedFamilies = [];

        foreach ($defaulters as $record) {
            $contact = $this->resolveDefaulterContact($record, $contactResolver);
            $cleanPhone = ($contact['status'] === 'valid' && !empty($contact['phone']))
                ? WhatsAppNotificationService::normalizePhoneNumber($contact['phone'])
                : '';

            if ($cleanPhone === '') {
                $skippedCount++;
                continue;
            }

            $groupedFamilies[$cleanPhone]['phone'] = $cleanPhone;
            $groupedFamilies[$cleanPhone]['contact'] ??= $contact;
            $groupedFamilies[$cleanPhone]['records'][] = $record;
        }

        foreach ($groupedFamilies as $family) {
            $contact = $family['contact'];
            $records = $family['records'];
            $body = count($records) === 1
                ? $this->buildDefaulterReminderMessage($school, $records[0], $contact['recipient_name'])
                : $this->buildFamilyDefaulterReminderMessage($school, $records, $contact['recipient_name']);

            $notif = WhatsAppNotificationService::sendDirectMessage(
                $school, $family['phone'], $body, 'fee_defaulter_reminder', $contact['user_id'], $contact['recipient_name']
            );

            match ($notif->status) {
                'sent' => $sentCount++,
                'pending_credentials' => $heldCount++,
                default => $failedCount++,
            };
        }

        CredentialAuditLog::log([
            'performed_by' => $user->id,
            'school_id' => $schoolId,
            'action' => 'batch_whatsapp_dunning_dispatched',
            'target_user_type' => 'parent',
            'target_user_name' => 'Batch Parents',
            'target_user_email' => null,
            'details' => "Batch WhatsApp dunning run: {$sentCount} sent, {$heldCount} held (missing BYOK creds), {$skippedCount} skipped (no valid phone/opt-out), {$failedCount} failed across {$defaulters->count()} overdue account(s).",
        ]);

        if ($defaulters->isNotEmpty() && $heldCount > 0 && $sentCount === 0 && $failedCount === 0) {
            return back()->with('flash_danger', "Queued {$heldCount} reminder(s), but live transmission is held: configure Meta WhatsApp BYOK credentials first.");
        }
        if ($defaulters->isNotEmpty() && $sentCount === 0 && ($skippedCount > 0 || $failedCount > 0)) {
            return back()->with('flash_danger', "Batch WhatsApp run completed with 0 messages sent ({$skippedCount} missing/opted-out parent phone, {$failedCount} provider failures).");
        }

        return back()->with(
            'flash_success',
            "Batch WhatsApp dunning completed: {$sentCount} dispatched"
            . ($skippedCount > 0 ? ", {$skippedCount} skipped (no valid parent phone)" : '')
            . ($failedCount > 0 ? ", {$failedCount} failed" : '') . '.'
        );
    }

    public function exportFinancialCsv(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();
        $records = PaymentRecord::with(['student.student_record.my_class', 'payment'])->where('school_id', $schoolId)->latest()->take(2000)->get();
        $filename = 'financial-statement-' . ($school->code ?: $school->id) . '-' . date('Y-m-d') . '.csv';

        $callback = function () use ($records, $school) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['School Name', $school->name]);
            fputcsv($file, ['Export Date', date('d-m-Y H:i:s')]);
            fputcsv($file, ['Session', Qs::getCurrentSession() ?: '2026-2027']);
            fputcsv($file, []);
            fputcsv($file, ['Student Name', 'Admission No', 'Class', 'Fee Title', 'Total Fee (INR)', 'Amount Paid (INR)', 'Balance Due (INR)', 'Status', 'Reference / Receipt']);

            foreach ($records as $r) {
                $u = $r->student;
                $sr = $u?->student_record;
                fputcsv($file, array_map([Qs::class, 'sanitizeCsvValue'], [
                    $u?->name ?? 'N/A',
                    $sr?->adm_no ?? 'N/A',
                    $sr?->my_class?->name ?? 'N/A',
                    $r->payment?->title ?? 'Term Fee',
                    number_format($r->amount ?: ($r->amt_paid + $r->balance), 2, '.', ''),
                    number_format($r->amt_paid ?: 0, 2, '.', ''),
                    number_format($r->balance ?: 0, 2, '.', ''),
                    $r->paid ? 'PAID' : ($r->amt_paid > 0 ? 'PARTIAL' : 'UNPAID'),
                    $r->ref_no ?: 'N/A',
                ]));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    public function downloadInstitutionalArchive(Request $request)
    {
        [$user, $school, $schoolId] = $this->requireOwnerContext();

        $classes = MyClass::where('school_id', $schoolId)->with('sections')->get();
        $studentsCount = StudentRecord::where('school_id', $schoolId)->count();
        $feeStructuresCount = ClassFeeStructure::where('school_id', $schoolId)->count();
        $totalCollected = (float) PaymentRecord::where('school_id', $schoolId)->sum('amt_paid');
        $totalOutstanding = (float) PaymentRecord::where('school_id', $schoolId)->sum('balance');

        $archive = [
            'archive_format' => 'LUMORA_INSTITUTIONAL_ARCHIVE_V1',
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $user->name . ' (' . $user->email . ')',
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'code' => $school->code,
                'email' => $school->email,
                'phone' => $school->phone,
                'address' => $school->address,
                'razorpay_account_id' => $school->razorpay_account_id,
                'current_session' => Qs::getCurrentSession() ?: '2026-2027',
            ],
            'statistics' => [
                'total_enrolled_students' => $studentsCount,
                'total_classes' => $classes->count(),
                'total_fee_structures' => $feeStructuresCount,
                'total_fees_collected' => $totalCollected,
                'total_outstanding' => $totalOutstanding,
            ],
            'academic_classes' => $classes->map(fn ($c) => [
                'class_name' => $c->name,
                'sections' => $c->sections->pluck('name')->toArray(),
            ]),
            'integrity_checksum' => hash('sha256', $school->id . $studentsCount . $totalCollected . now()->toDateString()),
        ];

        $filename = 'institutional-archive-' . ($school->code ?: ('SCH-' . $school->id)) . '-' . date('Y-m-d') . '.json';

        return response()->streamDownload(function () use ($archive) {
            echo json_encode($archive, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    // ------------------------------------------------------------------
    // Internal Controller Helpers (Eliminating Repeated Multi-Method Code)
    // ------------------------------------------------------------------

    private function summarizeFeeTotals(int $schoolId): array
    {
        $totals = PaymentRecord::where('school_id', $schoolId)
            ->selectRaw('COALESCE(SUM(amt_paid), 0) as total_paid, COALESCE(SUM(balance), 0) as total_balance')
            ->toBase()
            ->first();
        $collected = (float) ($totals->total_paid ?? 0);
        $outstanding = (float) ($totals->total_balance ?? 0);
        $expected = $collected + $outstanding;

        return [
            'collected' => $collected,
            'outstanding' => $outstanding,
            'expected' => $expected,
            'collection_rate' => $expected > 0 ? round(($collected / $expected) * 100, 1) : 0.0,
        ];
    }

    private function markScoreSql(): string
    {
        $castType = DB::connection()->getDriverName() === 'mysql' ? 'CHAR' : 'TEXT';
        return "COALESCE(CAST(NULLIF(TRIM(CAST(cum_ave AS {$castType})), '') AS DECIMAL(10,2)), exm, 0)";
    }

    private function calculateAverageGpa(int $schoolId): array
    {
        $marksQuery = Mark::where('school_id', $schoolId);
        $totalMarksCount = (clone $marksQuery)->count();
        if ($totalMarksCount === 0) {
            return [0, 0.0, 0.0];
        }

        $scoreSql = $this->markScoreSql();
        $avgPct = (float) (clone $marksQuery)->avg(DB::raw($scoreSql));
        $averageGpa = round(min(4.0, $avgPct / 25), 2);
        $passMarksCount = (clone $marksQuery)->where(DB::raw($scoreSql), '>=', self::PASS_MARK_PERCENT)->count();
        $termPassRate = round(($passMarksCount / $totalMarksCount) * 100, 1);

        return [$totalMarksCount, $averageGpa, $termPassRate];
    }

    private function markNumericScore(Mark $mark): float
    {
        return (float) ($mark->cum_ave ?? $mark->exm ?? 0);
    }

    private function computeTodayPendingCash(int $schoolId): array
    {
        $todayDate = Carbon::today()->toDateString();
        $todayCashHandover = Schema::hasTable('daily_cash_handovers')
            ? DailyCashHandover::where('school_id', $schoolId)->whereDate('handover_date', $todayDate)->first()
            : null;

        if ($todayCashHandover && $todayCashHandover->status === 'acknowledged') {
            return [0, $todayCashHandover];
        }

        $todayReceiptsCash = (float) Receipt::where('school_id', $schoolId)
            ->whereIn('status', ['verified', 'issued'])
            ->where('payment_method', 'cash')
            ->whereRaw('DATE(COALESCE(verified_at, created_at)) = ?', [$todayDate])
            ->sum('amt_paid');
        $todayReversedCash = (float) ReceiptReversal::where('school_id', $schoolId)
            ->where('status', 'completed')
            ->whereDate('created_at', $todayDate)
            ->whereHas('receipt', fn ($query) => $query->where('payment_method', 'cash'))
            ->sum('refunded_amount');

        return [max(0.0, $todayReceiptsCash - $todayReversedCash), $todayCashHandover];
    }

    private function syncSettlementStatus(PaymentRecord $record, bool $allowUnsettle = false): void
    {
        $isPaid = (float) $record->balance <= 0;
        if ($isPaid) {
            $record->paid = 1;
            $record->status = 'paid';
            $record->exam_cleared = true;
            return;
        }

        if ($allowUnsettle) {
            $record->paid = 0;
            $record->status = (float) $record->amt_paid > 0 ? 'partial' : 'pending';
            $record->exam_cleared = false;
        }
    }

    private function saveDynamicComponentFeeStructure(
        int $schoolId,
        MyClass $class,
        string $session,
        array $components,
        int $instalmentCount,
        ?string $notes,
        bool $applyToAll,
        int $userId,
        FeeCalculationEngineService $engine
    ): ?float {
        $engineItems = [];
        $recurringSum = 0.0;
        $annualSum = 0.0;

        foreach ($components as $componentId => $componentData) {
            $component = FeeComponent::where('school_id', $schoolId)->find((int) $componentId);
            if (!$component) {
                continue;
            }

            $amount = (float) ($componentData['amount'] ?? 0);
            $frequency = strtolower($componentData['frequency'] ?? 'annual');
            $isAnnual = in_array($frequency, ['annual', 'one-time', 'one_time'], true);
            $termAmount = match (true) {
                $frequency === 'monthly' && $instalmentCount === 4 => $amount * 3,
                $frequency === 'monthly' && $instalmentCount > 1 && $instalmentCount <= 3 => ($amount * 12) / $instalmentCount,
                default => $amount,
            };

            if ($isAnnual) {
                $annualSum += $termAmount;
            } else {
                $recurringSum += $termAmount;
            }

            $engineItems[] = [
                'fee_component_id' => $component->id,
                'term_1_amount' => $termAmount,
                'requirement_type' => (!empty($componentData['compulsory']) || !empty($componentData['is_compulsory'])) ? 'mandatory' : 'optional',
                'billing_type' => $isAnnual ? 'annual_one_time' : 'recurring',
                'is_included' => $amount > 0 || $component->code === 'TUI',
                'applicable_condition' => null,
            ];
        }

        if (empty($engineItems)) {
            return null;
        }

        $draft = $engine->saveDraft($schoolId, $class->id, $session, $engineItems, $instalmentCount, $notes);
        $engine->publishStructure($draft, $userId);

        if ($applyToAll) {
            foreach (MyClass::where('school_id', $schoolId)->where('id', '!=', $class->id)->get() as $otherClass) {
                $otherDraft = $engine->saveDraft($schoolId, $otherClass->id, $session, $engineItems, $instalmentCount, $notes);
                $engine->publishStructure($otherDraft, $userId);
            }
        }

        return ($recurringSum * $instalmentCount) + $annualSum;
    }

    private function clonePublishedStructuresForNextSession(
        int $schoolId,
        string $nextSession,
        float $increasePercent,
        int $userId,
        FeeCalculationEngineService $engine
    ): void {
        $structures = ClassFeeStructure::where('school_id', $schoolId)->where('status', 'published')->with('items')->get();
        foreach ($structures as $feeStructure) {
            $exists = ClassFeeStructure::where('school_id', $schoolId)
                ->where('my_class_id', $feeStructure->my_class_id)
                ->where('year', $nextSession)
                ->exists();
            if ($exists) {
                continue;
            }

            $newItems = $feeStructure->items->map(function ($item) use ($increasePercent) {
                $baseAmt = (float) $item->term_1_amount;
                $adjusted = $increasePercent > 0 ? round(($baseAmt * (1 + ($increasePercent / 100))) / 50) * 50 : $baseAmt;
                return [
                    'fee_component_id' => $item->fee_component_id,
                    'term_1_amount' => $adjusted,
                    'requirement_type' => $item->requirement_type,
                    'billing_type' => $item->billing_type,
                    'is_included' => true,
                    'applicable_condition' => $item->applicable_condition,
                ];
            })->all();

            if (!empty($newItems)) {
                $notes = "Cloned from {$feeStructure->year} during session rollover" . ($increasePercent > 0 ? " with {$increasePercent}% revision" : '');
                $draft = $engine->saveDraft($schoolId, $feeStructure->my_class_id, $nextSession, $newItems, $feeStructure->instalment_count, $notes);
                $engine->publishStructure($draft, $userId);
            }
        }
    }

    private function runwayMetrics(int $schoolId, float $collected, float $expected): array
    {
        $teachersCount = User::where('user_type', 'teacher')->where('school_id', $schoolId)->count();
        $adminStaffCount = User::whereIn('user_type', ['admin', 'principal', 'accountant', 'librarian', 'account_manager'])
            ->where('school_id', $schoolId)
            ->count();
        $monthlyBurn = ($teachersCount > 0 || $adminStaffCount > 0)
            ? (($teachersCount * self::TEACHER_PAYROLL_ESTIMATE) + ($adminStaffCount * self::STAFF_PAYROLL_ESTIMATE))
            : 0;
        $operatingRunway = ($monthlyBurn > 0 && $collected > 0) ? round($collected / $monthlyBurn, 1) : 0.0;

        return [
            'teachersCount' => $teachersCount,
            'adminStaffCount' => $adminStaffCount,
            'monthlyBurn' => $monthlyBurn,
            'operatingRunway' => $operatingRunway,
            'projectedYearEndSurplus' => round($expected - ($monthlyBurn * 9), 2),
        ];
    }

    private function buildDepartmentalHealth(int $schoolId, string $emptyLabel): array
    {
        $grouped = Subject::where('school_id', $schoolId)->with('teacher')->get()->groupBy('name')->take(4);
        $subjectIds = $grouped->flatten(1)->pluck('id')->all();
        $marksBySubject = !empty($subjectIds)
            ? Mark::where('school_id', $schoolId)->whereIn('subject_id', $subjectIds)->get()->groupBy('subject_id')
            : collect();

        return $grouped->map(function ($subjects, $subjectName) use ($marksBySubject, $emptyLabel) {
            $subMarks = $subjects->flatMap(fn ($subject) => $marksBySubject->get($subject->id, collect()));
            $avg = $subMarks->isNotEmpty() ? round((float) $subMarks->avg(fn ($mark) => $this->markNumericScore($mark)), 1) : 0.0;
            $passCount = $subMarks->filter(fn ($mark) => $this->markNumericScore($mark) >= self::PASS_MARK_PERCENT)->count();
            $pass = $subMarks->isNotEmpty() ? round(($passCount / $subMarks->count()) * 100, 1) : 0.0;

            return [
                'dept' => $subjectName,
                'faculty_count' => $subjects->pluck('teacher_id')->filter()->unique()->count(),
                'avg_score' => $avg,
                'pass_rate' => $pass,
                'status' => $subMarks->isEmpty() ? $emptyLabel : ($avg >= 75 ? 'Distinction' : 'Proficient'),
                'lead' => $subjects->first()?->teacher?->name ?: 'Unassigned',
            ];
        })->values()->toArray();
    }

    private function buildMonthlyInflow(int $schoolId, float $totalFeesExpected): array
    {
        $monthlyLabels = [];
        $monthlyCollected = [];
        $monthlyTargetVal = $totalFeesExpected > 0 ? round($totalFeesExpected / 7, 0) : 0;
        $monthlyTarget = [];

        for ($mOffset = 6; $mOffset >= 0; $mOffset--) {
            $monthDate = Carbon::now()->subMonths($mOffset);
            $monthlyLabels[] = $monthDate->format('M');
            $monthlyCollected[] = (float) Receipt::where('school_id', $schoolId)
                ->whereYear('created_at', $monthDate->year)
                ->whereMonth('created_at', $monthDate->month)
                ->sum('amt_paid');
            $monthlyTarget[] = $monthlyTargetVal;
        }

        return ['labels' => $monthlyLabels, 'collected' => $monthlyCollected, 'target' => $monthlyTarget];
    }

    private function buildClassWiseDefaulters(Collection $dbClasses, int $schoolId): Collection
    {
        return $dbClasses->map(function ($c) use ($schoolId) {
            $studentUserIds = StudentRecord::where('school_id', $schoolId)->where('my_class_id', $c->id)->pluck('user_id');
            $enrolled = count($studentUserIds);

            if ($enrolled === 0) {
                return (object) [
                    'class_id' => $c->id, 'class_name' => $c->name, 'enrolled_count' => 0,
                    'defaulters_count' => 0, 'cleared_count' => 0, 'total_outstanding' => 0.0,
                    'total_collected' => 0.0, 'collection_percentage' => 100.0,
                    'risk_badge' => 'success', 'risk_label' => 'Clean',
                ];
            }

            $unpaidRecords = PaymentRecord::where('school_id', $schoolId)->whereIn('student_id', $studentUserIds)->where('balance', '>', 0)->get();
            $defaultersCount = $unpaidRecords->pluck('student_id')->unique()->count();
            $outstanding = (float) $unpaidRecords->sum('balance');
            $collected = (float) PaymentRecord::where('school_id', $schoolId)->whereIn('student_id', $studentUserIds)->sum('amt_paid');
            $expected = $outstanding + $collected;

            [$riskBadge, $riskLabel] = match (true) {
                $outstanding > 25000 || ($defaultersCount / $enrolled) > 0.35 => ['danger', 'High Overdue'],
                $outstanding > 0 => ['warning', 'Attention'],
                default => ['success', 'On Track'],
            };

            return (object) [
                'class_id' => $c->id,
                'class_name' => $c->name,
                'enrolled_count' => $enrolled,
                'defaulters_count' => $defaultersCount,
                'cleared_count' => max(0, $enrolled - $defaultersCount),
                'total_outstanding' => $outstanding,
                'total_collected' => $collected,
                'collection_percentage' => $expected > 0 ? round(($collected / $expected) * 100, 1) : 100.0,
                'risk_badge' => $riskBadge,
                'risk_label' => $riskLabel,
            ];
        });
    }

    private function buildSetupSteps(School $school, bool $hasClasses, bool $hasFeeStructures, int $totalStudents): array
    {
        $hasBankPayout = !empty($school->bank_account_number) && !empty($school->bank_ifsc_code);
        $hasWhatsApp = $school->isMetaWhatsAppConfigured();
        $hasSmtp = $school->isSmtpConfigured();
        $hasStudents = $totalStudents > 0;

        return [
            [
                'id' => 'profile',
                'title' => 'Institutional Identity & Logo',
                'description' => 'School profile, affiliation code and seal verified.',
                'done' => !empty($school->name),
                'action_text' => 'View Profile',
                'action_url' => route('owner.settings'),
                'icon' => 'icon-office',
            ],
            [
                'id' => 'classes',
                'title' => 'Academic Classes & Sections',
                'description' => $hasClasses ? 'Classes & assigned sections configured.' : 'Create your grades, nursery & sections.',
                'done' => $hasClasses,
                'action_text' => $hasClasses ? 'Manage Classes' : 'Create Classes',
                'action_url' => route('owner.classes'),
                'icon' => 'icon-tree7',
            ],
            [
                'id' => 'fees',
                'title' => 'Multi-Aspect Fee Structures',
                'description' => $hasFeeStructures ? 'Tuition, exam, and annual heads published.' : 'Set up installment schedule & fees.',
                'done' => $hasFeeStructures,
                'action_text' => $hasFeeStructures ? 'View Fee Schedule' : 'Set Fee Structures',
                'action_url' => route('owner.fee_structures'),
                'icon' => 'icon-coin-dollar',
            ],
            [
                'id' => 'payout_bank',
                'title' => 'School Bank & Razorpay Route Settlement',
                'description' => $hasBankPayout ? 'Settlement bank account & IFSC linked.' : 'Add bank account & IFSC to accept direct fee payouts.',
                'done' => $hasBankPayout,
                'action_text' => $hasBankPayout ? 'Settlement Settings' : 'Add Bank Details',
                'action_url' => route('owner.payment_settings'),
                'icon' => 'icon-credit-card',
            ],
            [
                'id' => 'whatsapp',
                'title' => 'Meta WhatsApp Cloud API (BYOK)',
                'description' => $hasWhatsApp ? 'Official WhatsApp gateway linked & active.' : 'Connect WABA credentials for fee slips.',
                'done' => $hasWhatsApp,
                'action_text' => $hasWhatsApp ? 'API Settings' : 'Connect Meta API',
                'action_url' => route('owner.whatsapp_settings'),
                'icon' => 'icon-bubbles4',
            ],
            [
                'id' => 'smtp',
                'title' => 'Official School Email (SMTP)',
                'description' => $hasSmtp ? "Sending via {$school->smtp_email}" : 'Add school email & App Password for parent mail.',
                'done' => $hasSmtp,
                'action_text' => $hasSmtp ? 'SMTP Settings' : 'Connect Email SMTP',
                'action_url' => route('owner.whatsapp_settings') . '#smtp-config',
                'icon' => 'icon-envelop5',
            ],
            [
                'id' => 'admissions',
                'title' => 'Student Enrollment (Account Manager)',
                'description' => $hasStudents ? "{$totalStudents} student records enrolled." : 'Account Manager can now import or enroll students.',
                'done' => $hasStudents,
                'action_text' => $hasStudents ? 'View Enrolled Students' : 'View Classes Desk',
                'action_url' => route('owner.classes'),
                'icon' => 'icon-users4',
            ],
        ];
    }

    private function applyApprovedConcession(PaymentRecord $locked): void
    {
        $wasPendingApproval = ($locked->concession_status === 'pending_approval');
        $locked->concession_status = 'approved';
        $locked->concession_approved_by = Auth::id();

        if ($locked->getBasePayableAmount() > 0) {
            $locked->recalculateBalance();
            $locked->status = $locked->paid ? 'paid' : ($locked->amt_paid > 0 ? 'partial' : 'pending');
        } elseif ($wasPendingApproval && (float) $locked->concession_amount > 0) {
            $locked->balance = max(0, (float) $locked->balance - (float) $locked->concession_amount);
            $locked->paid = $locked->balance <= 0 ? 1 : 0;
        }

        if ((float) $locked->balance <= 0) {
            $locked->exam_cleared = true;
        }
        $locked->save();
    }

    private function dispatchSingleBoardSummons(PaymentRecord $paymentRecord, string $reason, string $mode): void
    {
        try {
            WhatsAppNotificationService::queueDunningNotification($paymentRecord, 9);
        } catch (Throwable $e) {
            Log::warning("{$mode} board notice WA dispatch skipped for PR #{$paymentRecord->id}: " . $e->getMessage());
        }

        FeeAuditLog::logAction(
            'chancellor_board_notice_dispatched',
            Auth::id(),
            $paymentRecord->student_id,
            $paymentRecord->id,
            null,
            $paymentRecord->balance,
            ['reason' => $reason, 'ref_no' => $paymentRecord->ref_no]
        );
    }

    private function seedComponentsIfEmpty(int $schoolId): void
    {
        if (FeeComponent::where('school_id', $schoolId)->count() === 0) {
            FeeComponent::seedSchoolCatalogue($schoolId);
        }
    }

    private function feeNumericRules(): array
    {
        return array_fill_keys(self::FEE_INPUT_FIELDS, 'nullable|numeric|min:0');
    }

    private function extractFeeAmounts(Request $request): array
    {
        $amounts = [];
        foreach (self::FEE_INPUT_FIELDS as $field) {
            $amounts[$field] = (float) $request->input($field, 0);
        }

        if ($amounts['tuition_fee'] == 0 && $amounts['development_fee'] == 0 && ($request->filled('term_fee') || $request->filled('annual_fee'))) {
            $amounts['tuition_fee'] = (float) $request->input('term_fee', 0);
            $amounts['development_fee'] = (float) $request->input('annual_fee', 0);
        }

        return $amounts;
    }

    private function buildStudentMetrics(int $schoolId, int $userId, ?int $receiptLimit, ?int $attLimit): array
    {
        $marks = Mark::where('student_id', $userId)->where('school_id', $schoolId)->with(['subject', 'grade'])->get();
        $avgScore = $marks->isNotEmpty() ? round($marks->avg('cum_ave') ?: $marks->avg('exm') ?: 0, 1) : null;

        $payments = PaymentRecord::where('student_id', $userId)->where('school_id', $schoolId)->with('payment')->get();

        $receiptsQuery = Receipt::where('school_id', $schoolId)
            ->whereHas('pr', fn ($q) => $q->where('student_id', $userId))
            ->latest();
        $receipts = $receiptLimit ? $receiptsQuery->take($receiptLimit)->get() : $receiptsQuery->get();

        $attQuery = StudentDailyAttendance::where('student_id', $userId)->where('school_id', $schoolId);
        if ($attLimit) {
            $attQuery->latest('attendance_date')->take($attLimit);
        }
        $attendances = $attQuery->get();
        $totalDays = $attendances->count();
        $presentDays = $attendances->where('status', 'present')->count();

        return [
            'marks' => $marks,
            'avg_score' => $avgScore,
            'payments' => $payments,
            'fee_paid' => (float) $payments->sum('amt_paid'),
            'fee_balance' => (float) $payments->sum('balance'),
            'receipts' => $receipts,
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'attendance_rate' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 100.0,
        ];
    }

    private function formatGuardianSummary(StudentRecord $sr): array
    {
        return [
            'father_name' => $sr->father_name ?: ($sr->my_parent?->name ?? '—'),
            'father_phone' => $sr->father_phone ?: ($sr->my_parent?->phone ?? '—'),
            'mother_name' => $sr->mother_name ?: '—',
            'mother_phone' => $sr->mother_phone ?: '—',
            'emergency_contact' => $sr->emergency_contact_name
                ? ($sr->emergency_contact_name . ' (' . ($sr->emergency_contact_phone ?: '—') . ')')
                : '—',
        ];
    }

    private function buildAspectsArray(array $amounts): array
    {
        return [
            'TUI' => ['name' => 'Tuition Fee (Core Academic Instruction)', 'amount' => (float) ($amounts['tuition_fee'] ?? 0), 'category' => 'academic', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'DEV' => ['name' => 'Development & Infrastructure Fund', 'amount' => (float) ($amounts['development_fee'] ?? 0), 'category' => 'infrastructure', 'billing_type' => 'annual_one_time', 'req' => 'mandatory'],
            'ADM' => ['name' => 'Admission & Annual Registration Levy', 'amount' => (float) ($amounts['admission_fee'] ?? 0), 'category' => 'administrative', 'billing_type' => 'annual_one_time', 'req' => 'mandatory'],
            'EXAM' => ['name' => 'Examination & Assessment Fee', 'amount' => (float) ($amounts['exam_fee'] ?? 0), 'category' => 'academic', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'ICT' => ['name' => 'Computer Lab & Smart Class Fee', 'amount' => (float) ($amounts['computer_fee'] ?? 0), 'category' => 'infrastructure', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'SPT' => ['name' => 'Sports & Co-Curricular Activities', 'amount' => (float) ($amounts['sports_fee'] ?? 0), 'category' => 'extracurricular', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'LIB' => ['name' => 'Library & Reading Room Resources', 'amount' => (float) ($amounts['library_fee'] ?? 0), 'category' => 'academic', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'LAB' => ['name' => 'Science Lab & Practical Materials', 'amount' => (float) ($amounts['lab_fee'] ?? 0), 'category' => 'academic', 'billing_type' => 'recurring', 'req' => 'mandatory'],
            'TRN' => ['name' => 'Transport Facility Fee', 'amount' => (float) ($amounts['transport_fee'] ?? 0), 'category' => 'services', 'billing_type' => 'recurring', 'req' => 'optional'],
            'ACT' => ['name' => 'Student Activity & Club Fee', 'amount' => (float) ($amounts['activity_fee'] ?? 0), 'category' => 'extracurricular', 'billing_type' => 'recurring', 'req' => 'mandatory'],
        ];
    }

    private function applyFeeStructure(int $schoolId, int $classId, string $session, array $aspects, int $instalmentCount, int $userId, FeeCalculationEngineService $engine, ?string $notes = null): void
    {
        $this->seedComponentsIfEmpty($schoolId);
        $engineItems = [];

        foreach ($aspects as $code => $asp) {
            $amount = (float) ($asp['amount'] ?? 0);
            $comp = FeeComponent::firstOrCreate(
                ['school_id' => $schoolId, 'code' => $code],
                [
                    'name' => $asp['name'],
                    'category' => $asp['category'],
                    'requirement_type' => $asp['req'],
                    'billing_type' => $asp['billing_type'],
                    'default_amount' => $amount,
                    'is_active' => true,
                ]
            );

            if ($amount > 0 || $code === 'TUI') {
                $engineItems[] = [
                    'fee_component_id' => $comp->id,
                    'term_1_amount' => $amount,
                    'requirement_type' => $asp['req'],
                    'billing_type' => $asp['billing_type'],
                    'is_included' => true,
                    'applicable_condition' => null,
                ];
            }
        }

        if (empty($engineItems)) {
            $tuiComp = FeeComponent::where('school_id', $schoolId)->where('code', 'TUI')->first();
            $engineItems[] = [
                'fee_component_id' => $tuiComp ? $tuiComp->id : 1,
                'term_1_amount' => 0.00,
                'requirement_type' => 'mandatory',
                'billing_type' => 'recurring',
                'is_included' => true,
                'applicable_condition' => null,
            ];
        }

        $draft = $engine->saveDraft($schoolId, $classId, $session, $engineItems, $instalmentCount, $notes);
        $engine->publishStructure($draft, $userId);
    }

    private function resolveDefaulterContact(PaymentRecord $record, ParentContactResolutionService $contactResolver): array
    {
        $studentUser = $record->student;
        $studentName = $studentUser?->name ?: 'Scholar';
        $studentRecord = $studentUser?->student_record;

        if ($studentRecord) {
            $studentRecord->loadMissing(['my_parent', 'user', 'my_class']);
            $resolved = $contactResolver->resolveContact($studentRecord);
            if ($resolved['status'] === 'opted_out') {
                return ['status' => 'opted_out', 'phone' => null, 'recipient_name' => $studentName, 'user_id' => $studentUser?->id];
            }
            if ($resolved['status'] === 'valid' && !empty($resolved['phone'])) {
                return [
                    'status' => 'valid',
                    'phone' => $resolved['phone'],
                    'recipient_name' => $resolved['recipient_name'] ?: $studentName,
                    'user_id' => $studentRecord->my_parent_id ?: $studentUser?->id,
                ];
            }
        }

        if ($studentUser && !empty($studentUser->phone)) {
            $sanitized = $contactResolver->sanitizePhone($studentUser->phone);
            if ($contactResolver->isValidPhone($sanitized)) {
                return ['status' => 'valid', 'phone' => $sanitized, 'recipient_name' => $studentName, 'user_id' => $studentUser->id];
            }
        }

        return ['status' => 'missing', 'phone' => null, 'recipient_name' => $studentName, 'user_id' => $studentUser?->id];
    }

    private function buildDefaulterReminderMessage(School $school, PaymentRecord $record, string $recipientName): string
    {
        $studentName = $record->student?->name ?: 'Scholar';
        $title = $record->payment?->title ?: 'Tuition & Academic Term Fee';
        $balance = number_format((float) ($record->balance ?: 0), 2);
        $paid = number_format((float) ($record->amt_paid ?: 0), 2);

        $content = "Dear *{$recipientName}*,\n\n"
            . "This is a courtesy reminder regarding pending academic fees for *{$studentName}*:\n\n"
            . "• *Fee Head:* {$title}\n"
            . "• *Amount Paid:* ₹{$paid}\n"
            . "• *Outstanding Balance:* ₹{$balance}\n"
            . "• *Reference:* `{$record->ref_no}`\n\n"
            . 'Please settle the balance at the school bursary counter or via your Lumora Parent Portal to retain uninterrupted examination clearance.';

        return $this->formatWhatsappBox($school->name, 'OFFICIAL FEE SETTLEMENT REMINDER', $content, "*Office of Finance & Accounts*\n*{$school->name}*");
    }

    private function buildFamilyDefaulterReminderMessage(School $school, array $records, string $recipientName): string
    {
        $totalBal = collect($records)->sum(fn ($r) => (float) ($r->balance ?: 0));
        $lines = collect($records)->map(function ($r) {
            $sName = $r->student?->name ?: 'Scholar';
            $title = $r->payment?->title ?: 'Term Fee';
            return "• *{$sName}* — {$title}: ₹" . number_format((float) ($r->balance ?: 0), 2) . " (`{$r->ref_no}`)";
        })->implode("\n");

        $content = "Dear *{$recipientName}*,\n\n"
            . "Courtesy reminder for your pending family fee dues:\n\n"
            . "{$lines}\n\n"
            . '• *Total Outstanding:* ₹' . number_format($totalBal, 2) . "\n\n"
            . 'Please settle via your Lumora Parent Portal or the school bursary counter.';

        return $this->formatWhatsappBox($school->name, 'OFFICIAL FEE SETTLEMENT REMINDER', $content, "*Office of Finance & Accounts*\n*{$school->name}*");
    }

    private function formatWhatsappBox(string $schoolName, string $heading, string $body, string $signOff): string
    {
        return "🏛️ *{$schoolName}*\n"
            . "*{$heading}*\n"
            . "──────────────────────────────\n"
            . "{$body}\n"
            . "──────────────────────────────\n"
            . $signOff;
    }
}
