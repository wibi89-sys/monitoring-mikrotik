@extends('layouts.app')

@section('title', 'Client LAN — '.$router->router_name)

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2 text-xs text-zinc-400">
                <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                <span class="text-zinc-700">/</span>
                <a href="{{ route('routers.show', $router) }}" class="hover:text-white">{{ $router->router_name }}</a>
                <span class="text-zinc-700">/</span>
                <span class="text-zinc-200">Client LAN (DHCP Leases)</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white mt-2">Client LAN — {{ $router->router_name }}</h1>
            <p class="text-sm text-zinc-400 mt-0.5">
                Daftar perangkat DHCP Leases, aktivitas koneksi/domain yang dibuka, dan kontrol blokir akses internet.
            </p>
        </div>

        <a href="{{ route('routers.show', $router) }}"
           class="inline-flex items-center justify-center rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2 text-xs font-medium text-zinc-200 hover:bg-zinc-800 transition">
            ← Kembali ke Detail Router
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-5">
            <span class="text-xs font-medium uppercase tracking-wider text-zinc-400">Total Client Terdata</span>
            <p class="mt-2 text-3xl font-bold text-white tabular-nums">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-500/20 bg-zinc-900/70 p-5">
            <span class="text-xs font-medium uppercase tracking-wider text-emerald-400">Aktif (Bound)</span>
            <p class="mt-2 text-3xl font-bold text-emerald-400 tabular-nums">{{ $summary['bound'] }}</p>
        </div>
        <div class="rounded-2xl border border-rose-500/20 bg-zinc-900/70 p-5">
            <span class="text-xs font-medium uppercase tracking-wider text-rose-400">Diblokir</span>
            <p class="mt-2 text-3xl font-bold text-rose-400 tabular-nums">{{ $summary['blocked'] }}</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <form method="GET" action="{{ route('routers.clients.index', $router) }}" class="flex flex-col sm:flex-row gap-3 mb-5">
        <input type="text" name="q" value="{{ $search }}"
               placeholder="Cari hostname, IP, MAC address, atau catatan..."
               class="flex-1 rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">

        <select name="filter"
                class="rounded-xl border border-zinc-800 bg-zinc-900 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
            <option value="all" @selected($filter === 'all')>Semua Status</option>
            <option value="bound" @selected($filter === 'bound')>Aktif (Bound)</option>
            <option value="blocked" @selected($filter === 'blocked')>Diblokir</option>
            <option value="offline" @selected($filter === 'offline')>Waiting / Offline</option>
        </select>

        <button type="submit"
                class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
            Filter
        </button>
    </form>

    {{-- Info note --}}
    <div class="mb-5 rounded-xl border border-zinc-800 bg-zinc-900/50 px-4 py-3 text-xs text-zinc-400">
        <strong class="text-zinc-200">Catatan Teknis:</strong> Domain yang dibuka dicocokkan dari <em>DNS Cache + Connection Tracking</em> MikroTik (pastikan perangkat LAN menggunakan DNS MikroTik). Perintah <strong>Blokir / Buka Blokir</strong> diterapkan otomatis oleh MikroTik setiap interval scheduler (1 menit).
    </div>

    {{-- Client Table --}}
    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Perangkat / Hostname</th>
                        <th class="px-4 py-3.5 text-left font-medium">IP &amp; MAC</th>
                        <th class="px-4 py-3.5 text-left font-medium">Status Lease</th>
                        <th class="px-4 py-3.5 text-left font-medium">Aktivitas Terbaru</th>
                        <th class="px-4 py-3.5 text-left font-medium">Akses</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($clients as $client)
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('routers.clients.show', [$router, $client]) }}"
                                   class="font-semibold text-white hover:text-cyan-400 transition block">
                                    {{ $client->hostname ?: 'Unknown Device' }}
                                </a>
                                @if ($client->comment)
                                    <span class="text-xs text-zinc-400">{{ $client->comment }}</span>
                                @elseif ($client->dhcp_server)
                                    <span class="text-xs text-zinc-500">DHCP: {{ $client->dhcp_server }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="font-mono text-xs text-cyan-300">{{ $client->ip_address }}</div>
                                <div class="font-mono text-[11px] text-zinc-500 mt-0.5">{{ $client->mac_address }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($client->lease_status === 'bound')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">
                                        Bound
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-xs font-medium text-zinc-400">
                                        {{ ucfirst($client->lease_status) }}
                                    </span>
                                @endif
                                <div class="text-[11px] text-zinc-500 mt-1">
                                    {{ $client->active_connections }} koneksi • {{ $client->last_seen?->diffForHumans() ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($client->activities as $act)
                                        <span class="inline-flex items-center rounded-md border border-zinc-700/80 bg-zinc-950 px-2 py-0.5 text-[11px] font-mono text-zinc-300">
                                            {{ $act->domain ?: $act->dst_address }}@if($act->dst_port):{{ $act->dst_port }}@endif
                                        </span>
                                    @empty
                                        <span class="text-xs text-zinc-500">Belum ada aktivitas</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($client->is_blocked)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-xs font-medium text-rose-400">
                                        {{ $client->blocked_applied ? 'Diblokir (Aktif)' : 'Diblokir (Pending)' }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-300">
                                        Diizinkan
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('routers.clients.show', [$router, $client]) }}"
                                       class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition">
                                        Detail
                                    </a>
                                    <form method="POST" action="{{ route('routers.clients.toggle-block', [$router, $client]) }}"
                                          onsubmit="return confirm('{{ $client->is_blocked ? 'Buka blokir akses internet untuk '.$client->ip_address.'?' : 'Blokir akses internet untuk '.$client->ip_address.'?' }}');">
                                        @csrf
                                        @if ($client->is_blocked)
                                            <button type="submit"
                                                    class="rounded-lg border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-1.5 text-xs font-medium text-emerald-300 hover:bg-emerald-500/25 transition cursor-pointer">
                                                Buka Blokir
                                            </button>
                                        @else
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-500/30 bg-rose-500/15 px-2.5 py-1.5 text-xs font-medium text-rose-300 hover:bg-rose-500/25 transition cursor-pointer">
                                                Hentikan Akses
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-zinc-400">
                                Belum ada data client DHCP Leases dari router ini. Pastikan Script Winbox terbaru sudah dijalankan di MikroTik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
