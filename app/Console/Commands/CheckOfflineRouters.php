<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Models\Setting;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckOfflineRouters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'routers:check-offline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark online routers as offline when last_seen exceeds offline_timeout_minutes and send alerts';

    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService): int
    {
        $timeoutMinutes = max(1, (int) Setting::getValue('offline_timeout_minutes', 3));
        $cooldownMinutes = max(0, (int) Setting::getValue('alert_cooldown_minutes', 0));
        $cutoff = now()->subMinutes($timeoutMinutes);

        $staleRouters = Router::query()
            ->where('status', 'online')
            ->where(function ($query) use ($cutoff): void {
                $query->whereNull('last_seen')
                    ->orWhere('last_seen', '<', $cutoff);
            })
            ->get();

        foreach ($staleRouters as $router) {
            $canAlert = NotificationService::cooldownElapsed($router->last_alerted_at, $cooldownMinutes);
            $router->update([
                'status' => 'offline',
                'last_alerted_at' => $canAlert ? now() : $router->last_alerted_at,
            ]);

            if ($canAlert) {
                $lastSeenText = $router->last_seen?->toDateTimeString() ?? 'never';
                $message = "[ROUTER OFFLINE] {$router->router_name} ({$router->location}) terdeteksi offline. Terakhir terlihat: {$lastSeenText}.";

                $notificationService->createAndSendAlert($router, 'router_offline', $message);
            }
        }

        $this->info("Checked offline routers: {$staleRouters->count()} marked offline.");

        return self::SUCCESS;
    }
}
