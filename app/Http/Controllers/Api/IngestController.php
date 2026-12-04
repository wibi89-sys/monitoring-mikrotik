<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngestRequest;
use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterIsp;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class IngestController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Store incoming router metrics and ISP statuses from a MikroTik router.
     */
    public function store(IngestRequest $request): JsonResponse
    {
        /** @var Router $router */
        $router = $request->attributes->get('router');
        $validated = $request->validated();
        $now = now();
        $publicIp = $request->ip();

        /** @var list<AlertLog> $alertsToSend */
        $alertsToSend = DB::transaction(function () use ($router, $validated, $now, $publicIp): array {
            $alerts = [];

            $router->metrics()->create([
                'cpu_load' => $validated['cpu_load'],
                'free_memory' => $validated['free_memory'],
                'total_memory' => $validated['total_memory'],
                'uptime' => $validated['uptime'],
                'rx_bps' => $validated['wan_rx_bps'],
                'tx_bps' => $validated['wan_tx_bps'],
                'recorded_at' => $now,
            ]);

            $wasOffline = $router->status === 'offline';

            $router->update([
                'board_name' => $validated['board_name'] ?? $router->board_name,
                'ros_version' => $validated['ros_version'] ?? $router->ros_version,
                'serial_number' => $validated['serial_number'] ?? $router->serial_number,
                'public_ip' => $publicIp,
                'last_seen' => $now,
                'status' => 'online',
            ]);

            if ($wasOffline) {
                $alerts[] = AlertLog::query()->create([
                    'router_id' => $router->id,
                    'alert_type' => 'router_online',
                    'message' => "[ROUTER ONLINE] {$router->router_name} ({$router->location}) kembali online. IP: {$publicIp}.",
                    'is_sent' => false,
                ]);
            }

            foreach ($validated['isps'] ?? [] as $ispData) {
                $existingIsp = RouterIsp::query()
                    ->where('router_id', $router->id)
                    ->where('isp_label', $ispData['label'])
                    ->where('interface_name', $ispData['interface'])
                    ->first();

                $latencyMs = $ispData['latency_ms'] ?? null;

                if ($existingIsp !== null && $existingIsp->status !== $ispData['status']) {
                    $alertType = $ispData['status'] === 'down' ? 'isp_down' : 'isp_up';
                    $statusLabel = strtoupper($ispData['status']);
                    $latencyInfo = $latencyMs !== null ? " ({$latencyMs} ms)" : '';

                    $alerts[] = AlertLog::query()->create([
                        'router_id' => $router->id,
                        'alert_type' => $alertType,
                        'message' => "[ISP {$statusLabel}] {$router->router_name} ({$router->location}) - {$ispData['label']} ({$ispData['interface']}) status {$statusLabel} ke {$ispData['ping_target']}{$latencyInfo}.",
                        'is_sent' => false,
                    ]);
                }

                RouterIsp::query()->updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'isp_label' => $ispData['label'],
                        'interface_name' => $ispData['interface'],
                    ],
                    [
                        'gateway_ip' => $ispData['gateway_ip'] ?? $existingIsp?->gateway_ip,
                        'ping_target' => $ispData['ping_target'],
                        'latency_ms' => $latencyMs,
                        'status' => $ispData['status'],
                    ],
                );
            }

            if (array_key_exists('isps', $validated) && is_array($validated['isps']) && count($validated['isps']) > 0) {
                $incomingKeys = collect($validated['isps'])
                    ->map(fn (array $isp): string => $isp['label'].'|'.$isp['interface'])
                    ->all();

                $router->isps()
                    ->get()
                    ->each(function (RouterIsp $existing) use ($incomingKeys): void {
                        if (! in_array($existing->isp_label.'|'.$existing->interface_name, $incomingKeys, true)) {
                            $existing->delete();
                        }
                    });
            }

            return $alerts;
        });

        foreach ($alertsToSend as $alertLog) {
            $this->notificationService->sendAlert($alertLog);
        }

        return response()->json([
            'status' => 'ok',
            'router_id' => $router->id,
            'recorded_at' => $now->toIso8601String(),
        ]);
    }
}
