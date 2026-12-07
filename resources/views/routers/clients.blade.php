@extends('layouts.app')

@section('title', $router ? 'Client LAN — '.$router->router_name : 'Monitor Client LAN')

@section('content')
    @php
        $canBlockClients = auth()->user()->hasPermission('block_clients');
        $canViewDashboard = auth()->user()->hasPermission('view_dashboard');
        $isGlobalView = ($isGlobal ?? false) || $router === null;
        $showRouterCol = $router === null;
    @endphp

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 sm:gap-4 mb-4 sm:mb-5">
        <div>
            <div class="flex items-center gap-2 text-xs text-zinc-400">
                @if ($canViewDashboard)
                    <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                    <span class="text-zinc-700">/</span>
                @endif
                @if ($router)
                    <a href="{{ route('routers.show', $router) }}" class="hover:text-white">{{ $router->router_name }}</a>
                    <span class="text-zinc-700">/</span>
                @endif
                <span class="text-zinc-200">Client LAN</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white mt-2">
                {{ $router ? 'Client LAN — '.$router->router_name : 'Monitor Client LAN (Semua Router)' }}
            </h1>
            <p class="text-xs sm:text-sm text-zinc-400 mt-0.5">
                Daftar perangkat DHCP Leases, aktivitas koneksi/domain, limit bandwidth, dan kontrol blokir akses internet.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($router && $canViewDashboard)
                <a href="{{ route('routers.show', $router) }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2 text-xs font-medium text-zinc-200 hover:bg-zinc-800 transition">
                    ← Detail Router
                </a>
            @else
                <a href="{{ route('routers.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2 text-xs font-medium text-zinc-200 hover:bg-zinc-800 transition">
                    Daftar Router
                </a>
            @endif
        </div>
    </div>

    {{-- Router Switcher Tabs --}}
    @if (isset($accessibleRouters) && $accessibleRouters->isNotEmpty())
        <div class="flex items-center gap-1.5 overflow-x-auto pb-2 mb-4 sm:mb-5">
            <a href="{{ route('clients.index') }}"
               class="px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap border transition {{ $router === null ? 'border-indigo-500/40 bg-indigo-500/20 text-indigo-200' : 'border-zinc-800 bg-zinc-900/70 text-zinc-400 hover:text-white' }}">
                Semua Router ({{ $accessibleRouters->sum('clients_count') }})
            </a>
            @foreach ($accessibleRouters as $rItem)
                <a href="{{ route('routers.clients.index', $rItem) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap border transition {{ $router?->id === $rItem->id ? 'border-indigo-500/40 bg-indigo-500/20 text-indigo-200' : 'border-zinc-800 bg-zinc-900/70 text-zinc-400 hover:text-white' }}">
                    {{ $rItem->router_name }} ({{ $rItem->clients_count }})
                </a>
            @endforeach
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-3 gap-2.5 sm:gap-4 mb-5 sm:mb-6">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-3.5 sm:p-5">
            <span class="text-[10px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400 block">Total</span>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-500/20 bg-zinc-900/70 p-3.5 sm:p-5">
            <span class="text-[10px] sm:text-xs font-medium uppercase tracking-wider text-emerald-400 block">Bound</span>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-emerald-400 tabular-nums">{{ $summary['bound'] }}</p>
        </div>
        <div class="rounded-2xl border border-rose-500/20 bg-zinc-900/70 p-3.5 sm:p-5">
            <span class="text-[10px] sm:text-xs font-medium uppercase tracking-wider text-rose-400 block">Diblokir</span>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-rose-400 tabular-nums">{{ $summary['blocked'] }}</p>
        </div>
    </div>

    {{-- Filter & Search --}}
    <form method="GET" action="{{ $router && !$isGlobalView ? route('routers.clients.index', $router) : route('clients.index') }}" class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 mb-4 sm:mb-5">
        @if ($isGlobalView && $router)
            <input type="hidden" name="router_id" value="{{ $router->id }}">
        @endif
        <input type="text" name="q" value="{{ $search }}"
               placeholder="Cari hostname, IP, MAC, atau catatan..."
               class="flex-1 rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">

        <div class="flex gap-2">
            <select name="filter"
                    class="flex-1 sm:flex-none rounded-xl border border-zinc-800 bg-zinc-900 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                <option value="all" @selected($filter === 'all')>Semua Status</option>
                <option value="bound" @selected($filter === 'bound')>Aktif (Bound)</option>
                <option value="blocked" @selected($filter === 'blocked')>Diblokir</option>
                <option value="limited" @selected($filter === 'limited')>Terlimit Bandwidth</option>
                <option value="offline" @selected($filter === 'offline')>Waiting / Offline</option>
            </select>

            <button type="submit"
                    class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
                Filter
            </button>
        </div>
    </form>

    <div class="mb-4 sm:mb-5 rounded-xl border border-zinc-800 bg-zinc-900/50 px-4 py-3 text-xs text-zinc-400 leading-relaxed">
        <strong class="text-zinc-200">Catatan:</strong> Perintah <strong>Hentikan Akses / Buka Blokir</strong> diterapkan otomatis oleh MikroTik setiap interval scheduler (≤ 1 menit).
    </div>

    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($clients as $client)
                @php $clientRouterId = $router?->id ?? $client->router_id; @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            @if ($showRouterCol && $client->router)
                                <span class="inline-flex items-center rounded-md border border-zinc-700 bg-zinc-950 px-2 py-0.5 text-[10px] font-medium text-zinc-300 mb-1">
                                    {{ $client->router->router_name }}
                                </span>
                            @endif
                            <a href="{{ route('routers.clients.show', [$clientRouterId, $client]) }}"
                               class="font-semibold text-base text-white hover:text-cyan-400 block truncate">
                                {{ $client->hostname ?: 'Unknown Device' }}
                            </a>
                            <p class="font-mono text-xs text-cyan-300 mt-0.5">{{ $client->ip_address }}</p>
                            <p class="font-mono text-[11px] text-zinc-500">{{ $client->mac_address }}</p>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            @if ($client->is_blocked)
                                <span class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-[11px] font-medium text-rose-400">
                                    {{ $client->blocked_applied ? 'Diblokir' : 'Pending Blokir' }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-medium text-emerald-300">
                                    Diizinkan
                                </span>
                            @endif
                            <div class="text-[11px] text-zinc-400">{{ ucfirst($client->lease_status) }}</div>
                        </div>
                    </div>

                    @if ($client->activities->isNotEmpty())
                        <div class="flex flex-wrap gap-1">
                            @foreach ($client->activities as $act)
                                <span class="inline-flex items-center rounded-md border border-zinc-700/80 bg-zinc-950 px-2 py-0.5 text-[11px] font-mono text-zinc-300">
                                    {{ $act->domain ?: $act->dst_address }}@if($act->dst_port):{{ $act->dst_port }}@endif
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-zinc-800 bg-zinc-950/60 px-3 py-2">
                        <div class="text-xs">
                            <span class="text-zinc-400">Limit BW:</span>
                            @if ($client->bandwidth_limit)
                                <span class="font-mono font-medium text-amber-300">{{ $client->bandwidth_limit }}</span>
                                <span class="text-[11px] {{ $client->limit_applied ? 'text-emerald-400' : 'text-zinc-500' }}">
                                    ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                                </span>
                            @else
                                <span class="text-zinc-500">Unlimited</span>
                            @endif
                        </div>
                        @if ($canBlockClients)
                            @php
                                $presets = ['' => 'Unlimited', '512k/512k' => '512K', '1M/1M' => '1M/1M', '2M/2M' => '2M/2M', '5M/5M' => '5M/5M', '10M/10M' => '10M/10M'];
                                $isCustom = $client->bandwidth_limit && !array_key_exists($client->bandwidth_limit, $presets);
                            @endphp
                            <form method="POST" action="{{ route('routers.clients.limit', [$clientRouterId, $client]) }}">
                                @csrf
                                <select name="bandwidth_limit" onchange="this.form.submit()"
                                        class="rounded-lg border border-zinc-700 bg-zinc-900 px-2.5 py-1 text-xs font-mono text-white focus:border-cyan-500 focus:outline-none cursor-pointer">
                                    @foreach ($presets as $val => $label)
                                        <option value="{{ $val }}" @selected(($client->bandwidth_limit ?? '') === $val)>{{ $label }}</option>
                                    @endforeach
                                    @if ($isCustom)
                                        <option value="{{ $client->bandwidth_limit }}" selected>{{ $client->bandwidth_limit }}</option>
                                    @endif
                                </select>
                            </form>
                        @endif
                    </div>

                    <div class="flex gap-2 pt-1">
                        <a href="{{ route('routers.clients.show', [$clientRouterId, $client]) }}"
                           class="flex-1 rounded-xl border border-zinc-700 bg-zinc-800 px-3 py-2 text-xs font-medium text-zinc-200 text-center">
                            Detail Aktivitas
                        </a>
                        @if ($canBlockClients)
                            <form method="POST" action="{{ route('routers.clients.toggle-block', [$clientRouterId, $client]) }}" class="flex-1"
                                  onsubmit="return confirm('{{ $client->is_blocked ? 'Buka blokir akses internet untuk '.$client->ip_address.'?' : 'Blokir akses internet untuk '.$client->ip_address.'?' }}');">
                                @csrf
                                @if ($client->is_blocked)
                                    <button type="submit"
                                            class="w-full rounded-xl border border-emerald-500/30 bg-emerald-500/15 px-3 py-2 text-xs font-medium text-emerald-300 cursor-pointer">
                                        Buka Blokir
                                    </button>
                                @else
                                    <button type="submit"
                                            class="w-full rounded-xl border border-rose-500/30 bg-rose-500/15 px-3 py-2 text-xs font-medium text-rose-300 cursor-pointer">
                                        Hentikan Akses
                                    </button>
                                @endif
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-sm text-zinc-400">
                    Belum ada data client DHCP Leases dari router ini.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table (md+) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Perangkat / Hostname</th>
                        @if ($showRouterCol)
                            <th class="px-4 py-3.5 text-left font-medium">Router</th>
                        @endif
                        <th class="px-4 py-3.5 text-left font-medium">IP &amp; MAC</th>
                        <th class="px-4 py-3.5 text-left font-medium">Status Lease</th>
                        <th class="px-4 py-3.5 text-left font-medium">Aktivitas Terbaru</th>
                        <th class="px-4 py-3.5 text-left font-medium">Limit Bandwidth</th>
                        <th class="px-4 py-3.5 text-left font-medium">Akses</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($clients as $client)
                        @php $clientRouterId = $router?->id ?? $client->router_id; @endphp
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('routers.clients.show', [$clientRouterId, $client]) }}"
                                   class="font-semibold text-white hover:text-cyan-400 transition block">
                                    {{ $client->hostname ?: 'Unknown Device' }}
                                </a>
                                @if ($client->comment)
                                    <span class="text-xs text-zinc-400">{{ $client->comment }}</span>
                                @elseif ($client->dhcp_server)
                                    <span class="text-xs text-zinc-500">DHCP: {{ $client->dhcp_server }}</span>
                                @endif
                            </td>
                            @if ($showRouterCol)
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <a href="{{ route('routers.clients.index', $clientRouterId) }}" class="text-xs font-medium text-indigo-300 hover:text-indigo-200">
                                        {{ $client->router?->router_name ?? '-' }}
                                    </a>
                                </td>
                            @endif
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
                                @if ($canBlockClients)
                                    @php
                                        $presets = ['' => 'Unlimited', '512k/512k' => '512k/512k', '1M/1M' => '1M/1M', '2M/2M' => '2M/2M', '5M/5M' => '5M/5M', '10M/10M' => '10M/10M'];
                                        $isCustom = $client->bandwidth_limit && !array_key_exists($client->bandwidth_limit, $presets);
                                    @endphp
                                    <form method="POST" action="{{ route('routers.clients.limit', [$clientRouterId, $client]) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <select name="bandwidth_limit" onchange="this.form.submit()"
                                                class="rounded-lg border border-zinc-700 bg-zinc-950 px-2 py-1 text-xs font-mono text-white focus:border-cyan-500 focus:outline-none cursor-pointer">
                                            @foreach ($presets as $val => $label)
                                                <option value="{{ $val }}" @selected(($client->bandwidth_limit ?? '') === $val)>{{ $label }}</option>
                                            @endforeach
                                            @if ($isCustom)
                                                <option value="{{ $client->bandwidth_limit }}" selected>{{ $client->bandwidth_limit }}</option>
                                            @endif
                                        </select>
                                        @if ($client->bandwidth_limit)
                                            <span title="{{ $client->limit_applied ? 'Simple Queue aktif di MikroTik' : 'Menunggu sinkronisasi ke MikroTik' }}"
                                                  class="h-2 w-2 rounded-full {{ $client->limit_applied ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                                        @endif
                                    </form>
                                @else
                                    @if ($client->bandwidth_limit)
                                        <span class="font-mono text-xs text-amber-300">{{ $client->bandwidth_limit }}</span>
                                        <span class="block text-[11px] {{ $client->limit_applied ? 'text-emerald-400' : 'text-zinc-500' }}">
                                            {{ $client->limit_applied ? 'Aktif' : 'Pending' }}
                                        </span>
                                    @else
                                        <span class="text-xs text-zinc-500">Unlimited</span>
                                    @endif
                                @endif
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
                                    <a href="{{ route('routers.clients.show', [$clientRouterId, $client]) }}"
                                       class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition">
                                        Detail
                                    </a>
                                    @if ($canBlockClients)
                                        <form method="POST" action="{{ route('routers.clients.toggle-block', [$clientRouterId, $client]) }}"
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
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showRouterCol ? 8 : 7 }}" class="px-5 py-12 text-center text-sm text-zinc-400">
                                Belum ada data client DHCP Leases. Pastikan Script Winbox terbaru sudah dijalankan di MikroTik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($canBlockClients)
        <p class="mt-3 text-xs text-zinc-500">
            Catatan Limit Bandwidth: aturan dibuat otomatis di <span class="font-mono text-zinc-400">/queue simple</span> MikroTik saat siklus ingest berikutnya (per 1 menit). Jika router memakai <span class="font-mono text-zinc-400">FastTrack</span> di Firewall Filter, trafik yang ter-FastTrack akan melewati Simple Queue kecuali dikecualikan.
        </p>
    @endif
@endsection
