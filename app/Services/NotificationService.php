<?php

namespace App\Services;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    /**
     * Record an alert log entry and attempt to send its notification.
     */
    public function createAndSendAlert(Router $router, string $alertType, string $message): AlertLog
    {
        $alertLog = AlertLog::query()->create([
            'router_id' => $router->id,
            'alert_type' => $alertType,
            'message' => $message,
            'is_sent' => false,
        ]);

        $this->sendAlert($alertLog);

        return $alertLog;
    }

    /**
     * Send notification for an existing AlertLog and mark it as sent on success.
     */
    public function sendAlert(AlertLog $alertLog): bool
    {
        $sent = $this->sendMessage($alertLog->message);

        if ($sent && ! $alertLog->is_sent) {
            $alertLog->update(['is_sent' => true]);
        }

        return $sent;
    }

    /**
     * Dispatch a notification message via configured WhatsApp (Fonnte) and/or Telegram channels.
     */
    public function sendMessage(string $message): bool
    {
        $settings = Setting::query()
            ->whereIn('key', [
                'notification_channel',
                'fonnte_api_url',
                'fonnte_token',
                'fonnte_target',
                'telegram_bot_token',
                'telegram_chat_id',
            ])
            ->pluck('value', 'key');

        $channel = strtolower(trim((string) ($settings->get('notification_channel') ?? '')));

        if ($channel === 'none') {
            return false;
        }

        $sendFonnte = in_array($channel, ['fonnte', 'whatsapp', 'both', ''], true);
        $sendTelegram = in_array($channel, ['telegram', 'both', ''], true);

        $anySent = false;

        if ($sendFonnte && $this->sendViaFonnte($settings->all(), $message)) {
            $anySent = true;
        }

        if ($sendTelegram && $this->sendViaTelegram($settings->all(), $message)) {
            $anySent = true;
        }

        return $anySent;
    }

    /**
     * @param  array<string, string|null>  $settings
     */
    private function sendViaFonnte(array $settings, string $message): bool
    {
        $token = trim((string) ($settings['fonnte_token'] ?? ''));
        $target = trim((string) ($settings['fonnte_target'] ?? ''));
        $url = trim((string) ($settings['fonnte_api_url'] ?? '')) ?: 'https://api.fonnte.com/send';

        if ($token === '' || $target === '') {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->post($url, [
                    'target' => $target,
                    'message' => $message,
                ]);

            if (! $response->successful()) {
                Log::warning('Fonnte notification failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Fonnte notification error: '.$e->getMessage());

            return false;
        }
    }

    /**
     * @param  array<string, string|null>  $settings
     */
    private function sendViaTelegram(array $settings, string $message): bool
    {
        $botToken = trim((string) ($settings['telegram_bot_token'] ?? ''));
        $chatId = trim((string) ($settings['telegram_chat_id'] ?? ''));

        if ($botToken === '' || $chatId === '') {
            return false;
        }

        try {
            $response = Http::timeout(10)->post(
                "https://api.telegram.org/bot{$botToken}/sendMessage",
                [
                    'chat_id' => $chatId,
                    'text' => $message,
                ],
            );

            if (! $response->successful()) {
                Log::warning('Telegram notification failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Telegram notification error: '.$e->getMessage());

            return false;
        }
    }
}
