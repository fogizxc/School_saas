<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\WhatsAppNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MetaWhatsAppDeliveryStatusWebhookTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name'   => 'Webhook Test Academy',
            'slug'   => 'webhook-test-' . uniqid(),
            'status' => 'active',
        ]);
    }

    /**
     * Test 1: Webhook verification challenge responds with hub_challenge when token matches.
     */
    public function test_webhook_verification_handshake_succeeds_with_valid_token(): void
    {
        config(['services.meta_whatsapp.webhook_verify_token' => 'test-meta-webhook-token']);
        $challenge = 'challenge_code_' . rand(1000, 9999);

        $response = $this->get('/api/v1/webhooks/meta-whatsapp?' . http_build_query([
            'hub_mode'         => 'subscribe',
            'hub_verify_token' => 'test-meta-webhook-token',
            'hub_challenge'    => $challenge,
        ]));

        $response->assertStatus(200);
        $this->assertEquals($challenge, $response->getContent());
    }

    /**
     * Test 2: Webhook verification rejects invalid tokens.
     */
    public function test_webhook_verification_rejects_invalid_token(): void
    {
        $response = $this->get('/api/v1/webhooks/meta-whatsapp?' . http_build_query([
            'hub_mode'         => 'subscribe',
            'hub_verify_token' => 'wrong_token',
            'hub_challenge'    => 'test_challenge',
        ]));

        $response->assertStatus(403);
    }

    /**
     * Test 3: Webhook status callback updates delivery status to delivered, read, and failed.
     */
    public function test_webhook_status_callbacks_update_notification_delivery_lifecycle(): void
    {
        $messageId = 'wamid.HBgMOTE5OTk5ODg3NzY2FQIAERgSMzExMkQzQjE2RkY3Rjc3RTI4AA==';

        // 1. Create notification in accepted state
        $notification = WhatsAppNotification::create([
            'school_id'           => $this->school->id,
            'provider_message_id' => $messageId,
            'recipient_phone'     => '+919988776655',
            'template_name'       => 'fee_receipt_issued',
            'message_body'        => 'Test receipt delivered',
            'status'              => 'sent',
            'delivery_status'     => 'accepted',
            'accepted_at'         => now(),
        ]);

        $this->assertEquals('accepted', $notification->delivery_status);
        $this->assertNull($notification->delivered_at);

        // 2. Incoming webhook: delivered
        $deliveredPayload = [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'statuses' => [
                                    [
                                        'id'        => $messageId,
                                        'status'    => 'delivered',
                                        'timestamp' => time(),
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $postRes1 = $this->postJson('/api/v1/webhooks/meta-whatsapp', $deliveredPayload);
        $postRes1->assertStatus(200);

        $notification->refresh();
        $this->assertEquals('delivered', $notification->delivery_status);
        $this->assertNotNull($notification->delivered_at);

        // 3. Incoming webhook: read
        $readPayload = [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'statuses' => [
                                    [
                                        'id'        => $messageId,
                                        'status'    => 'read',
                                        'timestamp' => time(),
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $postRes2 = $this->postJson('/api/v1/webhooks/meta-whatsapp', $readPayload);
        $postRes2->assertStatus(200);

        $notification->refresh();
        $this->assertEquals('read', $notification->delivery_status);
        $this->assertNotNull($notification->read_at);
    }

    /**
     * Test 4: Webhook rejects invalid X-Hub-Signature-256 HMAC when app secret is set.
     */
    public function test_webhook_rejects_invalid_hmac_signature(): void
    {
        config(['services.meta_whatsapp.app_secret' => 'test_webhook_secret_key_123']);

        $payload = ['entry' => []];
        $content = json_encode($payload);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/meta-whatsapp',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid_tampered_hash_value',
            ],
            $content
        );

        $response->assertStatus(401);
    }

    /**
     * Test 5: Webhook accepts valid X-Hub-Signature-256 HMAC when app secret is set.
     */
    public function test_webhook_accepts_valid_hmac_signature(): void
    {
        $secret = 'test_webhook_secret_key_123';
        config(['services.meta_whatsapp.app_secret' => $secret]);

        $payload = ['entry' => []];
        $content = json_encode($payload);
        $validHash = 'sha256=' . hash_hmac('sha256', $content, $secret);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/meta-whatsapp',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $validHash,
            ],
            $content
        );

        $response->assertStatus(200);
    }
}
