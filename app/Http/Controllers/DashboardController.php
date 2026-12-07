<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\RouterIsp;
use App\Models\RouterMetric;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('view_dashboard'), 403);

        return view('dashboard.index', $this->buildDashboardData($user));
    }

    public function status(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('view_dashboard'), 403);

        return response()->json($this->buildDashboardData($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(User $user): array
    {
        $routers = $user->accessibleRouters()
            ->with(['latestMetric', 'isps'])
            ->withCount('clients')
            ->orderByRaw("CASE WHEN status = 'offline' THEN 0 ELSE 1 END")
            ->orderBy('router_name')
            ->get();

        $routerRows = $routers->map(function (Router $router): array {
            $metric = $router->latestMetric;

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
                'ram_percent' => $metric?->ramUsagePercent(),
                'uptime' => $metric?->uptime,
                'rx_formatted' => $metric !== null ? RouterMetric::formatBps($metric->rx_bps) : '-',
                'tx_formatted' => $metric !== null ? RouterMetric::formatBps($metric->tx_bps) : '-',
                'clients_count' => $router->clients_count,
                'clients_url' => route('routers.clients.index', $router),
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
        $routerIds = $routers->pluck('id');

        return [
            'summary' => [
                'total_routers' => $totalCount,
                'online_routers' => $onlineCount,
                'offline_routers' => $totalCount - $onlineCount,
                'isp_down_count' => $routerIds->isNotEmpty()
                    ? RouterIsp::query()->where('status', 'down')->whereIn('router_id', $routerIds)->count()
                    : 0,
            ],
            'routers' => $routerRows,
            'updated_at' => now()->format('H:i:s'),
        ];
    }
}
