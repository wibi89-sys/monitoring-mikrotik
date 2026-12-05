<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\RouterHost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RouterHostController extends Controller
{
    public function store(Request $request, Router $router): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'ip_address' => [
                'required',
                'ipv4',
                Rule::unique('router_hosts', 'ip_address')->where('router_id', $router->id),
            ],
            'category' => ['required', Rule::in(array_keys(RouterHost::CATEGORY_LABELS))],
        ]);

        RouterHost::query()->create([
            'router_id' => $router->id,
            'name' => $validated['name'],
            'ip_address' => $validated['ip_address'],
            'category' => $validated['category'],
            'status' => 'unknown',
            'is_active' => true,
        ]);

        return redirect()
            ->route('routers.show', $router)
            ->with('success', "Perangkat {$validated['name']} ({$validated['ip_address']}) ditambahkan ke daftar pantau.");
    }

    public function update(Request $request, Router $router, RouterHost $host): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);
        abort_unless($host->router_id === $router->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'ip_address' => [
                'required',
                'ipv4',
                Rule::unique('router_hosts', 'ip_address')
                    ->where('router_id', $router->id)
                    ->ignore($host->id),
            ],
            'category' => ['required', Rule::in(array_keys(RouterHost::CATEGORY_LABELS))],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $host->update([
            'name' => $validated['name'],
            'ip_address' => $validated['ip_address'],
            'category' => $validated['category'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('routers.show', $router)
            ->with('success', "Perangkat {$host->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Router $router, RouterHost $host): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission('manage_routers') && $user->canAccessRouter($router), 403);
        abort_unless($host->router_id === $router->id, 404);

        $name = $host->name;
        $host->delete();

        return redirect()
            ->route('routers.show', $router)
            ->with('success', "Perangkat {$name} dihapus dari daftar pantau.");
    }
}
