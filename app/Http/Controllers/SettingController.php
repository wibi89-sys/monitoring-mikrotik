<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_settings'), 403);

        $settings = Setting::query()->pluck('value', 'key');
        $branding = Setting::branding();

        return view('settings.index', [
            'settings' => array_merge($branding, [
                'offline_timeout_minutes' => $settings->get('offline_timeout_minutes', '3'),
                'isp_down_threshold' => $settings->get('isp_down_threshold', '2'),
                'alert_cooldown_minutes' => $settings->get('alert_cooldown_minutes', '5'),
                'notification_channel' => $settings->get('notification_channel', 'none'),
                'fonnte_api_url' => $settings->get('fonnte_api_url', 'https://api.fonnte.com/send'),
                'fonnte_token' => $settings->get('fonnte_token', ''),
                'fonnte_target' => $settings->get('fonnte_target', ''),
                'telegram_bot_token' => $settings->get('telegram_bot_token', ''),
                'telegram_chat_id' => $settings->get('telegram_chat_id', ''),
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_settings'), 403);

        $brandingDefaults = Setting::brandingDefaults();

        $validated = $request->validate([
            'app_name' => ['nullable', 'string', 'max:80'],
            'app_tagline' => ['nullable', 'string', 'max:120'],
            'app_credit' => ['nullable', 'string', 'max:200'],
            'login_subtitle' => ['nullable', 'string', 'max:180'],
            'dashboard_title' => ['nullable', 'string', 'max:120'],
            'dashboard_subtitle' => ['nullable', 'string', 'max:200'],
            'offline_timeout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'isp_down_threshold' => ['nullable', 'integer', 'min:1', 'max:10'],
            'alert_cooldown_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'notification_channel' => ['required', 'in:none,fonnte,telegram,both'],
            'fonnte_api_url' => ['nullable', 'url', 'max:255'],
            'fonnte_token' => ['nullable', 'string', 'max:255'],
            'fonnte_target' => ['nullable', 'string', 'max:255'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            if (in_array($key, ['isp_down_threshold', 'alert_cooldown_minutes'], true) && $value === null) {
                continue;
            }

            if (in_array($key, ['app_name', 'dashboard_title'], true)) {
                $clean = trim((string) ($value ?? ''));
                Setting::setValue($key, $clean !== '' ? $clean : $brandingDefaults[$key]);

                continue;
            }

            Setting::setValue($key, $value ?? '');
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function testNotification(Request $request, NotificationService $notificationService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_settings'), 403);

        $channel = Setting::getValue('notification_channel', 'none');

        if ($channel === 'none') {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Channel notifikasi masih nonaktif (none). Pilih Fonnte, Telegram, atau Both lalu simpan terlebih dahulu.');
        }

        $appName = Setting::branding()['app_name'];
        $message = "[TEST] Notifikasi {$appName} terhubung dengan baik pada ".now()->format('Y-m-d H:i:s').'.';
        $sent = $notificationService->sendMessage($message, null, $user->whatsapp_number);

        if (! $sent) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Gagal mengirim notifikasi uji coba. Periksa token, URL webhook, atau nomor WA/chat ID tujuan.');
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Notifikasi uji coba berhasil dikirim!');
    }
}
