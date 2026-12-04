<?php

namespace Tests\Feature;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterIsp;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IngestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingest_requires_valid_api_token(): void
    {
        $payload = [
            'uptime' => '1d02h10m',
            'cpu_load' => 15,
            'free_memory' => 256000000,
            'total_memory' => 512000000,
            'wan_rx_bps' => 5000000,
            'wan_tx_bps' => 1000000,
        ];

        $this->postJson('/api/ingest', $payload)
            ->assertStatus(401);

        $this->withHeader('X-API-Token', 'invalid-token-value')
            ->postJson('/api/ingest', $payload)
            ->assertStatus(401);
    }

    public function test_ingest_with_valid_token_records_metrics_and_detects_isp_down_alert(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        Setting::setValue('notification_channel', 'fonnte');
        Setting::setValue('fonnte_api_url', 'https://api.fonnte.com/send');
        Setting::setValue('fonnte_token', 'test-token');
        Setting::setValue('fonnte_target', '6281234567890');

        $token = Router::generateApiToken();
        $router = Router::query()->create([
            'router_name' => 'MikroTik-Cabang-A',
            'location' => 'Cabang A',
            'api_token' => $token,
            'status' => 'online',
            'last_seen' => now()->subMinute(),
        ]);

        RouterIsp::query()->create([
            'router_id' => $router->id,
            'isp_label' => 'ISP-1',
            'interface_name' => 'ether1',
            'ping_target' => '8.8.8.8',
            'latency_ms' => 15,
            'status' => 'up',
        ]);

        $response = $this->withHeader('X-API-Token', $token)->postJson('/api/ingest', [
            'board_name' => 'RB4011iGS+',
            'ros_version' => '7.18.2',
            'serial_number' => 'SN-CABANG-A',
            'uptime' => '4d12h30m',
            'cpu_load' => 42,
            'free_memory' => 400000000,
            'total_memory' => 1073741824,
            'wan_rx_bps' => 18500000,
            'wan_tx_bps' => 6200000,
            'isps' => [
                [
                    'label' => 'ISP-1',
                    'interface' => 'ether1',
                    'ping_target' => '8.8.8.8',
                    'latency_ms' => null,
                    'status' => 'down',
                ],
                [
                    'label' => 'ISP-2',
                    'interface' => 'ether2',
                    'ping_target' => '1.1.1.1',
                    'latency_ms' => 11,
                    'status' => 'up',
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'router_id' => $router->id,
            ]);

        $this->assertDatabaseHas('router_metrics', [
            'router_id' => $router->id,
            'cpu_load' => 42,
            'free_memory' => 400000000,
            'total_memory' => 1073741824,
            'uptime' => '4d12h30m',
            'rx_bps' => 18500000,
            'tx_bps' => 6200000,
        ]);

        $this->assertDatabaseHas('router_isps', [
            'router_id' => $router->id,
            'isp_label' => 'ISP-1',
            'status' => 'down',
        ]);

        $this->assertDatabaseHas('router_isps', [
            'router_id' => $router->id,
            'isp_label' => 'ISP-2',
            'status' => 'up',
            'latency_ms' => 11,
        ]);

        $alert = AlertLog::query()
            ->where('router_id', $router->id)
            ->where('alert_type', 'isp_down')
            ->first();

        $this->assertNotNull($alert);
        $this->assertTrue($alert->is_sent);
        $this->assertStringContainsString('ISP-1', $alert->message);
        Http::assertSentCount(1);
    }

    public function test_ingest_prunes_stale_isps_no_longer_reported(): void
    {
        $token = Router::generateApiToken();
        $router = Router::query()->create([
            'router_name' => 'MikroTik-Clean',
            'location' => 'NOC',
            'api_token' => $token,
            'status' => 'online',
        ]);

        RouterIsp::query()->create([
            'router_id' => $router->id,
            'isp_label' => 'ISP-3',
            'interface_name' => 'ether3',
            'ping_target' => '9.9.9.9',
            'status' => 'down',
        ]);

        $this->withHeader('X-API-Token', $token)->postJson('/api/ingest', [
            'uptime' => '1d01h',
            'cpu_load' => 10,
            'free_memory' => 500000000,
            'total_memory' => 1000000000,
            'wan_rx_bps' => 1000000,
            'wan_tx_bps' => 500000,
            'isps' => [
                [
                    'label' => 'ether1',
                    'interface' => 'ether1',
                    'ping_target' => '8.8.8.8',
                    'latency_ms' => 12,
                    'status' => 'up',
                ],
            ],
        ])->assertStatus(200);

        $this->assertDatabaseMissing('router_isps', [
            'router_id' => $router->id,
            'interface_name' => 'ether3',
        ]);
        $this->assertDatabaseHas('router_isps', [
            'router_id' => $router->id,
            'interface_name' => 'ether1',
            'status' => 'up',
        ]);
    }
}
