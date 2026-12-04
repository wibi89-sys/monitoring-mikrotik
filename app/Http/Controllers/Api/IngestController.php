<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngestRequest;
use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterClient;
use App\Models\RouterClientActivity;
use App\Models\RouterIsp;
use App\Services\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class IngestController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Store incoming router metrics, ISP statuses, and optional DHCP client telemetry.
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

            $this->syncClients($router, $validated, $now);

            return $alerts;
        });

        foreach ($alertsToSend as $alertLog) {
            $this->notificationService->sendAlert($alertLog);
        }

        $blockedIps = $router->clients()
            ->where('is_blocked', true)
            ->pluck('ip_address')
            ->values()
            ->all();

        return response()->json([
            'status' => 'ok',
            'router_id' => $router->id,
            'recorded_at' => $now->toIso8601String(),
            'blocked_ips' => $blockedIps,
        ]);
    }

    /**
     * Return comma-separated IPs of blocked clients for easy MikroTik RouterOS sync.
     */
    public function blockedClients(Request $request): Response
    {
        /** @var Router $router */
        $router = $request->attributes->get('router');

        $ips = $router->clients()
            ->where('is_blocked', true)
            ->pluck('ip_address')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return response(implode(',', $ips), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncClients(Router $router, array $validated, CarbonInterface $now): void
    {
        $hasAppliedList = array_key_exists('applied_blocked_ips', $validated)
            && is_array($validated['applied_blocked_ips']);
        $appliedBlockedIps = $hasAppliedList ? $validated['applied_blocked_ips'] : [];

        if (array_key_exists('clients', $validated) && is_array($validated['clients'])) {
            $incomingMacs = [];

            foreach ($validated['clients'] as $clientData) {
                $mac = strtoupper(trim($clientData['mac_address']));
                $incomingMacs[] = $mac;

                $attributes = [
                    'ip_address' => $clientData['ip_address'],
                    'hostname' => ($clientData['hostname'] ?? '') !== '' ? $clientData['hostname'] : null,
                    'comment' => ($clientData['comment'] ?? '') !== '' ? $clientData['comment'] : null,
                    'dhcp_server' => ($clientData['dhcp_server'] ?? '') !== '' ? $clientData['dhcp_server'] : null,
                    'lease_status' => $clientData['status'],
                    'expires_after' => $clientData['expires_after'] ?? null,
                    'active_connections' => $clientData['active_connections'] ?? 0,
                    'last_seen' => $clientData['status'] === 'bound' ? $now : null,
                ];

                if ($attributes['last_seen'] === null) {
                    unset($attributes['last_seen']);
                }

                if ($hasAppliedList) {
                    $attributes['blocked_applied'] = in_array($clientData['ip_address'], $appliedBlockedIps, true);
                }

                $client = RouterClient::query()->updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'mac_address' => $mac,
                    ],
                    $attributes,
                );

                foreach ($clientData['activities'] ?? [] as $activityData) {
                    $dstPort = $activityData['dst_port'] ?? null;
                    $protocol = strtolower(trim((string) ($activityData['protocol'] ?? 'tcp'))) ?: 'tcp';
                    $domain = ($activityData['domain'] ?? '') !== '' ? $activityData['domain'] : null;

                    $existingActivity = RouterClientActivity::query()
                        ->where('router_client_id', $client->id)
                        ->where('dst_address', $activityData['dst_address'])
                        ->where('dst_port', $dstPort)
                        ->where('protocol', $protocol)
                        ->first();

                    if ($existingActivity !== null) {
                        $existingActivity->update([
                            'domain' => $domain ?? $existingActivity->domain,
                            'hit_count' => $existingActivity->hit_count + 1,
                            'last_seen_at' => $now,
                        ]);
                    } else {
                        RouterClientActivity::query()->create([
                            'router_client_id' => $client->id,
                            'router_id' => $router->id,
                            'domain' => $domain,
                            'dst_address' => $activityData['dst_address'],
                            'dst_port' => $dstPort,
                            'protocol' => $protocol,
                            'hit_count' => 1,
                            'last_seen_at' => $now,
                        ]);
                    }
                }
            }

            if (count($incomingMacs) > 0) {
                $router->clients()
                    ->whereNotIn('mac_address', $incomingMacs)
                    ->update([
                        'lease_status' => 'offline',
                        'active_connections' => 0,
                    ]);
            }
        } elseif ($hasAppliedList) {
            $router->clients()->get()->each(function (RouterClient $client) use ($appliedBlockedIps): void {
                $client->update([
                    'blocked_applied' => in_array($client->ip_address, $appliedBlockedIps, true),
                ]);
            });
        }
    }
}
