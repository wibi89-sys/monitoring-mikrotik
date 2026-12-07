@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $canViewClients = auth()->user()->hasPermission('view_clients');
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">{{ $appBranding['dashboard_title'] ?? 'NOC Monitoring Dashboard' }}</h1>
            @if (! empty($appBranding['dashboard_subtitle']))
                <p class="text-xs sm:text-sm text-zinc-400 mt-0.5">{{ $appBranding['dashboard_subtitle'] }}</p>
            @endif
        </div>

        <div class="flex items-center justify-between sm:justify-end gap-2 sm:gap-3">
            <div class="inline-flex items-center gap-2 rounded-xl border border-zinc-800 bg-zinc-900 px-3 py-2 text-xs text-zinc-300">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-500"></span>
                </span>
                <span>Auto 15s</span>
                <span class="text-zinc-500">•</span>
                <span id="last-updated" class="text-zinc-400 font-mono">{{ $updated_at }}</span>
            </div>
            <button type="button" id="btn-manual-refresh"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-800 bg-zinc-900 px-3.5 py-2 text-xs font-medium text-zinc-200 hover:bg-zinc-800 transition cursor-pointer">
                Refresh
            </button>
        </div>
    </div>

    {{-- Summary Cards (2x2 on mobile, 4-col on desktop) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400">Total Router</span>
                <span class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-zinc-800 flex items-center justify-center text-zinc-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7" />
                    </svg>
                </span>
            </div>
            <p id="stat-total" class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold text-white tabular-nums">{{ $summary['total_routers'] }}</p>
            <p class="mt-0.5 text-[11px] sm:text-xs text-zinc-500">Perangkat terdaftar</p>
        </div>

        <div class="rounded-2xl border border-emerald-500/20 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-emerald-400">Online</span>
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                </span>
            </div>
            <p id="stat-online" class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold text-emerald-400 tabular-nums">{{ $summary['online_routers'] }}</p>
            <p class="mt-0.5 text-[11px] sm:text-xs text-zinc-500">Aktif kirim metrik</p>
        </div>

        <div class="rounded-2xl border border-rose-500/20 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-rose-400">Offline</span>
                <span class="h-3 w-3 rounded-full bg-rose-500"></span>
            </div>
            <p id="stat-offline" class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold text-rose-400 tabular-nums">{{ $summary['offline_routers'] }}</p>
            <p class="mt-0.5 text-[11px] sm:text-xs text-zinc-500">Melewati timeout</p>
        </div>

        <div class="rounded-2xl border border-amber-500/20 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-amber-400">ISP Down</span>
                <span class="h-3 w-3 rounded-full bg-amber-500"></span>
            </div>
            <p id="stat-isp-down" class="mt-2 sm:mt-3 text-2xl sm:text-3xl font-bold text-amber-400 tabular-nums">{{ $summary['isp_down_count'] }}</p>
            <p class="mt-0.5 text-[11px] sm:text-xs text-zinc-500">Link WAN down</p>
        </div>
    </div>

    {{-- Router List Container --}}
    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 sm:py-4 border-b border-zinc-800">
            <h2 class="text-sm font-semibold text-white">Daftar Router &amp; Status ISP</h2>
            @if (auth()->user()->hasPermission('manage_routers'))
                <a href="{{ route('routers.index') }}" class="text-xs font-medium text-cyan-400 hover:text-cyan-300">
                    Kelola Router →
                </a>
            @endif
        </div>

        {{-- Mobile Cards (< md) --}}
        <div id="router-mobile-list" class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($routers as $router)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ $router['detail_url'] }}" class="font-semibold text-base text-white hover:text-cyan-400 block truncate">
                                {{ $router['router_name'] }}
                            </a>
                            <p class="text-xs text-zinc-400 mt-0.5 truncate">
                                {{ $router['location'] }}
                                @if ($router['board_name'])
                                    <span class="text-zinc-600">•</span> {{ $router['board_name'] }}
                                @endif
                            </p>
                        </div>
                        @if ($router['status'] === 'online')
                            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-400">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                                </span>
                                Online
                            </span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-400">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                                </span>
                                Offline
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 rounded-xl bg-zinc-950/60 border border-zinc-800/80 p-3">
                        <div>
                            <div class="flex items-center justify-between text-[11px] text-zinc-400 mb-1">
                                <span>CPU</span>
                                <span class="font-mono text-zinc-200">{{ $router['cpu_load'] !== null ? $router['cpu_load'].'%' : '-' }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                <div class="h-full rounded-full {{ ($router['cpu_load'] ?? 0) >= 80 ? 'bg-rose-500' : (($router['cpu_load'] ?? 0) >= 60 ? 'bg-amber-400' : 'bg-cyan-400') }}"
                                     style="width: {{ min(100, (int) ($router['cpu_load'] ?? 0)) }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-[11px] text-zinc-400 mb-1">
                                <span>RAM</span>
                                <span class="font-mono text-zinc-200">{{ $router['ram_percent'] !== null ? $router['ram_percent'].'%' : '-' }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                <div class="h-full rounded-full {{ ($router['ram_percent'] ?? 0) >= 85 ? 'bg-rose-500' : (($router['ram_percent'] ?? 0) >= 65 ? 'bg-amber-400' : 'bg-indigo-400') }}"
                                     style="width: {{ min(100, (float) ($router['ram_percent'] ?? 0)) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-400">
                        <span class="font-mono text-zinc-300">Up: {{ $router['uptime'] ?? '-' }}</span>
                        <span>↓ {{ $router['rx_formatted'] }} • ↑ {{ $router['tx_formatted'] }}</span>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($router['isps'] as $isp)
                            @if ($isp['status'] === 'up')
                                <span class="inline-flex items-center gap-1 rounded-md border border-emerald-500/25 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                    {{ $isp['isp_label'] }}
                                    @if ($isp['latency_ms'] !== null)
                                        <span class="text-emerald-400/80 font-mono">{{ $isp['latency_ms'] }}ms</span>
                                    @endif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-md border border-rose-500/30 bg-rose-500/15 px-2 py-0.5 text-[11px] font-medium text-rose-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
                                    {{ $isp['isp_label'] }} DOWN
                                </span>
                            @endif
                        @empty
                            <span class="text-xs text-zinc-500">Belum ada data ISP</span>
                        @endforelse
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-zinc-500 border-t border-zinc-800/70 mt-1">
                        <span class="truncate">{{ $router['last_seen_human'] }}{{ $router['public_ip'] ? ' • '.$router['public_ip'] : '' }}</span>
                        <div class="flex items-center gap-2 shrink-0 pt-1">
                            @if ($canViewClients)
                                <a href="{{ $router['clients_url'] }}"
                                   class="rounded-lg border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-1 text-xs font-medium text-indigo-300">
                                    Client ({{ $router['clients_count'] }})
                                </a>
                            @endif
                            <a href="{{ $router['detail_url'] }}"
                               class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-xs font-medium text-zinc-200">
                                Detail →
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-sm text-zinc-400">
                    Belum ada router yang dapat diakses untuk akun ini.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table (md+) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-medium">Router / Cabang</th>
                        <th class="px-4 py-3.5 text-left font-medium">Status</th>
                        <th class="px-4 py-3.5 text-left font-medium">CPU</th>
                        <th class="px-4 py-3.5 text-left font-medium">RAM</th>
                        <th class="px-4 py-3.5 text-left font-medium">Uptime &amp; Traffic</th>
                        <th class="px-4 py-3.5 text-left font-medium">Multi-ISP</th>
                        <th class="px-4 py-3.5 text-right font-medium">Last Seen</th>
                        <th class="px-5 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody id="router-table-body" class="divide-y divide-zinc-800/80">
                    @forelse ($routers as $router)
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-4">
                                <a href="{{ $router['detail_url'] }}" class="font-semibold text-white hover:text-cyan-400 transition block">
                                    {{ $router['router_name'] }}
                                </a>
                                <div class="text-xs text-zinc-400 mt-0.5">
                                    {{ $router['location'] }}
                                    @if ($router['board_name'])
                                        <span class="text-zinc-600">•</span> {{ $router['board_name'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($router['status'] === 'online')
                                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-400">
                                        <span class="relative flex h-2 w-2">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                                        </span>
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-2 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-400">
                                        <span class="relative flex h-2 w-2">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                                        </span>
                                        Offline
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($router['cpu_load'] !== null)
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs text-zinc-200 w-9">{{ $router['cpu_load'] }}%</span>
                                        <div class="w-16 h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                            <div class="h-full rounded-full {{ $router['cpu_load'] >= 80 ? 'bg-rose-500' : ($router['cpu_load'] >= 60 ? 'bg-amber-400' : 'bg-cyan-400') }}"
                                                 style="width: {{ min(100, $router['cpu_load']) }}%"></div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-500">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($router['ram_percent'] !== null)
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs text-zinc-200 w-11">{{ $router['ram_percent'] }}%</span>
                                        <div class="w-16 h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                            <div class="h-full rounded-full {{ $router['ram_percent'] >= 85 ? 'bg-rose-500' : ($router['ram_percent'] >= 65 ? 'bg-amber-400' : 'bg-indigo-400') }}"
                                                 style="width: {{ min(100, $router['ram_percent']) }}%"></div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-500">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-xs text-zinc-200 font-mono">{{ $router['uptime'] ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-400 mt-0.5">
                                    ↓ {{ $router['rx_formatted'] }} • ↑ {{ $router['tx_formatted'] }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($router['isps'] as $isp)
                                        @if ($isp['status'] === 'up')
                                            <span class="inline-flex items-center gap-1 rounded-md border border-emerald-500/25 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-300">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                                {{ $isp['isp_label'] }}
                                                @if ($isp['latency_ms'] !== null)
                                                    <span class="text-emerald-400/80 font-mono">{{ $isp['latency_ms'] }}ms</span>
                                                @endif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-md border border-rose-500/30 bg-rose-500/15 px-2 py-0.5 text-[11px] font-medium text-rose-300">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
                                                {{ $isp['isp_label'] }} DOWN
                                            </span>
                                        @endif
                                    @empty
                                        <span class="text-xs text-zinc-500">Belum ada data ISP</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <div class="text-xs text-zinc-300">{{ $router['last_seen_human'] }}</div>
                                @if ($router['public_ip'])
                                    <div class="text-[11px] text-zinc-500 font-mono mt-0.5">{{ $router['public_ip'] }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($canViewClients)
                                        <a href="{{ $router['clients_url'] }}"
                                           class="rounded-lg border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-1.5 text-xs font-medium text-indigo-300 hover:bg-indigo-500/25 transition">
                                            Client LAN ({{ $router['clients_count'] }})
                                        </a>
                                    @endif
                                    <a href="{{ $router['detail_url'] }}"
                                       class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-sm text-zinc-400">
                                Belum ada router yang dapat diakses untuk akun ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const tableBody = document.getElementById('router-table-body');
        const mobileList = document.getElementById('router-mobile-list');
        const statTotal = document.getElementById('stat-total');
        const statOnline = document.getElementById('stat-online');
        const statOffline = document.getElementById('stat-offline');
        const statIspDown = document.getElementById('stat-isp-down');
        const lastUpdated = document.getElementById('last-updated');
        const refreshBtn = document.getElementById('btn-manual-refresh');
        const canViewClients = @json(auth()->user()->hasPermission('view_clients'));

        function escapeHtml(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderStatusBadge(status) {
            if (status === 'online') {
                return `
                    <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-400">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                        </span>
                        Online
                    </span>
                `;
            }

            return `
                <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-400">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                    </span>
                    Offline
                </span>
            `;
        }

        function renderCpu(cpu) {
            if (cpu === null || cpu === undefined) {
                return '<span class="text-xs text-zinc-500">-</span>';
            }
            const barClass = cpu >= 80 ? 'bg-rose-500' : (cpu >= 60 ? 'bg-amber-400' : 'bg-cyan-400');
            return `
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs text-zinc-200 w-9">${escapeHtml(cpu)}%</span>
                    <div class="w-16 h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full ${barClass}" style="width: ${Math.min(100, Number(cpu))}%"></div>
                    </div>
                </div>
            `;
        }

        function renderRam(ram) {
            if (ram === null || ram === undefined) {
                return '<span class="text-xs text-zinc-500">-</span>';
            }
            const barClass = ram >= 85 ? 'bg-rose-500' : (ram >= 65 ? 'bg-amber-400' : 'bg-indigo-400');
            return `
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs text-zinc-200 w-11">${escapeHtml(ram)}%</span>
                    <div class="w-16 h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full ${barClass}" style="width: ${Math.min(100, Number(ram))}%"></div>
                    </div>
                </div>
            `;
        }

        function renderIsps(isps) {
            if (!Array.isArray(isps) || isps.length === 0) {
                return '<span class="text-xs text-zinc-500">Belum ada data ISP</span>';
            }
            return isps.map((isp) => {
                if (isp.status === 'up') {
                    const lat = isp.latency_ms !== null && isp.latency_ms !== undefined
                        ? `<span class="text-emerald-400/80 font-mono">${escapeHtml(isp.latency_ms)}ms</span>`
                        : '';
                    return `
                        <span class="inline-flex items-center gap-1 rounded-md border border-emerald-500/25 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            ${escapeHtml(isp.isp_label)} ${lat}
                        </span>
                    `;
                }
                return `
                    <span class="inline-flex items-center gap-1 rounded-md border border-rose-500/30 bg-rose-500/15 px-2 py-0.5 text-[11px] font-medium text-rose-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
                        ${escapeHtml(isp.isp_label)} DOWN
                    </span>
                `;
            }).join('');
        }

        function renderRows(routers) {
            if (!Array.isArray(routers) || routers.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center text-sm text-zinc-400">
                            Belum ada router yang dapat diakses untuk akun ini.
                        </td>
                    </tr>
                `;
                mobileList.innerHTML = `
                    <div class="px-4 py-10 text-center text-sm text-zinc-400">
                        Belum ada router yang dapat diakses untuk akun ini.
                    </div>
                `;
                return;
            }

            tableBody.innerHTML = routers.map((router) => `
                <tr class="hover:bg-zinc-800/40 transition">
                    <td class="px-5 py-4">
                        <a href="${escapeHtml(router.detail_url)}" class="font-semibold text-white hover:text-cyan-400 transition block">
                            ${escapeHtml(router.router_name)}
                        </a>
                        <div class="text-xs text-zinc-400 mt-0.5">
                            ${escapeHtml(router.location)}
                            ${router.board_name ? `<span class="text-zinc-600">•</span> ${escapeHtml(router.board_name)}` : ''}
                        </div>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap">${renderStatusBadge(router.status)}</td>
                    <td class="px-4 py-4 whitespace-nowrap">${renderCpu(router.cpu_load)}</td>
                    <td class="px-4 py-4 whitespace-nowrap">${renderRam(router.ram_percent)}</td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <div class="text-xs text-zinc-200 font-mono">${escapeHtml(router.uptime ?? '-')}</div>
                        <div class="text-[11px] text-zinc-400 mt-0.5">
                            ↓ ${escapeHtml(router.rx_formatted)} • ↑ ${escapeHtml(router.tx_formatted)}
                        </div>
                    </td>
                    <td class="px-4 py-4"><div class="flex flex-wrap gap-1.5">${renderIsps(router.isps)}</div></td>
                    <td class="px-4 py-4 text-right whitespace-nowrap">
                        <div class="text-xs text-zinc-300">${escapeHtml(router.last_seen_human)}</div>
                        ${router.public_ip ? `<div class="text-[11px] text-zinc-500 font-mono mt-0.5">${escapeHtml(router.public_ip)}</div>` : ''}
                    </td>
                    <td class="px-5 py-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            ${canViewClients ? `
                                <a href="${escapeHtml(router.clients_url)}"
                                   class="rounded-lg border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-1.5 text-xs font-medium text-indigo-300 hover:bg-indigo-500/25 transition">
                                    Client LAN (${escapeHtml(router.clients_count ?? 0)})
                                </a>
                            ` : ''}
                            <a href="${escapeHtml(router.detail_url)}"
                               class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition">
                                Detail
                            </a>
                        </div>
                    </td>
                </tr>
            `).join('');

            mobileList.innerHTML = routers.map((router) => {
                const cpuBar = (router.cpu_load ?? 0) >= 80 ? 'bg-rose-500' : ((router.cpu_load ?? 0) >= 60 ? 'bg-amber-400' : 'bg-cyan-400');
                const ramBar = (router.ram_percent ?? 0) >= 85 ? 'bg-rose-500' : ((router.ram_percent ?? 0) >= 65 ? 'bg-amber-400' : 'bg-indigo-400');

                return `
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="${escapeHtml(router.detail_url)}" class="font-semibold text-base text-white hover:text-cyan-400 block truncate">
                                    ${escapeHtml(router.router_name)}
                                </a>
                                <p class="text-xs text-zinc-400 mt-0.5 truncate">
                                    ${escapeHtml(router.location)}${router.board_name ? ` • ${escapeHtml(router.board_name)}` : ''}
                                </p>
                            </div>
                            ${renderStatusBadge(router.status)}
                        </div>
                        <div class="grid grid-cols-2 gap-3 rounded-xl bg-zinc-950/60 border border-zinc-800/80 p-3">
                            <div>
                                <div class="flex items-center justify-between text-[11px] text-zinc-400 mb-1">
                                    <span>CPU</span>
                                    <span class="font-mono text-zinc-200">${router.cpu_load !== null && router.cpu_load !== undefined ? escapeHtml(router.cpu_load) + '%' : '-'}</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                    <div class="h-full rounded-full ${cpuBar}" style="width: ${Math.min(100, Number(router.cpu_load ?? 0))}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-[11px] text-zinc-400 mb-1">
                                    <span>RAM</span>
                                    <span class="font-mono text-zinc-200">${router.ram_percent !== null && router.ram_percent !== undefined ? escapeHtml(router.ram_percent) + '%' : '-'}</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                                    <div class="h-full rounded-full ${ramBar}" style="width: ${Math.min(100, Number(router.ram_percent ?? 0))}%"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-400">
                            <span class="font-mono text-zinc-300">Up: ${escapeHtml(router.uptime ?? '-')}</span>
                            <span>↓ ${escapeHtml(router.rx_formatted)} • ↑ ${escapeHtml(router.tx_formatted)}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">${renderIsps(router.isps)}</div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-zinc-500 border-t border-zinc-800/70 mt-1">
                            <span class="truncate">${escapeHtml(router.last_seen_human)}${router.public_ip ? ' • ' + escapeHtml(router.public_ip) : ''}</span>
                            <div class="flex items-center gap-2 shrink-0 pt-1">
                                ${canViewClients ? `
                                    <a href="${escapeHtml(router.clients_url)}"
                                       class="rounded-lg border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-1 text-xs font-medium text-indigo-300">
                                        Client (${escapeHtml(router.clients_count ?? 0)})
                                    </a>
                                ` : ''}
                                <a href="${escapeHtml(router.detail_url)}"
                                   class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-xs font-medium text-zinc-200">
                                    Detail →
                                </a>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function refreshDashboard() {
            try {
                const response = await fetch('/api/dashboard-status', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) return;

                const data = await response.json();
                statTotal.textContent = data.summary.total_routers;
                statOnline.textContent = data.summary.online_routers;
                statOffline.textContent = data.summary.offline_routers;
                statIspDown.textContent = data.summary.isp_down_count;
                lastUpdated.textContent = data.updated_at;
                renderRows(data.routers);
            } catch (error) {
                console.error('Failed to refresh dashboard status:', error);
            }
        }

        refreshBtn?.addEventListener('click', refreshDashboard);
        setInterval(refreshDashboard, 15000);
    })();
</script>
@endpush
