<?php

namespace Tests\Feature;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterIsp;
use App\Models\RouterMetric;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebDashboardTest extends TestCase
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

    public function test_admin_can_login_and_logout(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'admin123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_dashboard_and_status_api_render_router_data(): void
    {
        $admin = $this->createAdmin();

        $router = Router::query()->create([
            'router_name' => 'Cabang-Surabaya',
            'location' => 'Surabaya',
            'api_token' => Router::generateApiToken(),
            'board_name' => 'RB5009UG+S+',
            'ros_version' => '7.18',
            'status' => 'online',
            'last_seen' => now(),
        ]);

        RouterMetric::query()->create([
            'router_id' => $router->id,
            'cpu_load' => 35,
            'free_memory' => 500_000_000,
            'total_memory' => 1_000_000_000,
            'uptime' => '5d12h',
            'rx_bps' => 25_000_000,
            'tx_bps' => 10_000_000,
            'recorded_at' => now(),
        ]);

        RouterIsp::query()->create([
            'router_id' => $router->id,
            'isp_label' => 'ISP-1',
            'interface_name' => 'ether1',
            'ping_target' => '8.8.8.8',
            'latency_ms' => 12,
            'status' => 'up',
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Cabang-Surabaya')
            ->assertSee('ISP-1');

        $this->actingAs($admin)
            ->getJson('/api/dashboard-status')
            ->assertStatus(200)
            ->assertJsonPath('summary.total_routers', 1)
            ->assertJsonPath('summary.online_routers', 1)
            ->assertJsonPath('summary.offline_routers', 0)
            ->assertJsonPath('summary.isp_down_count', 0)
            ->assertJsonPath('routers.0.router_name', 'Cabang-Surabaya')
            ->assertJsonPath('routers.0.cpu_load', 35)
            ->assertJsonPath('routers.0.ram_percent', 50);
    }

    public function test_router_crud_token_regeneration_and_detail_page(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post('/routers', [
            'router_name' => 'Router-Bandung',
            'location' => 'Bandung',
        ])->assertRedirect('/routers');

        $router = Router::query()->where('router_name', 'Router-Bandung')->firstOrFail();
        $oldToken = $router->api_token;
        $this->assertSame(64, strlen($oldToken));

        $this->actingAs($admin)->get('/routers')
            ->assertStatus(200)
            ->assertSee($oldToken);

        $this->actingAs($admin)->post("/routers/{$router->id}/regenerate-token")
            ->assertRedirect('/routers');

        $router->refresh();
        $this->assertNotSame($oldToken, $router->api_token);
        $this->assertSame(64, strlen($router->api_token));

        AlertLog::query()->create([
            'router_id' => $router->id,
            'alert_type' => 'router_online',
            'message' => 'Router online test',
            'is_sent' => true,
        ]);

        $this->actingAs($admin)->get("/routers/{$router->id}")
            ->assertStatus(200)
            ->assertSee('Router-Bandung')
            ->assertSee('Router online test');

        $this->actingAs($admin)->put("/routers/{$router->id}", [
            'router_name' => 'Router-Bandung-Updated',
            'location' => 'Bandung Timur',
        ])->assertRedirect('/routers');

        $this->assertDatabaseHas('routers', [
            'id' => $router->id,
            'router_name' => 'Router-Bandung-Updated',
            'location' => 'Bandung Timur',
        ]);

        $this->actingAs($admin)->delete("/routers/{$router->id}")
            ->assertRedirect('/routers');

        $this->assertDatabaseMissing('routers', ['id' => $router->id]);
    }

    public function test_settings_update_and_test_notification(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $admin = $this->createAdmin();

        $this->actingAs($admin)->put('/settings', [
            'offline_timeout_minutes' => 5,
            'notification_channel' => 'fonnte',
            'fonnte_api_url' => 'https://api.fonnte.com/send',
            'fonnte_token' => 'secret-token',
            'fonnte_target' => '6281234567890',
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
        ])->assertRedirect('/settings');

        $this->assertSame('5', Setting::getValue('offline_timeout_minutes'));
        $this->assertSame('fonnte', Setting::getValue('notification_channel'));

        $this->actingAs($admin)->post('/settings/test-notification')
            ->assertRedirect('/settings')
            ->assertSessionHas('success');

        Http::assertSentCount(1);
    }

    public function test_application_branding_and_texts_can_be_customized_from_settings(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->put('/settings', [
            'app_name' => 'Ditjenpas NetWatch',
            'app_tagline' => 'Sistem Monitoring Jaringan Kanwil',
            'app_credit' => '© 2026 Tim IT Ditjenpas Banten',
            'login_subtitle' => 'Silakan masuk menggunakan akun NOC resmi',
            'dashboard_title' => 'Pusat Pantau Router Banten',
            'dashboard_subtitle' => 'Pantauan realtime seluruh UPT & cabang',
            'offline_timeout_minutes' => 3,
            'isp_down_threshold' => 2,
            'alert_cooldown_minutes' => 5,
            'notification_channel' => 'none',
        ])->assertRedirect('/settings');

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Ditjenpas NetWatch')
            ->assertSee('Sistem Monitoring Jaringan Kanwil')
            ->assertSee('© 2026 Tim IT Ditjenpas Banten')
            ->assertSee('Pusat Pantau Router Banten')
            ->assertSee('Pantauan realtime seluruh UPT & cabang');

        $this->post('/logout');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Ditjenpas NetWatch')
            ->assertSee('Silakan masuk menggunakan akun NOC resmi')
            ->assertSee('© 2026 Tim IT Ditjenpas Banten');
    }
}
