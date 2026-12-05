@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">Manajemen Akun &amp; Hak Akses</h1>
            <p class="text-xs sm:text-sm text-zinc-400 mt-0.5">Atur role, perangkat router yang boleh dipantau, hak akses fitur, dan nomor WhatsApp notifikasi</p>
        </div>

        <button type="button" onclick="openCreateUserModal()"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
            + Tambah User
        </button>
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 mb-5">
        <input type="text" name="q" value="{{ $search }}"
               placeholder="Cari nama, email, atau nomor WhatsApp..."
               class="flex-1 rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">
        <button type="submit"
                class="rounded-xl border border-zinc-700 bg-zinc-800 px-5 py-2.5 text-sm font-medium text-zinc-200 hover:bg-zinc-700 transition cursor-pointer">
            Cari
        </button>
    </form>

    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($users as $user)
                @php
                    $userData = [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'whatsapp_number' => $user->whatsapp_number ?? '',
                        'notify_whatsapp' => (bool) $user->notify_whatsapp,
                        'permissions' => $user->permissions ?? ['view_dashboard'],
                        'router_ids' => $user->routers->pluck('id')->values()->all(),
                    ];
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-base text-white">{{ $user->name }}</span>
                                @if ($user->id === auth()->id())
                                    <span class="rounded-full border border-cyan-500/30 bg-cyan-500/15 px-2 py-0.5 text-[10px] font-medium text-cyan-300">Akun Anda</span>
                                @endif
                            </div>
                            <p class="font-mono text-xs text-zinc-400 truncate mt-0.5">{{ $user->email }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium border {{ $user->isAdmin() ? 'border-cyan-500/30 bg-cyan-500/15 text-cyan-300' : 'border-indigo-500/30 bg-indigo-500/15 text-indigo-300' }}">
                            {{ $user->isAdmin() ? 'Admin' : 'Operator' }}
                        </span>
                    </div>

                    <div class="text-xs space-y-1.5 rounded-xl bg-zinc-950/60 border border-zinc-800/80 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-400">WhatsApp:</span>
                            <span class="font-mono {{ $user->whatsapp_number ? 'text-emerald-300' : 'text-zinc-500' }}">
                                {{ $user->whatsapp_number ?: '-' }}
                                @if ($user->whatsapp_number)
                                    ({{ $user->notify_whatsapp ? 'Aktif' : 'Nonaktif' }})
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="text-zinc-400 block mb-1">Akses Perangkat:</span>
                            @if ($user->isAdmin())
                                <span class="text-cyan-300">Semua Perangkat</span>
                            @elseif ($user->routers->isEmpty())
                                <span class="text-amber-400">Belum ada perangkat dipilih</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($user->routers as $assignedRouter)
                                        <span class="rounded bg-zinc-800 px-2 py-0.5 text-[11px] text-zinc-200">{{ $assignedRouter->router_name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick='openEditUserModal(@json($userData))'
                                class="flex-1 rounded-xl border border-zinc-700 bg-zinc-800 px-3 py-2 text-xs font-medium text-zinc-200 cursor-pointer">
                            Edit &amp; Hak Akses
                        </button>
                        @if ($user->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                  onsubmit="return confirm('Hapus akun {{ $user->email }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-2 text-xs font-medium text-rose-300 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-sm text-zinc-400">
                    Tidak ada pengguna yang cocok dengan pencarian.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table (md+) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Pengguna</th>
                        <th class="px-4 py-3.5 text-left font-medium">Role &amp; Hak Akses</th>
                        <th class="px-4 py-3.5 text-left font-medium">Perangkat Diizinkan</th>
                        <th class="px-4 py-3.5 text-left font-medium">WhatsApp Notifikasi</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($users as $user)
                        @php
                            $userData = [
                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $user->role,
                                'whatsapp_number' => $user->whatsapp_number ?? '',
                                'notify_whatsapp' => (bool) $user->notify_whatsapp,
                                'permissions' => $user->permissions ?? ['view_dashboard'],
                                'router_ids' => $user->routers->pluck('id')->values()->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-white">{{ $user->name }}</span>
                                    @if ($user->id === auth()->id())
                                        <span class="inline-flex rounded-full border border-cyan-500/30 bg-cyan-500/15 px-2 py-0.5 text-[11px] font-medium text-cyan-300">
                                            Akun Anda
                                        </span>
                                    @endif
                                </div>
                                <div class="font-mono text-xs text-zinc-400 mt-0.5">{{ $user->email }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium border {{ $user->isAdmin() ? 'border-cyan-500/30 bg-cyan-500/15 text-cyan-300' : 'border-indigo-500/30 bg-indigo-500/15 text-indigo-300' }}">
                                    {{ $user->isAdmin() ? 'Administrator (Penuh)' : 'Operator' }}
                                </span>
                                @if (! $user->isAdmin())
                                    <div class="flex flex-wrap gap-1 mt-1.5">
                                        @foreach ($user->permissions ?? ['view_dashboard'] as $perm)
                                            <span class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] font-mono text-zinc-300">{{ $perm }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if ($user->isAdmin())
                                    <span class="text-xs text-cyan-300">Semua Perangkat</span>
                                @elseif ($user->routers->isEmpty())
                                    <span class="text-xs text-amber-400">Belum ada perangkat</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($user->routers as $assignedRouter)
                                            <span class="rounded-md border border-zinc-700 bg-zinc-950 px-2 py-0.5 text-xs text-zinc-200">
                                                {{ $assignedRouter->router_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($user->whatsapp_number)
                                    <div class="font-mono text-xs text-emerald-300">{{ $user->whatsapp_number }}</div>
                                    <div class="text-[11px] {{ $user->notify_whatsapp ? 'text-emerald-400/80' : 'text-zinc-500' }}">
                                        {{ $user->notify_whatsapp ? 'Notifikasi WA Aktif' : 'Notifikasi WA Nonaktif' }}
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-500">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" onclick='openEditUserModal(@json($userData))'
                                            class="rounded-lg border border-zinc-700 bg-zinc-800 px-3 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition cursor-pointer">
                                        Edit
                                    </button>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $user) }}"
                                              onsubmit="return confirm('Hapus akun {{ $user->email }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-300 hover:bg-rose-500/20 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-400">
                                Tidak ada pengguna yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah User --}}
    <div id="create-user-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-3 sm:p-4 backdrop-blur-sm">
        <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-2xl border border-zinc-800 bg-zinc-900 p-5 sm:p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Tambah Akun Pengguna</h3>
                <button type="button" onclick="closeUserModal('create-user-modal')" class="text-zinc-400 hover:text-white cursor-pointer p-1">✕</button>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create_user_name" class="block text-xs font-medium text-zinc-300 mb-1">Nama Lengkap</label>
                        <input id="create_user_name" name="name" type="text" required placeholder="Operator Cabang"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="create_user_email" class="block text-xs font-medium text-zinc-300 mb-1">Email</label>
                        <input id="create_user_email" name="email" type="email" required placeholder="operator@mikrotik.local"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="create_user_password" class="block text-xs font-medium text-zinc-300 mb-1">Password</label>
                        <input id="create_user_password" name="password" type="password" required minlength="6" placeholder="Min. 6 karakter"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="create_user_password_confirmation" class="block text-xs font-medium text-zinc-300 mb-1">Konfirmasi Password</label>
                        <input id="create_user_password_confirmation" name="password_confirmation" type="password" required minlength="6"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="create_user_whatsapp" class="block text-xs font-medium text-zinc-300 mb-1">No. WhatsApp (Notifikasi)</label>
                        <input id="create_user_whatsapp" name="whatsapp_number" type="text" placeholder="081234567890 / 628..."
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="create_user_role" class="block text-xs font-medium text-zinc-300 mb-1">Role</label>
                        <select id="create_user_role" name="role" onchange="toggleOperatorScope('create', this.value)"
                                class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <option value="operator">Operator (Akses Terbatas)</option>
                            <option value="admin">Administrator (Akses Penuh)</option>
                        </select>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs text-zinc-300 cursor-pointer">
                    <input type="checkbox" name="notify_whatsapp" value="1" checked
                           class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                    Kirim alert WhatsApp ke nomor ini untuk perangkat yang dapat diakses
                </label>

                <div id="create-operator-scope" class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-950/60 p-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-cyan-400 mb-2">Perangkat / Router yang Bisa Diakses</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto pr-1">
                            @forelse ($routers as $r)
                                <label class="flex items-center gap-2 rounded-lg border border-zinc-800 bg-zinc-900/70 px-3 py-2 text-xs text-zinc-200 cursor-pointer">
                                    <input type="checkbox" name="router_ids[]" value="{{ $r->id }}"
                                           class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                                    <span class="truncate">{{ $r->router_name }} ({{ $r->location }})</span>
                                </label>
                            @empty
                                <p class="text-xs text-zinc-500 col-span-2">Belum ada router terdaftar.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400 mb-2">Hak Akses Fitur</p>
                        <div class="grid grid-cols-1 gap-2">
                            @foreach ($permissionLabels as $permKey => $permLabel)
                                <label class="flex items-center gap-2 text-xs text-zinc-200 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $permKey }}"
                                           @checked($permKey === 'view_dashboard')
                                           class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                                    <span>{{ $permLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeUserModal('create-user-modal')"
                            class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 cursor-pointer">
                        Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit User --}}
    <div id="edit-user-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-3 sm:p-4 backdrop-blur-sm">
        <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-2xl border border-zinc-800 bg-zinc-900 p-5 sm:p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Edit Akun &amp; Hak Akses</h3>
                <button type="button" onclick="closeUserModal('edit-user-modal')" class="text-zinc-400 hover:text-white cursor-pointer p-1">✕</button>
            </div>
            <form id="edit-user-form" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_user_name" class="block text-xs font-medium text-zinc-300 mb-1">Nama Lengkap</label>
                        <input id="edit_user_name" name="name" type="text" required
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_user_email" class="block text-xs font-medium text-zinc-300 mb-1">Email</label>
                        <input id="edit_user_email" name="email" type="email" required
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_user_password" class="block text-xs font-medium text-zinc-300 mb-1">Password Baru (Opsional)</label>
                        <input id="edit_user_password" name="password" type="password" minlength="6" placeholder="Kosongkan jika tidak diganti"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_user_password_confirmation" class="block text-xs font-medium text-zinc-300 mb-1">Konfirmasi Password Baru</label>
                        <input id="edit_user_password_confirmation" name="password_confirmation" type="password" minlength="6"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_user_whatsapp" class="block text-xs font-medium text-zinc-300 mb-1">No. WhatsApp (Notifikasi)</label>
                        <input id="edit_user_whatsapp" name="whatsapp_number" type="text" placeholder="081234567890 / 628..."
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_user_role" class="block text-xs font-medium text-zinc-300 mb-1">Role</label>
                        <select id="edit_user_role" name="role" onchange="toggleOperatorScope('edit', this.value)"
                                class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <option value="operator">Operator (Akses Terbatas)</option>
                            <option value="admin">Administrator (Akses Penuh)</option>
                        </select>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs text-zinc-300 cursor-pointer">
                    <input id="edit_user_notify_whatsapp" type="checkbox" name="notify_whatsapp" value="1"
                           class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                    Kirim alert WhatsApp ke nomor ini untuk perangkat yang dapat diakses
                </label>

                <div id="edit-operator-scope" class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-950/60 p-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-cyan-400 mb-2">Perangkat / Router yang Bisa Diakses</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto pr-1">
                            @forelse ($routers as $r)
                                <label class="flex items-center gap-2 rounded-lg border border-zinc-800 bg-zinc-900/70 px-3 py-2 text-xs text-zinc-200 cursor-pointer">
                                    <input type="checkbox" name="router_ids[]" value="{{ $r->id }}"
                                           class="edit-router-checkbox h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                                    <span class="truncate">{{ $r->router_name }} ({{ $r->location }})</span>
                                </label>
                            @empty
                                <p class="text-xs text-zinc-500 col-span-2">Belum ada router terdaftar.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400 mb-2">Hak Akses Fitur</p>
                        <div class="grid grid-cols-1 gap-2">
                            @foreach ($permissionLabels as $permKey => $permLabel)
                                <label class="flex items-center gap-2 text-xs text-zinc-200 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $permKey }}"
                                           class="edit-perm-checkbox h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500">
                                    <span>{{ $permLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeUserModal('edit-user-modal')"
                            class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 cursor-pointer">
                        Perbarui
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function toggleOperatorScope(prefix, role) {
        const el = document.getElementById(`${prefix}-operator-scope`);
        if (!el) return;
        if (role === 'admin') {
            el.classList.add('hidden');
        } else {
            el.classList.remove('hidden');
        }
    }

    function openCreateUserModal() {
        toggleOperatorScope('create', document.getElementById('create_user_role').value);
        document.getElementById('create-user-modal').classList.remove('hidden');
    }

    function openEditUserModal(user) {
        document.getElementById('edit-user-form').action = `/users/${user.id}`;
        document.getElementById('edit_user_name').value = user.name || '';
        document.getElementById('edit_user_email').value = user.email || '';
        document.getElementById('edit_user_password').value = '';
        document.getElementById('edit_user_password_confirmation').value = '';
        document.getElementById('edit_user_whatsapp').value = user.whatsapp_number || '';
        document.getElementById('edit_user_role').value = user.role || 'operator';
        document.getElementById('edit_user_notify_whatsapp').checked = Boolean(user.notify_whatsapp);

        document.querySelectorAll('.edit-router-checkbox').forEach((cb) => {
            cb.checked = Array.isArray(user.router_ids) && user.router_ids.includes(Number(cb.value));
        });

        document.querySelectorAll('.edit-perm-checkbox').forEach((cb) => {
            cb.checked = Array.isArray(user.permissions) && user.permissions.includes(cb.value);
        });

        toggleOperatorScope('edit', user.role || 'operator');
        document.getElementById('edit-user-modal').classList.remove('hidden');
    }

    function closeUserModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }
</script>
@endpush
