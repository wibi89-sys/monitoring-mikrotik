<?php

namespace App\Services;

use App\Models\AlertLog;
use App\Models\Router;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    /**
     * Check whether enough cooldown minutes have elapsed since the last alert.
     */
    public static function cooldownElapsed(?CarbonInterface $lastAlertedAt, int $cooldownMinutes): bool
    {
        if ($cooldownMinutes <= 0 || $lastAlertedAt === null) {
            return true;
        }

        return $lastAlertedAt->lte(now()->subMinutes($cooldownMinutes));
    }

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
        $alertLog->loadMissing('router');

        $sent = $this->sendMessage($alertLog->message, $alertLog->router);

        if ($sent && ! $alertLog->is_sent) {
            $alertLog->update(['is_sent' => true]);
        }

        return $sent;
    }

    /**
     * Dispatch a notification message via configured WhatsApp (Fonnte) and/or Telegram channels.
     */
    public function sendMessage(string $message, ?Router $router = null, ?string $extraWhatsappTarget = null): bool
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

        if ($sendFonnte && $this->sendViaFonnteTargets($settings->all(), $message, $router, $extraWhatsappTarget)) {
            $anySent = true;
        }

        if ($sendTelegram && $this->sendViaTelegram($settings->all(), $message)) {
            $anySent = true;
        }

        return $anySent;
    }

    /**
     * Send message to global Fonnte target and all authorized users' WhatsApp numbers for the router.
     *
     * @param  array<string, string|null>  $settings
     */
    private function sendViaFonnteTargets(
        array $settings,
        string $message,
        ?Router $router,
        ?string $extraWhatsappTarget,
    ): bool {
        $token = trim((string) ($settings['fonnte_token'] ?? ''));
        $url = trim((string) ($settings['fonnte_api_url'] ?? '')) ?: 'https://api.fonnte.com/send';

        if ($token === '') {
            return false;
        }

        $targets = [];
        $globalTarget = trim((string) ($settings['fonnte_target'] ?? ''));
        if ($globalTarget !== '') {
            $targets[] = $globalTarget;
        }

        if ($extraWhatsappTarget !== null && trim($extraWhatsappTarget) !== '') {
            $targets[] = trim($extraWhatsappTarget);
        }

        if ($router !== null) {
            $userNumbers = User::query()
                ->where('notify_whatsapp', true)
                ->whereNotNull('whatsapp_number')
                ->where('whatsapp_number', '!=', '')
                ->where(function ($query) use ($router): void {
                    $query->where('role', User::ROLE_ADMIN)
                        ->orWhereHas('routers', function ($routerQuery) use ($router): void {
                            $routerQuery->where('routers.id', $router->id);
                        });
                })
                ->pluck('whatsapp_number')
                ->all();

            foreach ($userNumbers as $number) {
                $trimmed = trim((string) $number);
                if ($trimmed !== '') {
                    $targets[] = $trimmed;
                }
            }
        }

        $uniqueTargets = array_values(array_unique($targets));
        if ($uniqueTargets === []) {
            return false;
        }

        $anySuccess = false;
        foreach ($uniqueTargets as $target) {
            if ($this->postFonnte($url, $token, $target, $message)) {
                $anySuccess = true;
            }
        }

        return $anySuccess;
    }

    private function postFonnte(string $url, string $token, string $target, string $message): bool
    {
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
                    'target' => $target,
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
