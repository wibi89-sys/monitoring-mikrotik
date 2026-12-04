@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Manajemen Akun Pengguna</h1>
            <p class="text-sm text-zinc-400 mt-0.5">Kelola akun operator &amp; administrator yang dapat mengakses dashboard</p>
        </div>

        <button type="button" onclick="openCreateUserModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
            + Tambah User
        </button>
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-3 mb-5">
        <input type="text" name="q" value="{{ $search }}"
               placeholder="Cari nama atau email pengguna..."
               class="flex-1 rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">
        <button type="submit"
                class="rounded-xl border border-zinc-700 bg-zinc-800 px-5 py-2.5 text-sm font-medium text-zinc-200 hover:bg-zinc-700 transition cursor-pointer">
            Cari
        </button>
    </form>

    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Nama</th>
                        <th class="px-4 py-3.5 text-left font-medium">Email</th>
                        <th class="px-4 py-3.5 text-left font-medium">Dibuat</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($users as $user)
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
                            </td>
                            <td class="px-4 py-4 font-mono text-xs text-zinc-300">{{ $user->email }}</td>
                            <td class="px-4 py-4 text-xs text-zinc-400">
                                {{ $user->created_at?->format('Y-m-d H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick="openEditUserModal({{ $user->id }}, @js($user->name), @js($user->email))"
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
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-zinc-400">
                                Tidak ada pengguna yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah User --}}
    <div id="create-user-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-zinc-800 bg-zinc-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Tambah Akun Pengguna</h3>
                <button type="button" onclick="closeUserModal('create-user-modal')" class="text-zinc-400 hover:text-white cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="create_user_name" class="block text-sm font-medium text-zinc-300 mb-1">Nama Lengkap</label>
                    <input id="create_user_name" name="name" type="text" required placeholder="Operator NOC"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="create_user_email" class="block text-sm font-medium text-zinc-300 mb-1">Email</label>
                    <input id="create_user_email" name="email" type="email" required placeholder="operator@mikrotik.local"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="create_user_password" class="block text-sm font-medium text-zinc-300 mb-1">Password</label>
                    <input id="create_user_password" name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="create_user_password_confirmation" class="block text-sm font-medium text-zinc-300 mb-1">Konfirmasi Password</label>
                    <input id="create_user_password_confirmation" name="password_confirmation" type="password" required minlength="6"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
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
    <div id="edit-user-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-zinc-800 bg-zinc-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Edit Akun Pengguna</h3>
                <button type="button" onclick="closeUserModal('edit-user-modal')" class="text-zinc-400 hover:text-white cursor-pointer">✕</button>
            </div>
            <form id="edit-user-form" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit_user_name" class="block text-sm font-medium text-zinc-300 mb-1">Nama Lengkap</label>
                    <input id="edit_user_name" name="name" type="text" required
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="edit_user_email" class="block text-sm font-medium text-zinc-300 mb-1">Email</label>
                    <input id="edit_user_email" name="email" type="email" required
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="edit_user_password" class="block text-sm font-medium text-zinc-300 mb-1">Password Baru (Opsional)</label>
                    <input id="edit_user_password" name="password" type="password" minlength="6" placeholder="Kosongkan jika tidak diganti"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="edit_user_password_confirmation" class="block text-sm font-medium text-zinc-300 mb-1">Konfirmasi Password Baru</label>
                    <input id="edit_user_password_confirmation" name="password_confirmation" type="password" minlength="6"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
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
    function openCreateUserModal() {
        document.getElementById('create-user-modal').classList.remove('hidden');
    }

    function openEditUserModal(id, name, email) {
        document.getElementById('edit-user-form').action = `/users/${id}`;
        document.getElementById('edit_user_name').value = name;
        document.getElementById('edit_user_email').value = email;
        document.getElementById('edit_user_password').value = '';
        document.getElementById('edit_user_password_confirmation').value = '';
        document.getElementById('edit-user-modal').classList.remove('hidden');
    }

    function closeUserModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }
</script>
@endpush
