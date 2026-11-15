<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileSyncApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api')->only('sync');
    }

    /**
     * Mobile APK & Client Sync Status
     * Returns server state, connection status, and real-time sync telemetry.
     */
    public function status(): JsonResponse
    {
        $dbConnected = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        return response()->json([
            'ok' => true,
            'system' => 'Lumora Cluster School Management System',
            'owner' => 'Raghav Sharma (Lumora Cluster)',
            'api_version' => 'v1',
            'database_connected' => $dbConnected,
            'server_timestamp' => now()->toIso8601String(),
            'sync_architecture' => [
                'model' => 'Single Source of Truth (Decoupled Backend API)',
                'web_and_mobile_parity' => 'Instantaneous',
            ],
            'endpoints' => [
                'status' => '/api/v1/mobile/status',
                'sync_feed' => '/api/v1/mobile/sync',
                'auth_login' => '/api/v1/auth/login',
                'catalog' => '/api/v1/subscriptions/catalog',
            ],
        ]);
    }

    /**
     * Authenticated Incremental Sync Feed for Mobile APK & Client Apps
     * Returns tenant-isolated broadcast notices and academic state using timestamp cursors.
     */
    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        $since = $request->input('since');
        $query = Notice::where('school_id', $schoolId);

        if ($since) {
            $query->where('updated_at', '>', $since);
        }

        $notices = $query->latest('updated_at')->take(25)->get(['id', 'title', 'content', 'updated_at']);
        $currentSession = Setting::where('type', 'current_session')->where('school_id', $schoolId)->value('description')
            ?? (Setting::where('type', 'current_session')->whereNull('school_id')->value('description') ?? (date('Y') . '-' . (date('Y') + 1)));

        $now = now()->toIso8601String();

        return response()->json([
            'ok'                => true,
            'synced_at'         => $now,
            'sync_cursor'       => $now,
            'current_session'   => $currentSession,
            'changes_count'     => $notices->count(),
            'recent_broadcasts' => $notices,
        ]);
    }
}
