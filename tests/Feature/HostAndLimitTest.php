<?php

namespace Tests\Feature;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterClient;
use App\Models\RouterHost;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HostAndLimitTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin NOC',
            'email' => 'admin@mikrotik.local',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createRouter(string $name = 'LADUTA'): Router
    {
        return Router::query()->create([
            'router_name' => $name,
            'location' => 'Serang',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);
    }

    public function test_static_host_crud_respects_rbac_and_router_assignment(): void
    {
        $admin = $this->createAdmin();
        $router = $this->createRouter();

        // Admin adds static host 192.168.0.100
        $this->actingAs($admin)
            ->post("/routers/{$router->id}/hosts", [
                'name' => 'Server Internal',
                'ip_address' => '192.168.0.100',
                'category' => 'server',
            ])
            ->assertRedirect("/routers/{$router->id}");

        $host = RouterHost::query()->where('router_id', $router->id)->firstOrFail();
        $this->assertSame('Server Internal', $host->name);
        $this->assertSame('192.168.0.100', $host->ip_address);
        $this->assertTrue($host->is_active);

        // Operator without manage_routers permission gets 403
        $viewer = User::query()->create([
            'name' => 'Viewer',
            'email' => 'viewer@mikrotik.local',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_OPERATOR,
            'permissions' => ['view_dashboard'],
        ]);
        $viewer->routers()->attach($router->id);

        $this->actingAs($viewer)
            ->post("/routers/{$router->id}/hosts", [
                'name' => 'AP Lantai 2',
                'ip_address' => '192.168.0.101',
                'category' => 'ap',
            ])
            ->assertForbidden();

        // Operator with manage_routers but NOT assigned to router gets 403
        $unassignedManager = User::query()->create([
            'name' => 'Unassigned',
            'email' => 'unassigned@mikrotik.local',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_OPERATOR,
            'permissions' => ['view_dashboard', 'manage_routers'],
        ]);

        $this->actingAs($unassignedManager)
            ->delete("/routers/{$router->id}/hosts/{$host->id}")
            ->assertForbidden();

        // Admin pauses host
        $this->actingAs($admin)
            ->put("/routers/{$router->id}/hosts/{$host->id}", [
                'name' => 'Server Internal Utama',
                'ip_address' => '192.168.0.100',
                'category' => 'server',
                'is_active' => '0',
            ])
            ->assertRedirect("/routers/{$router->id}");

        $host->refresh();
        $this->assertSame('Server Internal Utama', $host->name);
        $this->assertFalse($host->is_active);

        // Admin deletes host
        $this->actingAs($admin)
            ->delete("/routers/{$router->id}/hosts/{$host->id}")
            ->assertRedirect("/routers/{$router->id}");

        $this->assertDatabaseMissing('router_hosts', ['id' => $host->id]);
    }

    public function test_ingest_serves_watch_hosts_and_updates_host_status_and_alerts(): void
    {
        $router = $this->createRouter();

        $activeHost = RouterHost::query()->create([
            'router_id' => $router->id,
            'name' => 'Server Internal',
            'ip_address' => '192.168.0.100',
            'category' => 'server',
            'status' => 'up',
            'is_active' => true,
        ]);

        RouterHost::query()->create([
            'router_id' => $router->id,
            'name' => 'CCTV Paused',
            'ip_address' => '192.168.0.200',
            'category' => 'cctv',
            'status' => 'unknown',
            'is_active' => false,
        ]);

        Setting::setValue('isp_down_threshold', '1');
        Setting::setValue('alert_cooldown_minutes', '0');

        $payload = [
            'uptime' => '1d02h',
            'cpu_load' => 15,
            'free_memory' => 64000000,
            'total_memory' => 128000000,
            'wan_rx_bps' => 100000,
            'wan_tx_bps' => 50000,
            'hosts' => [
                [
                    'ip_address' => '192.168.0.100',
                    'status' => 'down',
                    'latency_ms' => null,
                ],
            ],
        ];

        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', $payload)
            ->assertOk()
            ->assertJsonPath('watch_hosts', ['192.168.0.100']);

        $activeHost->refresh();
        $this->assertSame('down', $activeHost->status);
        $this->assertNull($activeHost->latency_ms);
        $this->assertNotNull($activeHost->last_checked_at);

        $this->assertDatabaseHas('alert_logs', [
            'router_id' => $router->id,
            'alert_type' => 'host_down',
        ]);

        // Recover host back to up
        $payload['hosts'][0] = [
            'ip_address' => '192.168.0.100',
            'status' => 'up',
            'latency_ms' => 3,
        ];

        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', $payload)
            ->assertOk();

        $activeHost->refresh();
        $this->assertSame('up', $activeHost->status);
        $this->assertSame(3, $activeHost->latency_ms);

        $this->assertDatabaseHas('alert_logs', [
            'router_id' => $router->id,
            'alert_type' => 'host_up',
        ]);
    }

    public function test_anti_flapping_delays_alert_until_threshold_and_enforces_cooldown(): void
    {
        $router = $this->createRouter();

        Setting::setValue('isp_down_threshold', '2');
        Setting::setValue('alert_cooldown_minutes', '10');

        $basePayload = [
            'uptime' => '1d02h',
            'cpu_load' => 12,
            'free_memory' => 64000000,
            'total_memory' => 128000000,
            'wan_rx_bps' => 250000,
            'wan_tx_bps' => 125000,
            'isps' => [
                [
                    'label' => 'ISP Utama',
                    'interface' => 'ether1',
                    'ping_target' => '1.1.1.1',
                    'latency_ms' => null,
                    'status' => 'down',
                ],
            ],
        ];

        // 1st failure: consecutive_failures = 1 < 2 -> NO alert
        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', $basePayload)
            ->assertOk();

        $this->assertSame(0, AlertLog::query()->where('router_id', $router->id)->where('alert_type', 'isp_down')->count());

        // 2nd consecutive failure: reaches threshold 2 -> alert fires
        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', $basePayload)
            ->assertOk();

        $this->assertSame(1, AlertLog::query()->where('router_id', $router->id)->where('alert_type', 'isp_down')->count());

        // 3rd consecutive failure inside cooldown window -> NO duplicate alert
        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', $basePayload)
            ->assertOk();

        $this->assertSame(1, AlertLog::query()->where('router_id', $router->id)->where('alert_type', 'isp_down')->count());

        // 1-minute flap (up after a single failure that hadn't alerted) resets without false host_up
        RouterHost::query()->create([
            'router_id' => $router->id,
            'name' => 'AP Lobi',
            'ip_address' => '192.168.0.50',
            'category' => 'ap',
            'status' => 'up',
            'is_active' => true,
        ]);

        $flapPayload = $basePayload;
        $flapPayload['hosts'] = [['ip_address' => '192.168.0.50', 'status' => 'down', 'latency_ms' => null]];
        $this->withHeader('X-API-Token', $router->api_token)->postJson('/api/ingest', $flapPayload)->assertOk();

        $flapPayload['hosts'] = [['ip_address' => '192.168.0.50', 'status' => 'up', 'latency_ms' => 2]];
        $this->withHeader('X-API-Token', $router->api_token)->postJson('/api/ingest', $flapPayload)->assertOk();

        $this->assertSame(0, AlertLog::query()->where('router_id', $router->id)->whereIn('alert_type', ['host_down', 'host_up'])->count());
    }

    public function test_client_bandwidth_limit_validation_and_ingest_sync(): void
    {
        $admin = $this->createAdmin();
        $router = $this->createRouter();

        $client = RouterClient::query()->create([
            'router_id' => $router->id,
            'mac_address' => 'AA:BB:CC:DD:EE:99',
            'ip_address' => '192.168.88.77',
            'hostname' => 'Laptop-Tamu',
            'lease_status' => 'bound',
        ]);

        // Invalid format should fail validation
        $this->actingAs($admin)
            ->post("/routers/{$router->id}/clients/{$client->id}/limit", [
                'bandwidth_limit' => 'invalid-rate',
            ])
            ->assertSessionHasErrors('bandwidth_limit');

        // Valid limit sets bandwidth_limit and limit_applied=false
        $this->actingAs($admin)
            ->post("/routers/{$router->id}/clients/{$client->id}/limit", [
                'bandwidth_limit' => '2M/5M',
            ])
            ->assertRedirect();

        $client->refresh();
        $this->assertSame('2M/5M', $client->bandwidth_limit);
        $this->assertFalse($client->limit_applied);

        // Ingest returns client_limits and confirms applied_limits (even in RouterOS bps form 2000000/5000000)
        $this->withHeader('X-API-Token', $router->api_token)
            ->postJson('/api/ingest', [
                'uptime' => '1d02h',
                'cpu_load' => 10,
                'free_memory' => 64000000,
                'total_memory' => 128000000,
                'wan_rx_bps' => 100000,
                'wan_tx_bps' => 50000,
                'applied_limits' => [
                    ['ip' => '192.168.88.77', 'max_limit' => '2000000/5000000'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('client_limits.0.ip', '192.168.88.77')
            ->assertJsonPath('client_limits.0.max_limit', '2M/5M');

        $this->assertTrue($client->fresh()->limit_applied);

        // Clearing bandwidth limit removes client_limits entry
        $this->actingAs($admin)
            ->post("/routers/{$router->id}/clients/{$client->id}/limit", [
                'bandwidth_limit' => '',
            ])
            ->assertRedirect();

        $client->refresh();
        $this->assertNull($client->bandwidth_limit);
        $this->assertFalse($client->limit_applied);
    }
}
