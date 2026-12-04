<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\RouterIsp;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.index', $this->buildDashboardData());
    }

    public function status(): JsonResponse
    {
        return response()->json($this->buildDashboardData());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(): array
    {
        $routers = Router::query()
            ->with(['latestMetric', 'isps'])
            ->orderByRaw("CASE WHEN status = 'offline' THEN 0 ELSE 1 END")
            ->orderBy('router_name')
            ->get();

        $routerRows = $routers->map(function (Router $router): array {
            $metric = $router->latestMetric;
            $ramPercent = ($metric !== null && $metric->total_memory > 0)
                ? round((($metric->total_memory - $metric->free_memory) / $metric->total_memory) * 100, 1)
                : null;

            return [
                'id' => $router->id,
                'router_name' => $router->router_name,
                'location' => $router->location,
                'status' => $router->status,
                'board_name' => $router->board_name,
                'ros_version' => $router->ros_version,
                'public_ip' => $router->public_ip,
                'last_seen_human' => $router->last_seen?->diffForHumans() ?? 'Belum pernah',
                'last_seen_iso' => $router->last_seen?->toIso8601String(),
                'cpu_load' => $metric?->cpu_load,
                'ram_percent' => $ramPercent,
                'uptime' => $metric?->uptime,
                'rx_formatted' => $metric !== null ? $this->formatBps($metric->rx_bps) : '-',
                'tx_formatted' => $metric !== null ? $this->formatBps($metric->tx_bps) : '-',
                'detail_url' => route('routers.show', $router),
                'isps' => $router->isps->map(fn (RouterIsp $isp): array => [
                    'id' => $isp->id,
                    'isp_label' => $isp->isp_label,
                    'interface_name' => $isp->interface_name,
                    'ping_target' => $isp->ping_target,
                    'latency_ms' => $isp->latency_ms,
                    'status' => $isp->status,
                ])->values()->all(),
            ];
        })->values()->all();

        $onlineCount = $routers->where('status', 'online')->count();
        $totalCount = $routers->count();

        return [
            'summary' => [
                'total_routers' => $totalCount,
                'online_routers' => $onlineCount,
                'offline_routers' => $totalCount - $onlineCount,
                'isp_down_count' => RouterIsp::query()->where('status', 'down')->count(),
            ],
            'routers' => $routerRows,
            'updated_at' => now()->format('H:i:s'),
        ];
    }

    private function formatBps(int $bps): string
    {
        if ($bps >= 1_000_000_000) {
            return round($bps / 1_000_000_000, 2).' Gbps';
        }
        if ($bps >= 1_000_000) {
            return round($bps / 1_000_000, 2).' Mbps';
        }
        if ($bps >= 1_000) {
            return round($bps / 1_000, 1).' Kbps';
        }

        return $bps.' bps';
    }
}
