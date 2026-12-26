<?php

namespace App\Services;

use App\Events\SecurityAlertTriggered;
use App\Mail\SecurityAlertMailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SecurityAlertService
{
    public const SEV_LOW = 'LOW';
    public const SEV_MEDIUM = 'MEDIUM';
    public const SEV_HIGH = 'HIGH';
    public const SEV_CRITICAL = 'CRITICAL';

    // Legacy constant aliases kept for existing callers.
    public const SEVERITY_LOW = self::SEV_LOW;
    public const SEVERITY_MEDIUM = self::SEV_MEDIUM;
    public const SEVERITY_HIGH = self::SEV_HIGH;
    public const SEVERITY_CRITICAL = self::SEV_CRITICAL;

    private const SENSITIVE_KEY_PATTERN = '/password|secret|token|api_key|credit_card|card_number|cvv|authorization/i';

    /**
     * Dispatch an auditable security event with automatic deduplication, redaction, and multi-channel delivery.
     *
     * @param string $eventType e.g., 'cross_tenant_attempt', 'repeated_auth_failure', 'payment_anomaly'
     * @param string $severity SEV_LOW, SEV_MEDIUM, SEV_HIGH, SEV_CRITICAL
     * @param string $message Descriptive summary of the incident
     * @param array $context Detailed payload attributes (IP, user_id, school_id, route, etc.)
     * @param int $dedupWindowSeconds Duration to suppress identical alerts (default 300s = 5m)
     * @return array ['dispatched' => bool, 'deduplicated' => bool, 'incident_id' => string, 'delivered_channels' => array]
     */
    public static function trigger(
        string $eventType,
        string $severity,
        string $message,
        array $context = [],
        int $dedupWindowSeconds = 300
    ): array {
        $incidentId = 'SEC-' . date('Ymd-His') . '-' . strtoupper(Str::random(6));

        // 1. Redact sensitive values from context
        $sanitizedContext = self::redactSensitiveData($context);

        // 2. Compute deduplication fingerprint
        $fingerprintPayload = [
            'type' => $eventType,
            'user' => $context['user_id'] ?? 'guest',
            'school' => $context['school_id'] ?? 'global',
            'ip' => $context['ip'] ?? request()->ip(),
        ];
        $fingerprint = md5(json_encode($fingerprintPayload));
        $dedupKey = "sec_alert_dedup_{$fingerprint}";

        if (Cache::has($dedupKey)) {
            // Deduplicated: bump occurrence counter without flooding alert channels
            Cache::increment("{$dedupKey}_count");
            return [
                'dispatched' => false,
                'deduplicated' => true,
                'incident_id' => $incidentId,
                'fingerprint' => $fingerprint,
                'delivered_channels' => [],
            ];
        }

        // Set deduplication lock
        Cache::put($dedupKey, true, $dedupWindowSeconds);
        Cache::put("{$dedupKey}_count", 1, $dedupWindowSeconds);

        // 3. Structured Event Payload
        $eventData = [
            'incident_id' => $incidentId,
            'timestamp' => now()->toIso8601String(),
            'event_type' => $eventType,
            'severity' => $severity,
            'message' => $message,
            'context' => $sanitizedContext,
            'source_ip' => $context['ip'] ?? (request()->ip() ?: '127.0.0.1'),
            'user_agent' => request()->userAgent() ?? 'System',
        ];

        // 4. Log to structured application logs
        match ($severity) {
            self::SEV_CRITICAL => Log::emergency("[SECURITY ALERT - CRITICAL] {$message}", $eventData),
            self::SEV_HIGH => Log::alert("[SECURITY ALERT - HIGH] {$message}", $eventData),
            self::SEV_MEDIUM => Log::warning("[SECURITY ALERT - MEDIUM] {$message}", $eventData),
            default => Log::info("[SECURITY ALERT - LOW] {$message}", $eventData),
        };

        $deliveredChannels = ['log'];

        // 5. Persistent Database Audit Storage (platform_activity_logs)
        try {
            DB::table('platform_activity_logs')->insert([
                'user_id' => $context['user_id'] ?? null,
                'school_id' => $context['school_id'] ?? null,
                'event_type' => "SECURITY_{$severity}_{$eventType}",
                'description' => "Incident [{$incidentId}]: {$message}",
                'metadata' => json_encode($eventData),
                'ip_address' => $eventData['source_ip'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $deliveredChannels[] = 'database_audit';
        } catch (Throwable $e) {
            Log::error('Failed to persist security alert to database: ' . $e->getMessage());
        }

        // 6. Real Alert Delivery for HIGH and CRITICAL severities
        if (in_array($severity, [self::SEV_HIGH, self::SEV_CRITICAL], true)) {
            $deliveredChannels = array_merge(
                $deliveredChannels,
                self::dispatchEscalatedChannels($severity, $incidentId, $eventType, $message, $eventData, $context)
            );
        }

        // 7. Dispatch Event for custom event listeners
        try {
            event(new SecurityAlertTriggered($eventData));
            $deliveredChannels[] = 'event_bus';
        } catch (Throwable $e) {
            Log::warning('Failed to dispatch SecurityAlertTriggered event: ' . $e->getMessage());
        }

        return [
            'dispatched' => true,
            'deduplicated' => false,
            'incident_id' => $incidentId,
            'payload' => $eventData,
            'delivered_channels' => $deliveredChannels,
        ];
    }

    /**
     * Deliver escalated alerts via email, webhook, and critical admin WhatsApp queue.
     *
     * @return string[]
     */
    private static function dispatchEscalatedChannels(
        string $severity,
        string $incidentId,
        string $eventType,
        string $message,
        array $eventData,
        array $context
    ): array {
        $channels = [];

        if ($securityEmail = config('mail.security_alerts_to')) {
            try {
                Mail::to($securityEmail)->send(new SecurityAlertMailable($severity, $incidentId, $eventType, $message, $eventData));
                $channels[] = 'email';
            } catch (Throwable $e) {
                Log::warning('Failed to dispatch security alert email: ' . $e->getMessage());
            }
        }

        if ($webhookUrl = config('services.security_webhook.url')) {
            try {
                Http::timeout(3)->post($webhookUrl, $eventData);
                $channels[] = 'webhook';
            } catch (Throwable $e) {
                Log::warning('Failed to dispatch security alert webhook: ' . $e->getMessage());
            }
        }

        if ($severity === self::SEV_CRITICAL) {
            try {
                $adminPhone = config('services.security.admin_phone');
                if ($adminPhone && Schema::hasTable('whatsapp_notifications')) {
                    DB::table('whatsapp_notifications')->insert([
                        'school_id'       => $context['school_id'] ?? null,
                        'recipient_phone' => $adminPhone,
                        'recipient_name'  => 'Security Administrator',
                        'template_name'   => 'security_alert',
                        'message_body'    => "[CRITICAL SECURITY ALERT] Incident {$incidentId}: {$message}. IP: {$eventData['source_ip']}",
                        'status'          => 'queued',
                        'attempts'        => 0,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                    $channels[] = 'whatsapp_queue';
                }
            } catch (Throwable $e) {
                Log::warning('Failed to queue security alert whatsapp: ' . $e->getMessage());
            }
        }

        return $channels;
    }

    /**
     * Backward-compatible alias for trigger().
     */
    public static function log(
        string $eventType,
        string $message,
        string $severity = self::SEV_MEDIUM,
        array $context = [],
        int $dedupWindowSeconds = 300
    ): array {
        return self::trigger($eventType, $severity, $message, $context, $dedupWindowSeconds);
    }

    /**
     * Recursively sanitize sensitive keys and values.
     */
    public static function redactSensitiveData(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (preg_match(self::SENSITIVE_KEY_PATTERN, (string) $key) === 1) {
                $sanitized[$key] = '[REDACTED_BY_SECURITY_POLICY]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::redactSensitiveData($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
