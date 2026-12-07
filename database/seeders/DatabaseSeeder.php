<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@mikrotik.local'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ],
        );

        $defaultSettings = array_merge([
            'offline_timeout_minutes' => '3',
            'isp_down_threshold' => '2',
            'alert_cooldown_minutes' => '5',
            'notification_channel' => 'none',
            'fonnte_api_url' => 'https://api.fonnte.com/send',
            'fonnte_token' => '',
            'fonnte_target' => '',
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
        ], Setting::brandingDefaults());

        foreach ($defaultSettings as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
