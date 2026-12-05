<?php

namespace Tests\Feature;

use App\Models\Router;
use App\Models\RouterClient;
use App\Models\Setting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Administrator',
            'email' => 'admin@mikrotik.local',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
            'whatsapp_number' => '628111111111',
            'notify_whatsapp' => true,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_users_management(): void
    {
        $this->get('/users')->assertRedirect('/login');
        $this->post('/users', [])->assertRedirect('/login');
    }

    public function test_admin_can_list_search_create_update_and_delete_users_with_rbac_and_whatsapp(): void
    {
        $admin = $this->createAdmin();

        $routerA = Router::query()->create([
            'router_name' => 'Router-Cabang-A',
            'location' => 'Serang',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        $routerB = Router::query()->create([
            'router_name' => 'Router-Cabang-B',
            'location' => 'Tangerang',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        // Create operator assigned to Router A only
        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'Operator NOC',
                'email' => 'operator@mikrotik.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => User::ROLE_OPERATOR,
                'whatsapp_number' => '081234567890',
                'notify_whatsapp' => '1',
                'router_ids' => [$routerA->id],
                'permissions' => ['view_dashboard', 'view_clients'],
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $operator = User::query()->where('email', 'operator@mikrotik.local')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $operator->password));
        $this->assertSame('6281234567890', $operator->whatsapp_number);
        $this->assertTrue($operator->notify_whatsapp);
        $this->assertTrue($operator->canAccessRouter($routerA));
        $this->assertFalse($operator->canAccessRouter($routerB));

        // Search users
        $this->actingAs($admin)
            ->get('/users?q=Operator')
            ->assertStatus(200)
            ->assertSee('Operator NOC')
            ->assertSee('Router-Cabang-A')
            ->assertDontSee('admin@mikrotik.local');

        // Update name/email without changing password
        $this->actingAs($admin)
            ->put("/users/{$operator->id}", [
                'name' => 'Operator Senior',
                'email' => 'operator2@mikrotik.local',
                'password' => '',
                'password_confirmation' => '',
                'role' => User::ROLE_OPERATOR,
                'whatsapp_number' => '628987654321',
                'notify_whatsapp' => '1',
                'router_ids' => [$routerA->id],
                'permissions' => ['view_dashboard', 'view_clients'],
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $operator->refresh();
        $this->assertSame('Operator Senior', $operator->name);
        $this->assertSame('operator2@mikrotik.local', $operator->email);
        $this->assertSame('628987654321', $operator->whatsapp_number);
        $this->assertTrue(Hash::check('secret123', $operator->password));

        // Update password
        $this->actingAs($admin)
            ->put("/users/{$operator->id}", [
                'name' => 'Operator Senior',
                'email' => 'operator2@mikrotik.local',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
                'role' => User::ROLE_OPERATOR,
                'whatsapp_number' => '628987654321',
                'notify_whatsapp' => '1',
                'router_ids' => [$routerA->id],
                'permissions' => ['view_dashboard', 'view_clients'],
            ])
            ->assertRedirect('/users');

        $this->assertTrue(Hash::check('newpass123', $operator->fresh()->password));

        // Cannot delete own logged-in account
        $this->actingAs($admin)
            ->delete("/users/{$admin->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Can delete other user account
        $this->actingAs($admin)
            ->delete("/users/{$operator->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
    }

    public function test_operator_only_sees_assigned_routers_and_permitted_actions(): void
    {
        $routerA = Router::query()->create([
            'router_name' => 'Router-A',
            'location' => 'Lokasi A',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        $routerB = Router::query()->create([
            'router_name' => 'Router-B',
            'location' => 'Lokasi B',
            'api_token' => Router::generateApiToken(),
            'status' => 'offline',
        ]);

        $clientA = RouterClient::query()->create([
            'router_id' => $routerA->id,
            'ip_address' => '192.168.88.20',
            'mac_address' => 'AA:BB:CC:00:00:01',
            'lease_status' => 'bound',
        ]);

        $operator = User::query()->create([
            'name' => 'Operator A',
            'email' => 'opa@mikrotik.local',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_OPERATOR,
            'permissions' => ['view_dashboard', 'view_clients'],
        ]);
        $operator->routers()->attach($routerA->id);

        // Dashboard & status API only show Router A
        $this->actingAs($operator)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Router-A')
            ->assertDontSee('Router-B');

        $this->actingAs($operator)
            ->getJson('/api/dashboard-status')
            ->assertStatus(200)
            ->assertJsonPath('summary.total_routers', 1)
            ->assertJsonPath('summary.online_routers', 1)
            ->assertJsonPath('summary.offline_routers', 0)
            ->assertJsonCount(1, 'routers');

        // Can access Router A & its clients, cannot access Router B
        $this->actingAs($operator)->get("/routers/{$routerA->id}")->assertStatus(200);
        $this->actingAs($operator)->get("/routers/{$routerA->id}/clients")->assertStatus(200);
        $this->actingAs($operator)->get("/routers/{$routerB->id}")->assertStatus(403);
        $this->actingAs($operator)->get("/routers/{$routerB->id}/clients")->assertStatus(403);

        // Cannot block clients, manage routers, manage settings, or manage users
        $this->actingAs($operator)->post("/routers/{$routerA->id}/clients/{$clientA->id}/toggle-block")->assertStatus(403);
        $this->actingAs($operator)->post('/routers', ['router_name' => 'X', 'location' => 'Y'])->assertStatus(403);
        $this->actingAs($operator)->get('/settings')->assertStatus(403);
        $this->actingAs($operator)->get('/users')->assertStatus(403);
    }

    public function test_whatsapp_notifications_are_sent_only_to_authorized_users_for_router(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        Setting::setValue('notification_channel', 'fonnte');
        Setting::setValue('fonnte_api_url', 'https://api.fonnte.com/send');
        Setting::setValue('fonnte_token', 'fonnte-secret');
        Setting::setValue('fonnte_target', '');

        $routerA = Router::query()->create([
            'router_name' => 'Router-A',
            'location' => 'Cabang A',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        $routerB = Router::query()->create([
            'router_name' => 'Router-B',
            'location' => 'Cabang B',
            'api_token' => Router::generateApiToken(),
            'status' => 'online',
        ]);

        $this->createAdmin(); // whatsapp: 628111111111

        $opA = User::query()->create([
            'name' => 'Op A',
            'email' => 'opa@mikrotik.local',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_OPERATOR,
            'whatsapp_number' => '628222222222',
            'notify_whatsapp' => true,
        ]);
        $opA->routers()->attach($routerA->id);

        $opB = User::query()->create([
            'name' => 'Op B',
            'email' => 'opb@mikrotik.local',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_OPERATOR,
            'whatsapp_number' => '628333333333',
            'notify_whatsapp' => true,
        ]);
        $opB->routers()->attach($routerB->id);

        $alert = app(NotificationService::class)->createAndSendAlert(
            $routerA,
            'router_offline',
            'Router-A offline!',
        );

        $this->assertTrue($alert->fresh()->is_sent);

        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => $req['target'] === '628111111111');
        Http::assertSent(fn ($req) => $req['target'] === '628222222222');
        Http::assertNotSent(fn ($req) => $req['target'] === '628333333333');
    }
}
