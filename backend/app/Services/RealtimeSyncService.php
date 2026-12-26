<?php

namespace App\Services;

use App\Events\CampusRealtimeUpdated;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Throwable;

class RealtimeSyncService
{
    /** @var array<string, bool> */
    protected static array $requestEmitted = [];

    /**
     * Derive runtime-only local Reverb credentials from APP_KEY when env vars are unset in dev/test.
     */
    public static function ensureLocalRuntimeConfig(): void
    {
        $appKey = (string) config('app.key');
        if ($appKey === '') {
            return;
        }

        $configuredKey = config('broadcasting.connections.reverb.key') ?: config('reverb.apps.apps.0.key');
        $configuredSecret = config('broadcasting.connections.reverb.secret') ?: config('reverb.apps.apps.0.secret');
        $configuredAppId = config('broadcasting.connections.reverb.app_id') ?: config('reverb.apps.apps.0.app_id');

        if ((!$configuredKey || !$configuredSecret) && app()->environment(['local', 'testing'])) {
            $derivedKey = substr(hash_hmac('sha256', 'lumora-reverb-key', $appKey), 0, 24);
            $derivedSecret = substr(hash_hmac('sha256', 'lumora-reverb-secret', $appKey), 0, 40);
            $derivedAppId = $configuredAppId ?: 'lumora-campus';
            $host = env('REVERB_HOST', '127.0.0.1');
            $port = (int) env('REVERB_PORT', 8080);
            $scheme = env('REVERB_SCHEME', 'http');

            $reverbOverrides = [];
            foreach (['broadcasting.connections.reverb', 'reverb.apps.apps.0'] as $prefix) {
                $reverbOverrides["{$prefix}.key"] = $derivedKey;
                $reverbOverrides["{$prefix}.secret"] = $derivedSecret;
                $reverbOverrides["{$prefix}.app_id"] = $derivedAppId;
                $reverbOverrides["{$prefix}.options.host"] = $host;
                $reverbOverrides["{$prefix}.options.port"] = $port;
                $reverbOverrides["{$prefix}.options.scheme"] = $scheme;
                $reverbOverrides["{$prefix}.options.useTLS"] = $scheme === 'https';
            }
            config($reverbOverrides);
        }
    }

