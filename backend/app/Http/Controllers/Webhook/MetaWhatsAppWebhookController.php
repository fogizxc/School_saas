<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppWebhookController extends Controller
{
    /**
     * Handle incoming Meta WhatsApp Cloud API webhooks (GAP 20).
     */
    public function handle(Request $request)
    {
        // 1. Webhook Verification Handshake (GET)
        if ($request->isMethod('GET')) {
            $mode = $request->query('hub_mode');
            $token = $request->query('hub_verify_token');
            $challenge = $request->query('hub_challenge');

            $expectedToken = config('services.meta_whatsapp.webhook_verify_token', env('META_WHATSAPP_VERIFY_TOKEN', 'lumora_meta_webhook_secret'));

            if ($mode === 'subscribe' && $token === $expectedToken) {
                Log::info('Meta WhatsApp Webhook subscription verified successfully.');
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }

            Log::warning('Meta WhatsApp Webhook subscription verification failed.');
            return response('Forbidden', 403);
        }

        // 2. Incoming Event / Status Update (POST)
        // Verify X-Hub-Signature-256 HMAC signature if app secret is configured
        $appSecret = config('services.meta_whatsapp.app_secret', env('META_WHATSAPP_APP_SECRET'));
        if (!empty($appSecret)) {
            $signature = $request->header('X-Hub-Signature-256');
            if (!$signature || !str_starts_with($signature, 'sha256=')) {
                Log::warning('Meta WhatsApp Webhook: Missing or malformed X-Hub-Signature-256 header.');
                return response('Invalid signature', 401);
            }

            $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);
            if (!hash_equals($expectedSignature, $signature)) {
                Log::warning('Meta WhatsApp Webhook: Signature verification failed.');
                return response('Invalid signature', 401);
            }
        }

        $payload = $request->all();

        if (isset($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];

                    // Delivery Status Callbacks (sent, delivered, read, failed)
                    if (isset($value['statuses'])) {
                        foreach ($value['statuses'] as $statusData) {
                            WhatsAppNotificationService::handleWebhookStatusUpdate($statusData);
                        }
                    }
                }
            }
        }

        return response()->json(['status' => 'received'], 200);
    }
}
