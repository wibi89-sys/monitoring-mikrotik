<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        ]);
    }

    public function test_unauthenticated_user_cannot_access_users_management(): void
    {
        $this->get('/users')->assertRedirect('/login');
        $this->post('/users', [])->assertRedirect('/login');
    }

    public function test_admin_can_list_search_create_update_and_delete_users(): void
    {
        $admin = $this->createAdmin();

        // Create new user
        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'Operator NOC',
                'email' => 'operator@mikrotik.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $operator = User::query()->where('email', 'operator@mikrotik.local')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $operator->password));

        // Search users
        $this->actingAs($admin)
            ->get('/users?q=Operator')
            ->assertStatus(200)
            ->assertSee('Operator NOC')
            ->assertDontSee('Administrator');

        // Update name/email without changing password
        $this->actingAs($admin)
            ->put("/users/{$operator->id}", [
                'name' => 'Operator Senior',
                'email' => 'operator2@mikrotik.local',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $operator->refresh();
        $this->assertSame('Operator Senior', $operator->name);
        $this->assertSame('operator2@mikrotik.local', $operator->email);
        $this->assertTrue(Hash::check('secret123', $operator->password));

        // Update password
        $this->actingAs($admin)
            ->put("/users/{$operator->id}", [
                'name' => 'Operator Senior',
                'email' => 'operator2@mikrotik.local',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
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
}
