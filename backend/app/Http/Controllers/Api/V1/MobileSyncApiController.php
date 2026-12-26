<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BookRequest;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\ParentTeacherMessage;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Services\RealtimeSyncService;
use App\Services\StudentMarksheetDataService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class MobileSyncApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api,web')->only('sync');
    }

    /**
     * Mobile APK/IPA & Client Sync Status
     * Returns server state, connection status, and real-time sync telemetry.
     */
    public function status(): JsonResponse
    {
        $dbConnected = true;
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $dbConnected = false;
        }

        $rt = RealtimeSyncService::clientConfig(null, 'mobile');

        return response()->json([
            'ok'                 => true,
            'system'             => config('app.name', 'CampusHub'),
            'api_version'        => 'v1',
            'database_connected' => $dbConnected,
            'server_timestamp'   => now()->toIso8601String(),
            'sync_architecture'  => [
                'model'                 => 'Single Source of Truth (Decoupled Backend API + Reverb WebSocket)',
                'web_and_mobile_parity' => 'Instantaneous (<100ms WebSocket + Delta Catch-Up)',
                'realtime_enabled'      => $rt['enabled'],
                'broadcast_driver'      => $rt['driver'],
            ],
            'endpoints'          => [
                'status'          => '/api/v1/mobile/status',
                'sync_feed'       => '/api/v1/mobile/sync',
                'realtime_config' => '/api/v1/realtime/config',
                'broadcast_auth'  => '/api/v1/broadcasting/auth',
                'push_token'      => '/api/v1/devices/push-token',
                'auth_login'      => '/api/v1/auth/login',
                'catalog'         => '/api/v1/subscriptions/catalog',
            ],
        ]);
    }

    /**
     * WebSocket connection details and authorized private channels for the authenticated device.
     */
    public function realtimeConfig(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'ok'       => true,
            'realtime' => RealtimeSyncService::clientConfig($user, 'mobile'),
        ]);
    }

    /**
     * Stateless Bearer-authenticated WebSocket channel authorization endpoint for Android/iOS.
     */
    public function broadcastAuth(Request $request)
    {
        if (!$request->user()) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }

        RealtimeSyncService::ensureChannelsRegistered();

        return Broadcast::auth($request);
    }

    /**
     * Register native mobile FCM / APNs / Expo push notification device token.
     */
    public function registerPushToken(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'token'    => 'required|string|min:10|max:512',
            'platform' => 'required|in:ios,android,web',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid device token payload.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $platform = strtolower((string) $request->input('platform'));
        $scheme = $platform === 'ios' ? 'apns' : ($platform === 'android' ? 'fcm' : 'webpush');
        $endpoint = "{$scheme}://" . trim((string) $request->input('token'));
        $endpointHash = hash('sha256', $endpoint);

        $subscription = PushSubscription::updateOrCreate(
            [
                'user_id'       => $user->id,
                'endpoint_hash' => $endpointHash,
            ],
            [
                'school_id'  => $user->school_id,
                'endpoint'   => $endpoint,
                'user_agent' => $platform . ': ' . substr((string) $request->userAgent(), 0, 220),
            ]
        );

        return response()->json([
            'ok'              => true,
            'subscription_id' => $subscription->id,
            'platform'        => $platform,
        ]);
    }

    protected function summarizeAttendance(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return ['present' => 0, 'absent' => 0, 'excused' => 0, 'rate' => null];
        }

        $present = $rows->where('status', 'present')->count();
        $absent = $rows->where('status', 'absent')->count();
        $excused = $rows->where('status', 'excused')->count();

        return [
            'present' => $present,
            'absent'  => $absent,
            'excused' => $excused,
            'rate'    => (int) round((($present + $excused) / max(1, $rows->count())) * 100),
        ];
    }

    /**
     * Authenticated Multi-Entity Incremental Sync Feed for Android, iOS & Client Apps.
     * Supports instant catch-up using timestamp cursors after reconnect or WebSocket wakeups.
     */
    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'ok'      => false,
                'message' => 'Unauthenticated sync request. A valid Bearer token is required.',
            ], 401);
        }

        $schoolId = in_array($user->user_type, ['super_admin', 'software_owner'], true)
            ? (TenantContext::getSchoolId() ?: $user->school_id)
            : $user->school_id;
        if (!$schoolId && !in_array($user->user_type, ['super_admin', 'software_owner'], true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'User is not bound to an active institution.',
            ], 403);
        }

        $since = $request->input('since');
        $noticeQuery = Notice::query()->where('is_active', true);
        $directiveQuery = PrincipalAnnouncement::withoutGlobalScopes()->where('is_active', true);

        if ($schoolId) {
            $noticeQuery->where('school_id', $schoolId);
            $directiveQuery->where('school_id', $schoolId);
        }

        $audienceMap = [
            'student'         => ['all', 'students'],
            'parent'          => ['all', 'parents'],
            'teacher'         => ['all', 'teachers', 'staff'],
            'librarian'       => ['all', 'staff'],
            'accountant'      => ['all', 'staff'],
            'account_manager' => ['all', 'staff'],
        ];
        if (isset($audienceMap[$user->user_type])) {
            $noticeQuery->whereIn('audience', $audienceMap[$user->user_type]);
            $directiveQuery->whereIn('audience', $audienceMap[$user->user_type]);
        }

        if ($since) {
            $noticeQuery->where('updated_at', '>', $since);
            $directiveQuery->where('updated_at', '>', $since);
        }

        $notices = $noticeQuery->latest('updated_at')->take(25)->get(['id', 'title', 'content', 'updated_at']);
        $directives = $directiveQuery->latest('updated_at')->take(10)->get(['id', 'title', 'message', 'priority', 'audience', 'updated_at']);

        // Role-scoped multi-entity delta payload
        $studentRecords = collect();
        if ($user->user_type === 'student') {
            $studentRecords = StudentRecord::withoutGlobalScopes()->where('user_id', $user->id)->get(['id', 'user_id', 'my_class_id', 'section_id', 'adm_no']);
        } elseif ($user->user_type === 'parent') {
            $studentRecords = StudentRecord::withoutGlobalScopes()->where('my_parent_id', $user->id)->get(['id', 'user_id', 'my_class_id', 'section_id', 'adm_no']);
        }

        $studentUserIds = $studentRecords->pluck('user_id')->filter()->values()->all();

        $attendanceSummary = ['present' => 0, 'absent' => 0, 'excused' => 0, 'rate' => null];
        $recentMarks = collect();
        $feeSummary = ['total_due' => 0.0, 'total_paid' => 0.0, 'unpaid_count' => 0];

        if (!empty($studentUserIds)) {
            $allAttRows = StudentDailyAttendance::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $studentUserIds)
                ->get(['status']);
            $attendanceSummary = $this->summarizeAttendance($allAttRows);

            if (!$schoolId || StudentMarksheetDataService::isSessionResultReleased($schoolId)) {
                $recentMarks = Mark::withoutGlobalScopes()
                    ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                    ->whereIn('student_id', $studentUserIds)
                    ->when($since, fn($q) => $q->where('updated_at', '>', $since))
                    ->with(['subject:id,name', 'exam:id,name', 'grade:id,name'])
                    ->latest('updated_at')
                    ->take(12)
                    ->get(['id', 'student_id', 'subject_id', 'exam_id', 'grade_id', 'tex1', 'exm', 'updated_at']);
            }

            $prRows = PaymentRecord::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $studentUserIds)
                ->with('payment:id,amount')
                ->get();

            $totalPaid = (float) $prRows->sum('amt_paid');
            $totalDue = (float) $prRows->where('paid', 0)->sum(fn($r) => (float) ($r->balance ?: max(0, ((float) ($r->payment->amount ?? 0)) - (float) $r->amt_paid)));
            $feeSummary = [
                'total_due'    => round($totalDue, 2),
                'total_paid'   => round($totalPaid, 2),
                'unpaid_count' => $prRows->where('paid', 0)->count(),
            ];
        } elseif ($schoolId) {
            $todayAtt = StudentDailyAttendance::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->whereDate('attendance_date', now()->toDateString())
                ->get(['status']);
            $attendanceSummary = $this->summarizeAttendance($todayAtt);
        }

        $ptmMessages = ParentTeacherMessage::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where(function ($q) use ($user) {
                $q->where('parent_id', $user->id)->orWhere('teacher_id', $user->id);
            })
            ->when($since, fn($q) => $q->where('updated_at', '>', $since))
            ->latest('updated_at')
            ->take(15)
            ->get(['id', 'parent_id', 'teacher_id', 'student_id', 'subject', 'message', 'reply', 'status', 'updated_at']);

        $libraryPending = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->when(in_array($user->user_type, ['student', 'parent'], true), fn($q) => $q->whereIn('user_id', array_filter([$user->id, ...$studentUserIds])))
            ->where('status', 'pending')
            ->count();

        $currentSession = Setting::where('type', 'current_session')->where('school_id', $schoolId)->value('description')
            ?? (Setting::where('type', 'current_session')->whereNull('school_id')->value('description') ?? (date('Y') . '-' . (date('Y') + 1)));

        $now = now()->toIso8601String();
        $revision = (int) Cache::get('realtime_revision:school:' . ($schoolId ?: 0), 0);
        $changesCount = $notices->count() + $directives->count() + $recentMarks->count() + $ptmMessages->count();

        return response()->json([
            'ok'                 => true,
            'synced_at'          => $now,
            'sync_cursor'        => $now,
            'revision'           => $revision,
            'current_session'    => $currentSession,
            'changes_count'      => $changesCount,
            'recent_broadcasts'  => $notices,
            'urgent_directives'  => $directives,
            'attendance_summary' => $attendanceSummary,
            'recent_marks'       => $recentMarks,
            'fee_summary'        => $feeSummary,
            'ptm_messages'       => $ptmMessages,
            'library_pending'    => $libraryPending,
            'realtime'           => RealtimeSyncService::clientConfig($user, 'mobile'),
        ]);
    }
}