    /**
     * Public WebSocket client connection settings and authorized channels for Web/iOS/Android.
     */
    public static function clientConfig(?User $user = null, string $clientType = 'mobile'): array
    {
        self::ensureLocalRuntimeConfig();

        $driver = (string) config('broadcasting.default', 'null');
        $reverb = config('broadcasting.connections.reverb', []);
        $key = $reverb['key'] ?? null;
        $options = $reverb['options'] ?? [];

        $host = (string) ($options['host'] ?? env('REVERB_HOST', '127.0.0.1'));
        $port = (int) ($options['port'] ?? env('REVERB_PORT', 8080));
        $scheme = (string) ($options['scheme'] ?? env('REVERB_SCHEME', 'http'));
        $enabled = $driver === 'reverb' && !empty($key);

        $channels = $user ? self::resolveChannelsForUser($user) : [];
        $schoolId = $user?->school_id;
        $revision = $schoolId ? (int) Cache::get(self::revisionCacheKey($schoolId), 0) : 0;

        return [
            'enabled'          => $enabled,
            'driver'           => $driver,
            'app_key'          => $key,
            'host'             => $host,
            'port'             => $port,
            'scheme'           => $scheme,
            'use_tls'          => $scheme === 'https',
            'ws_url'           => $key ? sprintf('%s://%s:%d/app/%s?protocol=7&client=js&version=8.4.0-rc2&flash=false', $scheme === 'https' ? 'wss' : 'ws', $host, $port, $key) : null,
            'auth_endpoint'    => $clientType === 'web' ? url('/broadcasting/auth') : url('/api/v1/broadcasting/auth'),
            'sync_endpoint'    => url('/api/v1/mobile/sync'),
            'channels'         => $channels,
            'revision'         => $revision,
            'server_timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Resolve tenant-scoped private channel names a user is authorized to subscribe to.
     *
     * @return string[]
     */
    public static function resolveChannelsForUser(User $user): array
    {
        $channels = ["private-user.{$user->id}"];

        if ($user->school_id) {
            $channels[] = "private-school.{$user->school_id}";
        }

        if (in_array($user->user_type, ['student', 'parent'], true)) {
            $column = $user->user_type === 'student' ? 'user_id' : 'my_parent_id';
            $query = StudentRecord::withoutGlobalScopes()->where($column, $user->id);
            if ($user->user_type === 'student') {
                $query->limit(1);
            }
            foreach ($query->get(['id', 'my_class_id']) as $ward) {
                $channels[] = "private-student.{$ward->id}";
                if ($ward->my_class_id) {
                    $channels[] = "private-class.{$ward->my_class_id}";
                }
            }
        } elseif ($user->user_type === 'teacher') {
            $classIds = Section::withoutGlobalScopes()
                ->where('teacher_id', $user->id)
                ->pluck('my_class_id')
                ->filter()
                ->unique();
            foreach ($classIds as $cid) {
                $channels[] = "private-class.{$cid}";
            }
        }

        return array_values(array_unique($channels));
    }

    /**
     * Emit a coalesced real-time event for any model change across all authorized channels.
     */
    public static function emitForModel(Model $model, string $domain, string $action): void
    {
        self::ensureLocalRuntimeConfig();

        $schoolId = self::extractIntAttr($model, 'school_id');
        $entityId = self::extractIntAttr($model, 'id');
        $channels = self::resolveChannelsForModel($model, $schoolId);

        if (empty($channels)) {
            return;
        }

        $revision = self::bumpRevision($schoolId);
        $reqToken = app()->bound('request') && request() ? spl_object_id(request()) : 0;

        foreach ($channels as $channelName) {
            $dedupeKey = "{$reqToken}:{$channelName}:{$domain}:{$action}";
            if (isset(self::$requestEmitted[$dedupeKey])) {
                continue;
            }
            self::$requestEmitted[$dedupeKey] = true;

            $event = new CampusRealtimeUpdated(
                channelName: $channelName,
                domain: $domain,
                action: $action,
                entityId: $entityId,
                schoolId: $schoolId,
                revision: $revision,
                meta: ['model' => class_basename($model)]
            );

            try {
                Event::dispatch($event);
            } catch (Throwable $e) {
                // Socket transport unavailability must never break database persistence.
                Log::warning('Realtime broadcast skipped: ' . $e->getMessage(), [
                    'channel' => $channelName,
                    'domain'  => $domain,
                ]);
            }
        }
    }

    public static function resetRequestDeduplication(): void
    {
        self::$requestEmitted = [];
    }

    /**
     * Ensure private channel authorization closures are registered on the active broadcast driver.
     */
    public static function ensureChannelsRegistered(): void
    {
        self::ensureLocalRuntimeConfig();

        $connection = Broadcast::connection();
        if (method_exists($connection, 'getChannels')) {
            $channels = $connection->getChannels();
            $isEmpty = $channels instanceof Collection ? $channels->isEmpty() : empty($channels);
            if ($isEmpty) {
                require base_path('routes/channels.php');
            }
        }
    }

    protected static function bumpRevision(?int $schoolId): int
    {
        $key = self::revisionCacheKey($schoolId ?: 0);
        if (!Cache::has($key)) {
            Cache::forever($key, 1);
            return 1;
        }
        return (int) Cache::increment($key);
    }

    protected static function revisionCacheKey(?int $schoolId): string
    {
        return 'realtime_revision:school:' . ($schoolId ?: 0);
    }

    protected static function resolveChannelsForModel(Model $model, ?int $schoolId): array
    {
        $channels = [];

        if ($schoolId) {
            $channels[] = "school.{$schoolId}";
        }

        $studentRecordId = self::extractIntAttr($model, 'student_record_id')
            ?? ($model instanceof StudentRecord ? self::extractIntAttr($model, 'id') : null);
        if ($studentRecordId) {
            $channels[] = "student.{$studentRecordId}";
        }

        $classId = self::extractIntAttr($model, 'my_class_id');
        if ($classId) {
            $channels[] = "class.{$classId}";
        }

        foreach (['user_id', 'student_id', 'sender_id', 'receiver_id', 'teacher_id', 'my_parent_id'] as $userCol) {
            $uid = self::extractIntAttr($model, $userCol);
            if ($uid) {
                $channels[] = "user.{$uid}";
            }
        }

        if ($studentRecordId && !($model instanceof StudentRecord)) {
            $sr = StudentRecord::withoutGlobalScopes()->find($studentRecordId, ['user_id', 'my_parent_id']);
            if ($sr) {
                if ($sr->user_id) {
                    $channels[] = "user.{$sr->user_id}";
                }
                if ($sr->my_parent_id) {
                    $channels[] = "user.{$sr->my_parent_id}";
                }
            }
        }

        return array_values(array_unique($channels));
    }

    protected static function extractIntAttr(Model $model, string $key): ?int
    {
        $val = $model->getAttribute($key);

        return ($val !== null && is_numeric($val) && (int) $val > 0) ? (int) $val : null;
    }
}
