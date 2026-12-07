<?php

namespace Tests\Feature;

use App\Models\Router;
use App\Models\RouterClient;
use App\Models\RouterClientActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientMonitoringTest extends TestCase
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

    public function test_ingest_stores_dhcp_clients_and_activities_and_serves_blocked_ips(): void
    {
        $token = Router::generateApiToken();
        $router = Router::query()->create([
            'router_name' => 'LADUTA',
            'location' => 'Serang',
            'api_token' => $token,
            'status' => 'online',
        ]);

        $this->withHeader('X-API-Token', $token)->postJson('/api/ingest', [
            'uptime' => '2d01h',
            'cpu_load' => 18,
            'free_memory' => 500000000,
            'total_memory' => 1000000000,
            'wan_rx_bps' => 5000000,
            'wan_tx_bps' => 1200000,
            'clients' => [
                [
                    'ip_address' => '192.168.88.50',
                    'mac_address' => 'aa:bb:cc:dd:ee:01',
                    'hostname' => 'PC-Staff-01',
                    'comment' => 'Ruang Layanan',
                    'dhcp_server' => 'dhcp-lan',
                    'status' => 'bound',
                    'expires_after' => '9m45s',
                    'active_connections' => 12,
                    'activities' => [
                        [
                            'domain' => 'youtube.com',
                            'dst_address' => '142.250.190.78',
                            'dst_port' => 443,
                            'protocol' => 'tcp',
                        ],
                    ],
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('blocked_ips', []);

        $client = RouterClient::query()->where('router_id', $router->id)->firstOrFail();
        $this->assertSame('AA:BB:CC:DD:EE:01', $client->mac_address);
        $this->assertSame('PC-Staff-01', $client->hostname);
        $this->assertSame(12, $client->active_connections);
        $this->assertFalse($client->is_blocked);

        $this->assertDatabaseHas('router_client_activities', [
            'router_client_id' => $client->id,
            'domain' => 'youtube.com',
            'dst_address' => '142.250.190.78',
            'dst_port' => 443,
            'hit_count' => 1,
        ]);

        // Admin blocks the client from web UI
        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->post("/routers/{$router->id}/clients/{$client->id}/toggle-block")
            ->assertRedirect();

        $this->assertTrue($client->fresh()->is_blocked);
        $this->assertFalse($client->fresh()->blocked_applied);

        // MikroTik fetches /api/blocked-clients
        $this->withHeader('X-API-Token', $token)
            ->get('/api/blocked-clients')
            ->assertStatus(200)
            ->assertSee('192.168.88.50');

        // Next ingest confirms applied_blocked_ips
        $this->withHeader('X-API-Token', $token)->postJson('/api/ingest', [
            'uptime' => '2d02h',
            'cpu_load' => 20,
            'free_memory' => 500000000,
            'total_memory' => 1000000000,
            'wan_rx_bps' => 5000000,
            'wan_tx_bps' => 1200000,
            'applied_blocked_ips' => ['192.168.88.50'],
            'clients' => [
                [
                    'ip_address' => '192.168.88.50',
                    'mac_address' => 'AA:BB:CC:DD:EE:01',
                    'hostname' => 'PC-Staff-01',
                    'status' => 'bound',
                    'active_connections' => 0,
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('blocked_ips', ['192.168.88.50']);

        $this->assertTrue($client->fresh()->blocked_applied);

        // Web pages render cleanly
        $this->actingAs($admin)
            ->get("/routers/{$router->id}/clients")
            ->assertStatus(200)
            ->assertSee('PC-Staff-01')
            ->assertSee('youtube.com');

        $this->actingAs($admin)
            ->get("/routers/{$router->id}/clients/{$client->id}")
            ->assertStatus(200)
            ->assertSee('142.250.190.78')
            ->assertSee('HTTPS/QUIC');
    }

    public function test_prune_command_also_cleans_old_client_activities(): void
    {
        $router = Router::query()->create([
            'router_name' => 'Core',
            'location' => 'DC',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        $client = RouterClient::query()->create([
            'router_id' => $router->id,
            'ip_address' => '192.168.88.10',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'lease_status' => 'bound',
        ]);

        RouterClientActivity::query()->create([
            'router_client_id' => $client->id,
            'router_id' => $router->id,
            'domain' => 'old.example.com',
            'dst_address' => '1.2.3.4',
            'dst_port' => 443,
            'protocol' => 'tcp',
            'hit_count' => 1,
            'last_seen_at' => now()->subDays(9),
        ]);

        RouterClientActivity::query()->create([
            'router_client_id' => $client->id,
            'router_id' => $router->id,
            'domain' => 'new.example.com',
            'dst_address' => '5.6.7.8',
            'dst_port' => 443,
            'protocol' => 'tcp',
            'hit_count' => 1,
            'last_seen_at' => now()->subDay(),
        ]);

        $this->artisan('metrics:prune')->assertExitCode(0);

        $this->assertDatabaseMissing('router_client_activities', ['domain' => 'old.example.com']);
        $this->assertDatabaseHas('router_client_activities', ['domain' => 'new.example.com']);
    }

    public function test_global_client_lan_menu_shows_accessible_clients_and_enforces_rbac(): void
    {
        $admin = $this->createAdmin();

        $routerA = Router::query()->create([
            'router_name' => 'LADUTA',
            'location' => 'Serang',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);
        $routerB = Router::query()->create([
            'router_name' => 'Cabang-B',
            'location' => 'Cilegon',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        RouterClient::query()->create([
            'router_id' => $routerA->id,
            'ip_address' => '192.168.0.21',
            'mac_address' => 'AA:BB:CC:00:00:01',
            'hostname' => 'PC-Resepsionis',
            'lease_status' => 'bound',
            'bandwidth_limit' => '2M/2M',
        ]);
        RouterClient::query()->create([
            'router_id' => $routerB->id,
            'ip_address' => '10.10.0.50',
            'mac_address' => 'AA:BB:CC:00:00:02',
            'hostname' => 'PC-Cabang-B',
            'lease_status' => 'bound',
        ]);

        // Admin sees Client LAN link on dashboard and both routers' clients on /clients
        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('clients.index').'"', false)
            ->assertSee('Client LAN (1)');

        $this->actingAs($admin)
            ->get('/clients')
            ->assertOk()
            ->assertSee('PC-Resepsionis')
            ->assertSee('PC-Cabang-B');

        $this->actingAs($admin)
            ->get('/clients?filter=limited')
            ->assertOk()
            ->assertSee('PC-Resepsionis')
            ->assertDontSee('PC-Cabang-B');

        // Operator with view_clients on routerA only sees routerA client
        $operator = User::query()->create([
            'name' => 'Operator A',
            'email' => 'op-a@mikrotik.local',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_OPERATOR,
            'permissions' => ['view_dashboard', 'view_clients'],
        ]);
        $operator->routers()->attach($routerA->id);

        $this->actingAs($operator)
            ->get('/clients')
            ->assertOk()
            ->assertSee('PC-Resepsionis')
            ->assertDontSee('PC-Cabang-B');

        $this->actingAs($operator)
            ->get("/clients?router_id={$routerB->id}")
            ->assertForbidden();

        // Operator without view_clients gets 403 and no /clients nav link
        $noClientOperator = User::query()->create([
            'name' => 'Viewer Only',
            'email' => 'viewer-only@mikrotik.local',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_OPERATOR,
            'permissions' => ['view_dashboard'],
        ]);
        $noClientOperator->routers()->attach($routerA->id);

        $this->actingAs($noClientOperator)
            ->get('/')
            ->assertOk()
            ->assertDontSee('href="'.route('clients.index').'"', false);

        $this->actingAs($noClientOperator)
            ->get('/clients')
            ->assertForbidden();
    }
}
