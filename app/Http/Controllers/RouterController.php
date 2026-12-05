<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\RouterHost;
use App\Models\RouterMetric;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouterController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $user->hasPermission('manage_routers')
                || $user->hasPermission('view_dashboard')
                || $user->hasPermission('view_clients'),
            403,
        );

        $routers = $user->accessibleRouters()
            ->withCount(['isps', 'clients'])
            ->with('latestMetric')
            ->orderBy('router_name')
            ->get();

        $canManageRouters = $user->hasPermission('manage_routers');
        $ingestUrl = url('/api/ingest');
        $scriptsByRouter = collect();

        if ($canManageRouters) {
            $templateScript = $this->loadScriptTemplate();
            $scriptsByRouter = $routers->mapWithKeys(function (Router $router) use ($templateScript, $ingestUrl): array {
                return [$router->id => $this->buildRouterScript($templateScript, $ingestUrl, $router->api_token)];
            });
        }

        return view('routers.index', [
            'routers' => $routers,
            'scriptsByRouter' => $scriptsByRouter,
            'ingestUrl' => $ingestUrl,
            'canManageRouters' => $canManageRouters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers'), 403);

        $validated = $request->validate([
            'router_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $router = Router::query()->create([
            'router_name' => $validated['router_name'],
            'location' => $validated['location'],
            'api_token' => Router::generateApiToken(),
            'status' => 'offline',
        ]);

        if (! $user->isAdmin()) {
            $user->routers()->syncWithoutDetaching([$router->id]);
        }

        return redirect()
            ->route('routers.index')
            ->with('success', "Router {$validated['router_name']} berhasil ditambahkan.");
    }

    public function show(Request $request, Router $router): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('view_dashboard') && $user->canAccessRouter($router), 403);

        $range = $request->query('range', '24h');
        $since = match ($range) {
            '1h' => now()->subHour(),
            '6h' => now()->subHours(6),
            '7d' => now()->subDays(7),
            default => now()->subHours(24),
        };
        $activeRange = in_array($range, ['1h', '6h', '24h', '7d'], true) ? $range : '24h';

        $metrics = $router->metrics()
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->get();

        $chartData = [
            'labels' => $metrics->map(fn (RouterMetric $m): string => $m->recorded_at->format('d/m H:i'))->values()->all(),
            'cpu' => $metrics->pluck('cpu_load')->values()->all(),
            'ram' => $metrics->map(fn (RouterMetric $m): float => $m->ramUsagePercent())->values()->all(),
            'rx_mbps' => $metrics->map(fn (RouterMetric $m): float => round($m->rx_bps / 1_000_000, 2))->values()->all(),
            'tx_mbps' => $metrics->map(fn (RouterMetric $m): float => round($m->tx_bps / 1_000_000, 2))->values()->all(),
        ];

        $router->load(['isps', 'latestMetric', 'hosts' => fn ($q) => $q->orderBy('name')]);
        $router->loadCount('clients');
        $latest = $router->latestMetric;
        $latestStats = [
            'cpu_load' => $latest?->cpu_load,
            'ram_percent' => $latest?->ramUsagePercent(),
            'used_memory_mb' => $latest?->usedMemoryMb(),
            'total_memory_mb' => $latest?->totalMemoryMb(),
            'uptime' => $latest?->uptime,
            'rx_formatted' => $latest !== null ? RouterMetric::formatBps($latest->rx_bps) : '-',
            'tx_formatted' => $latest !== null ? RouterMetric::formatBps($latest->tx_bps) : '-',
        ];
        $alertLogs = $router->alertLogs()->latest()->limit(50)->get();

        $canManageRouters = $user->hasPermission('manage_routers');
        $winboxScript = $canManageRouters
            ? $this->buildRouterScript($this->loadScriptTemplate(), url('/api/ingest'), $router->api_token)
            : '';

        return view('routers.show', [
            'router' => $router,
            'activeRange' => $activeRange,
            'latestStats' => $latestStats,
            'chartData' => $chartData,
            'alertLogs' => $alertLogs,
            'winboxScript' => $winboxScript,
            'canManageRouters' => $canManageRouters,
            'hostCategories' => RouterHost::CATEGORY_LABELS,
        ]);
    }

    public function update(Request $request, Router $router): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);

        $validated = $request->validate([
            'router_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $router->update($validated);

        return redirect()
            ->route('routers.index')
            ->with('success', "Router {$router->router_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Router $router): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);

        $name = $router->router_name;
        $router->delete();

        return redirect()
            ->route('routers.index')
            ->with('success', "Router {$name} berhasil dihapus.");
    }

    public function regenerateToken(Request $request, Router $router): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);

        $router->update([
            'api_token' => Router::generateApiToken(),
        ]);

        return redirect()
            ->route('routers.index')
            ->with('success', "API Token untuk {$router->router_name} berhasil dibuat ulang.");
    }

    private function loadScriptTemplate(): string
    {
        $path = base_path('mikrotik/monitor_template.rsc');

        return is_file($path) ? (string) file_get_contents($path) : '';
    }

    private function buildRouterScript(string $template, string $ingestUrl, string $apiToken): string
    {
        return str_replace(
            [
                'https://DOMAIN_HOSTING/api/ingest',
                'https://DOMAIN_HOSTING/api/blocked-clients',
                'YOUR_ROUTER_API_TOKEN',
            ],
            [
                $ingestUrl,
                url('/api/blocked-clients'),
                $apiToken,
            ],
            $template,
        );
    }
}
