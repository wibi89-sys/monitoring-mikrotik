<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngestRequest;
use App\Models\AlertLog;
use App\Models\Router;
use App\Models\RouterClient;
use App\Models\RouterClientActivity;
use App\Models\RouterHost;
use App\Models\RouterIsp;
use App\Models\Setting;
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
     * Store incoming router metrics, ISP statuses, static host checks, and DHCP client telemetry.
     */
    public function store(IngestRequest $request): JsonResponse
    {
        /** @var Router $router */
        $router = $request->attributes->get('router');
        $validated = $request->validated();
        $now = now();
        $publicIp = $request->ip();

        $downThreshold = max(1, (int) Setting::getValue('isp_down_threshold', 1));
        $cooldownMinutes = max(0, (int) Setting::getValue('alert_cooldown_minutes', 0));

        /** @var list<AlertLog> $alertsToSend */
        $alertsToSend = DB::transaction(function () use ($router, $validated, $now, $publicIp, $downThreshold, $cooldownMinutes): array {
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
            $shouldAlertOnline = $wasOffline
                && NotificationService::cooldownElapsed($router->last_alerted_at, $cooldownMinutes);

            $router->update([
                'board_name' => $validated['board_name'] ?? $router->board_name,
                'ros_version' => $validated['ros_version'] ?? $router->ros_version,
                'serial_number' => $validated['serial_number'] ?? $router->serial_number,
                'public_ip' => $publicIp,
                'last_seen' => $now,
                'status' => 'online',
                'last_alerted_at' => $shouldAlertOnline ? $now : $router->last_alerted_at,
            ]);

            if ($shouldAlertOnline) {
                $alerts[] = AlertLog::query()->create([
                    'router_id' => $router->id,
                    'alert_type' => 'router_online',
                    'message' => "[ROUTER ONLINE] {$router->router_name} ({$router->location}) kembali online. IP: {$publicIp}.",
                    'is_sent' => false,
                ]);
            }

            $alerts = array_merge($alerts, $this->syncIsps($router, $validated, $now, $downThreshold, $cooldownMinutes));
            $alerts = array_merge($alerts, $this->syncHosts($router, $validated, $now, $downThreshold, $cooldownMinutes));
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

        $watchHosts = $router->hosts()
            ->where('is_active', true)
            ->pluck('ip_address')
            ->values()
            ->all();

        $clientLimits = $router->clients()
            ->where('is_blocked', false)
            ->whereNotNull('bandwidth_limit')
            ->where('bandwidth_limit', '!=', '')
            ->get(['ip_address', 'bandwidth_limit'])
            ->map(fn (RouterClient $c): array => [
                'ip' => $c->ip_address,
                'max_limit' => $c->bandwidth_limit,
            ])
            ->values()
            ->all();

        return response()->json([
            'status' => 'ok',
            'router_id' => $router->id,
            'recorded_at' => $now->toIso8601String(),
            'blocked_ips' => $blockedIps,
            'watch_hosts' => $watchHosts,
            'client_limits' => $clientLimits,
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
     * @return list<AlertLog>
     */
    private function syncIsps(
        Router $router,
        array $validated,
        CarbonInterface $now,
        int $downThreshold,
        int $cooldownMinutes,
    ): array {
        $alerts = [];

        foreach ($validated['isps'] ?? [] as $ispData) {
            $existingIsp = RouterIsp::query()
                ->where('router_id', $router->id)
                ->where('isp_label', $ispData['label'])
                ->where('interface_name', $ispData['interface'])
                ->first();

            $latencyMs = $ispData['latency_ms'] ?? null;
            $newStatus = $ispData['status'];
            $prevFailures = $existingIsp?->consecutive_failures ?? 0;
            $lastAlertedAt = $existingIsp?->last_alerted_at;

            [$nextFailures, $nextAlertedAt, $alertType] = $this->evaluateAntiFlapping(
                existingStatus: $existingIsp?->status,
                newStatus: $newStatus,
                prevFailures: $prevFailures,
                lastAlertedAt: $lastAlertedAt,
                downThreshold: $downThreshold,
                cooldownMinutes: $cooldownMinutes,
                now: $now,
                downType: 'isp_down',
                upType: 'isp_up',
            );

            if ($alertType !== null) {
                $statusLabel = strtoupper($newStatus);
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
                    'status' => $newStatus,
                    'consecutive_failures' => $nextFailures,
                    'last_alerted_at' => $nextAlertedAt,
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
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<AlertLog>
     */
    private function syncHosts(
        Router $router,
        array $validated,
        CarbonInterface $now,
        int $downThreshold,
        int $cooldownMinutes,
    ): array {
        if (! array_key_exists('hosts', $validated) || ! is_array($validated['hosts'])) {
            return [];
        }

        $alerts = [];

        foreach ($validated['hosts'] as $hostData) {
            $host = RouterHost::query()
                ->where('router_id', $router->id)
                ->where('ip_address', $hostData['ip_address'])
                ->first();

            if ($host === null) {
                continue;
            }

            $newStatus = $hostData['status'];
            $latencyMs = $hostData['latency_ms'] ?? null;

            [$nextFailures, $nextAlertedAt, $alertType] = $this->evaluateAntiFlapping(
                existingStatus: $host->status === 'unknown' ? null : $host->status,
                newStatus: $newStatus,
                prevFailures: $host->consecutive_failures,
                lastAlertedAt: $host->last_alerted_at,
                downThreshold: $downThreshold,
                cooldownMinutes: $cooldownMinutes,
                now: $now,
                downType: 'host_down',
                upType: 'host_up',
            );

            if ($alertType !== null) {
                $statusLabel = strtoupper($newStatus);
                $latencyInfo = $latencyMs !== null ? " ({$latencyMs} ms)" : '';
                $alerts[] = AlertLog::query()->create([
                    'router_id' => $router->id,
                    'alert_type' => $alertType,
                    'message' => "[HOST {$statusLabel}] {$router->router_name} - {$host->name} ({$host->ip_address}) status {$statusLabel}{$latencyInfo}.",
                    'is_sent' => false,
                ]);
            }

            $host->update([
                'status' => $newStatus,
                'latency_ms' => $latencyMs,
                'consecutive_failures' => $nextFailures,
                'last_alerted_at' => $nextAlertedAt,
                'last_checked_at' => $now,
            ]);
        }

        return $alerts;
    }

    /**
     * Shared anti-flapping and cooldown evaluation for ISPs and static hosts.
     *
     * @return array{0: int, 1: CarbonInterface|null, 2: string|null}
     */
    private function evaluateAntiFlapping(
        ?string $existingStatus,
        string $newStatus,
        int $prevFailures,
        ?CarbonInterface $lastAlertedAt,
        int $downThreshold,
        int $cooldownMinutes,
        CarbonInterface $now,
        string $downType,
        string $upType,
    ): array {
        if ($newStatus === 'down') {
            $nextFailures = min(255, $prevFailures + 1);
            $canAlert = $existingStatus !== null
                && $nextFailures === $downThreshold
                && NotificationService::cooldownElapsed($lastAlertedAt, $cooldownMinutes);

            return [
                $nextFailures,
                $canAlert ? $now : $lastAlertedAt,
                $canAlert ? $downType : null,
            ];
        }

        // Recovery to 'up': only alert if a down alert was previously triggered (prevFailures >= threshold)
        $canAlertUp = $existingStatus === 'down'
            && $prevFailures >= $downThreshold
            && NotificationService::cooldownElapsed($lastAlertedAt, $cooldownMinutes);

        return [
            0,
            $canAlertUp ? $now : $lastAlertedAt,
            $canAlertUp ? $upType : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncClients(Router $router, array $validated, CarbonInterface $now): void
    {
        $hasAppliedList = array_key_exists('applied_blocked_ips', $validated)
            && is_array($validated['applied_blocked_ips']);
        $appliedBlockedIps = $hasAppliedList ? $validated['applied_blocked_ips'] : [];

        $hasAppliedLimits = array_key_exists('applied_limits', $validated)
            && is_array($validated['applied_limits']);
        $appliedLimitsByIp = [];
        if ($hasAppliedLimits) {
            foreach ($validated['applied_limits'] as $item) {
                $appliedLimitsByIp[$item['ip']] = $item['max_limit'];
            }
        }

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

                if ($hasAppliedLimits) {
                    $appliedMax = $appliedLimitsByIp[$client->ip_address] ?? null;
                    $client->update([
                        'limit_applied' => $this->bandwidthLimitsMatch($appliedMax, $client->bandwidth_limit),
                    ]);
                }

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
        } else {
            if ($hasAppliedList) {
                $router->clients()->get()->each(function (RouterClient $client) use ($appliedBlockedIps): void {
                    $client->update([
                        'blocked_applied' => in_array($client->ip_address, $appliedBlockedIps, true),
                    ]);
                });
            }

            if ($hasAppliedLimits) {
                $router->clients()->get()->each(function (RouterClient $client) use ($appliedLimitsByIp): void {
                    $appliedMax = $appliedLimitsByIp[$client->ip_address] ?? null;
                    $client->update([
                        'limit_applied' => $this->bandwidthLimitsMatch($appliedMax, $client->bandwidth_limit),
                    ]);
                });
            }
        }
    }

    private function bandwidthLimitsMatch(?string $applied, ?string $desired): bool
    {
        if ($desired === null || $desired === '' || $applied === null || $applied === '') {
            return false;
        }

        if (strcasecmp($applied, $desired) === 0) {
            return true;
        }

        return $this->parseLimitPair($applied) === $this->parseLimitPair($desired);
    }

    /**
     * Normalize RouterOS max-limit strings (e.g. "2M/5M" or "2000000/5000000") to [up, down] bps.
     *
     * @return array{int, int}|null
     */
    private function parseLimitPair(string $limit): ?array
    {
        if (! str_contains($limit, '/')) {
            return null;
        }

        [$up, $down] = explode('/', trim($limit), 2);
        $upBps = $this->parseRateToBps($up);
        $downBps = $this->parseRateToBps($down);

        if ($upBps === null || $downBps === null) {
            return null;
        }

        return [$upBps, $downBps];
    }

    private function parseRateToBps(string $rate): ?int
    {
        if (! preg_match('/^(\d+)([kKmMgG]?)$/', trim($rate), $matches)) {
            return null;
        }

        $value = (int) $matches[1];
        $unit = strtolower($matches[2]);

        return match ($unit) {
            'k' => $value * 1000,
            'm' => $value * 1000000,
            'g' => $value * 1000000000,
            default => $value,
        };
    }
}
