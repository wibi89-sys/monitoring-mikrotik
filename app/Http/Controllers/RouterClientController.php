<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\RouterClient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouterClientController extends Controller
{
    public function index(Request $request, Router $router): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('view_clients') && $user->canAccessRouter($router), 403);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = $router->clients()
            ->with(['activities' => function ($q): void {
                $q->orderByDesc('last_seen_at')->limit(4);
            }]);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('hostname', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('mac_address', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%");
            });
        }

        if ($filter === 'bound') {
            $query->where('lease_status', 'bound');
        } elseif ($filter === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($filter === 'offline') {
            $query->where('lease_status', '!=', 'bound');
        }

        $clients = $query->get()
            ->sortBy(fn (RouterClient $c): string => sprintf(
                '%d-%d-%010u',
                $c->is_blocked ? 0 : 1,
                $c->lease_status === 'bound' ? 0 : 1,
                (int) sprintf('%u', ip2long($c->ip_address) ?: 0),
            ))
            ->values();

        $summary = [
            'total' => $router->clients()->count(),
            'bound' => $router->clients()->where('lease_status', 'bound')->count(),
            'blocked' => $router->clients()->where('is_blocked', true)->count(),
        ];

        return view('routers.clients', [
            'router' => $router,
            'clients' => $clients,
            'summary' => $summary,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function show(Request $request, Router $router, RouterClient $client): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('view_clients') && $user->canAccessRouter($router), 403);
        abort_unless($client->router_id === $router->id, 404);

        $activities = $client->activities()
            ->orderByDesc('last_seen_at')
            ->limit(100)
            ->get();

        return view('routers.client-show', [
            'router' => $router,
            'client' => $client,
            'activities' => $activities,
        ]);
    }

    public function toggleBlock(Request $request, Router $router, RouterClient $client): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('block_clients') && $user->canAccessRouter($router), 403);
        abort_unless($client->router_id === $router->id, 404);

        $newState = ! $client->is_blocked;

        $client->update([
            'is_blocked' => $newState,
            'blocked_applied' => false,
        ]);

        $label = $client->hostname ?: $client->ip_address;
        $message = $newState
            ? "Akses {$label} ({$client->ip_address}) dijadwalkan untuk DIBLOKIR (sinkronisasi otomatis ≤ 1 menit)."
            : "Blokir untuk {$label} ({$client->ip_address}) dibuka (sinkronisasi otomatis ≤ 1 menit).";

        return back()->with('success', $message);
    }

    public function updateLimit(Request $request, Router $router, RouterClient $client): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('block_clients') && $user->canAccessRouter($router), 403);
        abort_unless($client->router_id === $router->id, 404);

        $validated = $request->validate([
            'bandwidth_limit' => ['nullable', 'string', 'max:32', 'regex:/^\d+[kKmMgG]?\/\d+[kKmMgG]?$/'],
        ], [
            'bandwidth_limit.regex' => 'Format limit bandwidth harus Upload/Download, contoh: 2M/2M atau 512k/1M.',
        ]);

        $limit = trim((string) ($validated['bandwidth_limit'] ?? ''));

        $client->update([
            'bandwidth_limit' => $limit !== '' ? $limit : null,
            'limit_applied' => false,
        ]);

        $label = $client->hostname ?: $client->ip_address;
        $message = $limit !== ''
            ? "Limit bandwidth {$label} ({$client->ip_address}) diatur ke {$limit} (sinkronisasi otomatis ≤ 1 menit)."
            : "Limit bandwidth untuk {$label} ({$client->ip_address}) dihapus (Unlimited).";

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Router $router, RouterClient $client): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('block_clients') && $user->canAccessRouter($router), 403);
        abort_unless($client->router_id === $router->id, 404);

        $label = $client->hostname ?: $client->ip_address;
        $client->delete();

        return redirect()
            ->route('routers.clients.index', $router)
            ->with('success', "Data client {$label} berhasil dihapus.");
    }
}
