<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionHealthAndObservabilityTest extends TestCase
{
    /** @test */
    public function test_liveness_probe_returns_http_200()
    {
        $response = $this->get('/health/live');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'UP',
            'service' => 'lumora-multi-school-saas',
        ]);
        $this->assertNotEmpty($response->headers->get('X-Request-ID'));
    }

    /** @test */
    public function test_readiness_probe_validates_dependencies()
    {
        $response = $this->get('/health/ready');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'READY',
            'checks' => [
                'database' => ['status' => 'UP'],
                'cache' => ['status' => 'UP'],
                'storage' => ['status' => 'UP'],
            ],
        ]);
    }

    /** @test */
    public function test_detailed_health_status_endpoint_returns_json()
    {
        $response = $this->get('/health');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'application',
            'version',
            'environment',
            'php_version',
            'laravel_version',
            'database_driver',
            'cache_driver',
            'queue_connection',
            'disk_storage' => ['free_gb', 'total_gb'],
            'memory_usage_mb',
            'timestamp',
        ]);
    }

    /** @test */
    public function test_prometheus_metrics_endpoint_exports_telemetry()
    {
        $response = $this->get('/health/metrics');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
        $content = $response->getContent();
        $this->assertStringContainsString('lumora_up 1', $content);
        $this->assertStringContainsString('lumora_db_up 1', $content);
        $this->assertStringContainsString('lumora_memory_usage_bytes', $content);
    }

    /** @test */
    public function test_telemetry_endpoints_reject_unauthorized_external_ip_without_token()
    {
        // Simulate untrusted external public IP
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.195',
        ])->get('/health/metrics');

        $response->assertStatus(403);

        // Access permitted when valid token presented
        config(['app.monitoring_token' => 'secure-telemetry-token-xyz']);
        putenv('MONITORING_SECRET_TOKEN=secure-telemetry-token-xyz');

        $authedResponse = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.195',
        ])->withHeaders([
            'X-Monitoring-Token' => 'secure-telemetry-token-xyz',
        ])->get('/health/metrics');

        $authedResponse->assertStatus(200);
        putenv('MONITORING_SECRET_TOKEN');
    }

    /** @test */
    public function test_request_correlation_id_propagates_incoming_header()
    {
        $customId = 'req-trace-999-prod-audit';
        $response = $this->withHeaders([
            'X-Request-ID' => $customId,
        ])->get('/health/live');

        $response->assertStatus(200);
        $this->assertEquals($customId, $response->headers->get('X-Request-ID'));
    }

    /** @test */
    public function test_cloudflare_cf_ray_header_used_as_correlation_id_when_x_request_id_missing()
    {
        $cfRay = '8e27c1a8bf901234-BOM';
        $response = $this->withHeaders([
            'CF-Ray' => $cfRay,
        ])->get('/health/live');

        $response->assertStatus(200);
        $this->assertEquals($cfRay, $response->headers->get('X-Request-ID'));
    }
}
