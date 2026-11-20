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
