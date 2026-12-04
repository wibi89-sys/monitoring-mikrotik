@extends('layouts.app')

@section('title', 'Manajemen Router')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">Manajemen Router</h1>
            <p class="text-sm text-zinc-400 mt-0.5">Kelola router cabang, API token, dan generate script Winbox otomatis</p>
        </div>

        <button type="button" onclick="openCreateModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
            + Tambah Router
        </button>
    </div>

    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Router</th>
                        <th class="px-4 py-3.5 text-left font-medium">Status</th>
                        <th class="px-4 py-3.5 text-left font-medium">API Token</th>
                        <th class="px-4 py-3.5 text-left font-medium">Info Hardware</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($routers as $router)
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('routers.show', $router) }}" class="font-semibold text-white hover:text-cyan-400 transition block">
                                    {{ $router->router_name }}
                                </a>
                                <span class="text-xs text-zinc-400">{{ $router->location }}</span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($router->status === 'online')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-xs font-medium text-rose-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Offline
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-2">
                                    <code class="rounded-lg bg-zinc-950 border border-zinc-800 px-2.5 py-1 text-xs font-mono text-cyan-300">
                                        {{ \Illuminate\Support\Str::limit($router->api_token, 18, '...') }}
                                    </code>
                                    <form method="POST" action="{{ route('routers.regenerate-token', $router) }}"
                                          onsubmit="return confirm('Regenerate API token untuk {{ $router->router_name }}? Router lama perlu diperbarui script-nya.');">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg border border-zinc-700 bg-zinc-800/80 px-2.5 py-1 text-xs text-zinc-300 hover:bg-zinc-700 hover:text-white transition cursor-pointer">
                                            Regenerate
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-zinc-400">
                                <div>{{ $router->board_name ?? '-' }} {{ $router->ros_version ? '(ROS '.$router->ros_version.')' : '' }}</div>
                                <div class="font-mono text-[11px] text-zinc-500 mt-0.5">
                                    {{ $router->public_ip ?? 'IP belum tercatat' }} • {{ $router->isps_count }} ISP • {{ $router->clients_count }} Client
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" onclick="openScriptModal({{ $router->id }}, @js($router->router_name))"
                                            class="rounded-lg border border-cyan-500/30 bg-cyan-500/15 px-2.5 py-1.5 text-xs font-medium text-cyan-300 hover:bg-cyan-500/25 transition cursor-pointer">
                                        Script Winbox
                                    </button>
                                    <a href="{{ route('routers.clients.index', $router) }}"
                                       class="rounded-lg border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-1.5 text-xs font-medium text-indigo-300 hover:bg-indigo-500/25 transition">
                                        Client LAN
                                    </a>
                                    <a href="{{ route('routers.show', $router) }}"
                                       class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition">
                                        Detail
                                    </a>
                                    <button type="button" onclick="openEditModal({{ $router->id }}, @js($router->router_name), @js($router->location))"
                                            class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('routers.destroy', $router) }}"
                                          onsubmit="return confirm('Hapus router {{ $router->router_name }} beserta seluruh metrik & alert-nya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-2.5 py-1.5 text-xs font-medium text-rose-300 hover:bg-rose-500/20 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-zinc-400">
                                Belum ada router terdaftar. Klik <strong>+ Tambah Router</strong> untuk mulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Router --}}
    <div id="create-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-zinc-800 bg-zinc-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Tambah Router Baru</h3>
                <button type="button" onclick="closeModal('create-modal')" class="text-zinc-400 hover:text-white cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('routers.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="create_router_name" class="block text-sm font-medium text-zinc-300 mb-1">Nama Router / Cabang</label>
                    <input id="create_router_name" name="router_name" type="text" required placeholder="Contoh: Router-Pusat-01"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="create_location" class="block text-sm font-medium text-zinc-300 mb-1">Lokasi</label>
                    <input id="create_location" name="location" type="text" required placeholder="Contoh: NOC Jakarta"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('create-modal')"
                            class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 cursor-pointer">
                        Simpan Router
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Router --}}
    <div id="edit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-zinc-800 bg-zinc-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Edit Router</h3>
                <button type="button" onclick="closeModal('edit-modal')" class="text-zinc-400 hover:text-white cursor-pointer">✕</button>
            </div>
            <form id="edit-router-form" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit_router_name" class="block text-sm font-medium text-zinc-300 mb-1">Nama Router / Cabang</label>
                    <input id="edit_router_name" name="router_name" type="text" required
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label for="edit_location" class="block text-sm font-medium text-zinc-300 mb-1">Lokasi</label>
                    <input id="edit_location" name="location" type="text" required
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('edit-modal')"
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

    {{-- Modal Script Winbox --}}
    <div id="script-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm">
        <div class="w-full max-w-3xl rounded-2xl border border-zinc-800 bg-zinc-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 id="script-modal-title" class="text-lg font-semibold text-white">Script Winbox</h3>
                    <p class="text-xs text-zinc-400 mt-0.5">
                        Target endpoint: <code class="text-cyan-400">{{ $ingestUrl }}</code> — Paste ke Winbox → New Terminal (RouterOS v7.18+)
                    </p>
                </div>
                <button type="button" onclick="closeModal('script-modal')" class="text-zinc-400 hover:text-white cursor-pointer">✕</button>
            </div>

            <textarea id="winbox-script-code" readonly rows="16"
                      class="w-full rounded-xl border border-zinc-800 bg-zinc-950 p-4 font-mono text-xs text-emerald-300 focus:outline-none"></textarea>

            <div class="mt-4 flex items-center justify-between">
                <span id="copy-feedback" class="text-xs text-emerald-400 opacity-0 transition">✓ Script berhasil disalin ke clipboard!</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeModal('script-modal')"
                            class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800 cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" onclick="copyWinboxScript()"
                            class="rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 cursor-pointer">
                        Copy to Clipboard
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const routerScripts = @json($scriptsByRouter);

    function openCreateModal() {
        document.getElementById('create-modal').classList.remove('hidden');
    }

    function openEditModal(id, name, location) {
        const form = document.getElementById('edit-router-form');
        form.action = `/routers/${id}`;
        document.getElementById('edit_router_name').value = name;
        document.getElementById('edit_location').value = location;
        document.getElementById('edit-modal').classList.remove('hidden');
    }

    function openScriptModal(id, routerName) {
        document.getElementById('script-modal-title').textContent = `Script Winbox — ${routerName}`;
        document.getElementById('winbox-script-code').value = routerScripts[id] || '';
        document.getElementById('copy-feedback').classList.add('opacity-0');
        document.getElementById('script-modal').classList.remove('hidden');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    async function copyWinboxScript() {
        const textarea = document.getElementById('winbox-script-code');
        const feedback = document.getElementById('copy-feedback');

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(textarea.value);
            } else {
                textarea.select();
                document.execCommand('copy');
            }
            feedback.classList.remove('opacity-0');
            setTimeout(() => feedback.classList.add('opacity-0'), 2500);
        } catch (err) {
            textarea.select();
            document.execCommand('copy');
            feedback.classList.remove('opacity-0');
        }
    }
</script>
@endpush
