<?php

namespace App\Services;

use App\Events\SecurityAlertTriggered;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SecurityAlertService
{
    // Severity Levels
    const SEV_LOW = 'LOW';
    const SEV_MEDIUM = 'MEDIUM';
    const SEV_HIGH = 'HIGH';
    const SEV_CRITICAL = 'CRITICAL';

    // Aliases for compatibility
    const SEVERITY_LOW = self::SEV_LOW;
    const SEVERITY_MEDIUM = self::SEV_MEDIUM;
    const SEVERITY_HIGH = self::SEV_HIGH;
    const SEVERITY_CRITICAL = self::SEV_CRITICAL;

    // Sensitive field patterns to redact automatically
    private static $sensitivePatterns = [
        '/password/i',
        '/secret/i',
        '/token/i',
        '/api_key/i',
        '/credit_card/i',
        '/card_number/i',
        '/cvv/i',
        '/authorization/i',
    ];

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
        switch ($severity) {
            case self::SEV_CRITICAL:
                Log::emergency("[SECURITY ALERT - CRITICAL] {$message}", $eventData);
                break;
            case self::SEV_HIGH:
                Log::alert("[SECURITY ALERT - HIGH] {$message}", $eventData);
                break;
            case self::SEV_MEDIUM:
                Log::warning("[SECURITY ALERT - MEDIUM] {$message}", $eventData);
                break;
            default:
                Log::info("[SECURITY ALERT - LOW] {$message}", $eventData);
                break;
        }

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
        } catch (\Throwable $e) {
            Log::error("Failed to persist security alert to database: " . $e->getMessage());
        }

        // 6. Real Alert Delivery for HIGH and CRITICAL severities
        if (in_array($severity, [self::SEV_HIGH, self::SEV_CRITICAL])) {
            // (a) Email Delivery
            $securityEmail = config('mail.security_alerts_to', env('SECURITY_ALERT_EMAIL'));
            if ($securityEmail) {
                try {
                    Mail::to($securityEmail)->send(new \App\Mail\SecurityAlertMailable(
                        $severity,
                        $incidentId,
                        $eventType,
                        $message,
                        $eventData
                    ));
                    $deliveredChannels[] = 'email';
                } catch (\Throwable $e) {
                    Log::warning("Failed to dispatch security alert email: " . $e->getMessage());
                }
            }

            // (b) Webhook / SIEM Delivery
            $webhookUrl = config('services.security_webhook.url', env('SECURITY_WEBHOOK_URL'));
            if ($webhookUrl) {
                try {
                    Http::timeout(3)->post($webhookUrl, $eventData);
                    $deliveredChannels[] = 'webhook';
                } catch (\Throwable $e) {
                    Log::warning("Failed to dispatch security alert webhook: " . $e->getMessage());
                }
            }

            // (c) WhatsApp Alert Record for CRITICAL severity
            if ($severity === self::SEV_CRITICAL) {
                try {
                    $adminPhone = config('services.security.admin_phone', env('SECURITY_ALERT_PHONE'));
                    if ($adminPhone && DB::getSchemaBuilder()->hasTable('whatsapp_notifications')) {
                        DB::table('whatsapp_notifications')->insert([
                            'phone' => $adminPhone,
                            'message' => "🚨 [CRITICAL SECURITY ALERT] Incident {$incidentId}: {$message}. IP: {$eventData['source_ip']}",
                            'status' => 'pending',
                            'school_id' => $context['school_id'] ?? 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $deliveredChannels[] = 'whatsapp_queue';
                    }
                } catch (\Throwable $e) {
                    Log::warning("Failed to queue security alert whatsapp: " . $e->getMessage());
                }
            }
        }

        // 7. Dispatch Event for custom event listeners
        try {
            event(new SecurityAlertTriggered($eventData));
            $deliveredChannels[] = 'event_bus';
        } catch (\Throwable $e) {
            Log::warning("Failed to dispatch SecurityAlertTriggered event: " . $e->getMessage());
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
            $isSensitive = false;
            foreach (self::$sensitivePatterns as $pattern) {
                if (preg_match($pattern, (string) $key)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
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
