<?php

namespace Tests\Feature;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterIsp;
use App\Models\RouterMetric;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IngestAndSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private function samplePayload(array $overrides = []): array
    {
        return array_merge([
            'board_name' => 'RB4011iGS+5HacQ2HnD',
            'ros_version' => '7.16.1',
            'serial_number' => 'ABC123456789',
            'uptime' => '3d04h12m',
            'cpu_load' => 24,
            'free_memory' => 536870912,
            'total_memory' => 1073741824,
            'wan_rx_bps' => 12500000,
            'wan_tx_bps' => 4500000,
            'isps' => [
                [
                    'label' => 'IndiHome',
                    'interface' => 'ether1',
                    'ping_target' => '8.8.8.8',
                    'latency_ms' => 14,
                    'status' => 'up',
                ],
                [
                    'label' => 'Biznet',
                    'interface' => 'ether2',
                    'ping_target' => '1.1.1.1',
                    'latency_ms' => 9,
                    'status' => 'up',
                ],
            ],
        ], $overrides);
    }

    public function test_database_seeder_creates_default_admin_and_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@mikrotik.local')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(Hash::check('admin123', $admin->password));
        $this->assertSame('3', Setting::getValue('offline_timeout_minutes'));
    }

    public function test_ingest_rejects_missing_or_invalid_token(): void
    {
        $this->postJson('/api/ingest', $this->samplePayload())
            ->assertStatus(401);

        $this->withHeader('X-API-Token', 'invalid-token')
            ->postJson('/api/ingest', $this->samplePayload())
            ->assertStatus(401);
    }

    public function test_ingest_stores_metrics_updates_router_and_sends_alerts_on_status_changes(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        Setting::setValue('notification_channel', 'both');
        Setting::setValue('fonnte_token', 'test-fonnte-token');
        Setting::setValue('fonnte_target', '6281234567890');
        Setting::setValue('telegram_bot_token', '12345:test-tg-token');
        Setting::setValue('telegram_chat_id', '-100123456');

        $token = Router::generateApiToken();
        $router = Router::query()->create([
            'router_name' => 'Core-Router-01',
            'location' => 'NOC Jakarta',
            'api_token' => $token,
            'status' => 'offline',
        ]);

        RouterIsp::query()->create([
            'router_id' => $router->id,
            'isp_label' => 'Biznet',
            'interface_name' => 'ether2',
            'ping_target' => '1.1.1.1',
            'latency_ms' => 10,
            'status' => 'up',
        ]);

        $payload = $this->samplePayload([
            'isps' => [
                [
                    'label' => 'IndiHome',
                    'interface' => 'ether1',
                    'ping_target' => '8.8.8.8',
                    'latency_ms' => 14,
                    'status' => 'up',
                ],
                [
                    'label' => 'Biznet',
                    'interface' => 'ether2',
                    'ping_target' => '1.1.1.1',
                    'latency_ms' => null,
                    'status' => 'down',
                ],
            ],
        ]);

        $response = $this->withHeader('X-API-Token', $token)
            ->postJson('/api/ingest', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('router_id', $router->id);

        $router->refresh();
        $this->assertSame('online', $router->status);
        $this->assertSame('RB4011iGS+5HacQ2HnD', $router->board_name);
        $this->assertSame('7.16.1', $router->ros_version);
        $this->assertSame('ABC123456789', $router->serial_number);
        $this->assertNotNull($router->last_seen);
        $this->assertNotNull($router->public_ip);

        $this->assertDatabaseHas('router_metrics', [
            'router_id' => $router->id,
            'cpu_load' => 24,
            'rx_bps' => 12500000,
            'tx_bps' => 4500000,
        ]);

        $this->assertDatabaseHas('router_isps', [
            'router_id' => $router->id,
            'isp_label' => 'Biznet',
            'status' => 'down',
        ]);

        $this->assertDatabaseHas('alert_logs', [
            'router_id' => $router->id,
            'alert_type' => 'router_online',
            'is_sent' => true,
        ]);

        $this->assertDatabaseHas('alert_logs', [
            'router_id' => $router->id,
            'alert_type' => 'isp_down',
            'is_sent' => true,
        ]);

        Http::assertSentCount(4); // 2 alerts x 2 channels
    }

    public function test_check_offline_routers_command_marks_stale_routers_offline(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        Setting::setValue('offline_timeout_minutes', '3');
        Setting::setValue('notification_channel', 'telegram');
        Setting::setValue('telegram_bot_token', '12345:test-tg-token');
        Setting::setValue('telegram_chat_id', '-100123456');

        $staleRouter = Router::query()->create([
            'router_name' => 'Branch-01',
            'location' => 'Bandung',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
            'last_seen' => now()->subMinutes(5),
        ]);

        $freshRouter = Router::query()->create([
            'router_name' => 'Branch-02',
            'location' => 'Surabaya',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
            'last_seen' => now()->subMinute(),
        ]);

        $this->artisan('routers:check-offline')->assertExitCode(0);

        $this->assertSame('offline', $staleRouter->fresh()->status);
        $this->assertSame('online', $freshRouter->fresh()->status);

        $alert = AlertLog::query()->where('router_id', $staleRouter->id)->first();
        $this->assertNotNull($alert);
        $this->assertSame('router_offline', $alert->alert_type);
        $this->assertTrue($alert->is_sent);
    }

    public function test_prune_router_metrics_command_deletes_records_older_than_7_days(): void
    {
        $router = Router::query()->create([
            'router_name' => 'Core-01',
            'location' => 'DC',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        RouterMetric::query()->create([
            'router_id' => $router->id,
            'cpu_load' => 10,
            'free_memory' => 1000,
            'total_memory' => 2000,
            'uptime' => '1d',
            'rx_bps' => 100,
            'tx_bps' => 200,
            'recorded_at' => now()->subDays(8),
        ]);

        RouterMetric::query()->create([
            'router_id' => $router->id,
            'cpu_load' => 20,
            'free_memory' => 1000,
            'total_memory' => 2000,
            'uptime' => '2d',
            'rx_bps' => 300,
            'tx_bps' => 400,
            'recorded_at' => now()->subDays(2),
        ]);

        $this->artisan('metrics:prune')->assertExitCode(0);

        $this->assertSame(1, RouterMetric::query()->count());
        $this->assertSame(20, RouterMetric::query()->first()->cpu_load);
    }
}
