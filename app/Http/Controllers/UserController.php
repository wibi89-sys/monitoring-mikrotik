<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $authUser */
        $authUser = $request->user();
        abort_unless($authUser->hasPermission('manage_users'), 403);

        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('routers:id,router_name,location')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('whatsapp_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $routers = Router::query()
            ->orderBy('router_name')
            ->get(['id', 'router_name', 'location']);

        return view('users.index', [
            'users' => $users,
            'routers' => $routers,
            'search' => $search,
            'permissionLabels' => User::PERMISSION_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();
        abort_unless($authUser->hasPermission('manage_users'), 403);

        $validated = $this->validateUserPayload($request, isCreate: true);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $validated['role'] === User::ROLE_ADMIN
                ? array_keys(User::PERMISSION_LABELS)
                : ($validated['permissions'] ?? ['view_dashboard']),
            'whatsapp_number' => User::normalizeWhatsapp($validated['whatsapp_number'] ?? null),
            'notify_whatsapp' => $request->boolean('notify_whatsapp'),
            'email_verified_at' => now(),
        ]);

        if ($validated['role'] === User::ROLE_OPERATOR) {
            $user->routers()->sync($validated['router_ids'] ?? []);
        }

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$validated['email']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();
        abort_unless($authUser->hasPermission('manage_users'), 403);

        $validated = $this->validateUserPayload($request, isCreate: false, ignoreUserId: $user->id);

        if ($user->id === $authUser->id && $validated['role'] !== User::ROLE_ADMIN && $authUser->isAdmin()) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menurunkan role Administrator akun Anda sendiri.');
        }

        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Minimal harus ada 1 Administrator aktif di sistem.');
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'permissions' => $validated['role'] === User::ROLE_ADMIN
                ? array_keys(User::PERMISSION_LABELS)
                : ($validated['permissions'] ?? []),
            'whatsapp_number' => User::normalizeWhatsapp($validated['whatsapp_number'] ?? null),
            'notify_whatsapp' => $request->boolean('notify_whatsapp'),
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = Hash::make($validated['password']);
        }

        $user->update($attributes);

        if ($validated['role'] === User::ROLE_ADMIN) {
            $user->routers()->detach();
        } else {
            $user->routers()->sync($validated['router_ids'] ?? []);
        }

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->email} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();
        abort_unless($authUser->hasPermission('manage_users'), 403);

        if ($user->id === $authUser->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        if ($user->isAdmin() && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Minimal harus ada 1 akun Administrator aktif di sistem.');
        }

        $email = $user->email;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$email} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUserPayload(Request $request, bool $isCreate, ?int $ignoreUserId = null): array
    {
        $passwordRule = $isCreate ? ['required', 'string', 'min:6', 'confirmed'] : ['nullable', 'string', 'min:6', 'confirmed'];
        $emailRule = $isCreate
            ? ['required', 'email', 'max:255', 'unique:users,email']
            : ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'password' => $passwordRule,
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_OPERATOR])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(User::PERMISSION_LABELS))],
            'router_ids' => ['nullable', 'array'],
            'router_ids.*' => ['integer', 'exists:routers,id'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'notify_whatsapp' => ['nullable', 'boolean'],
        ]);
    }
}
