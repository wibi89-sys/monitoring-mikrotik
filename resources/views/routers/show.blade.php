@extends('layouts.app')

@section('title', $router->router_name)

@section('content')
    @php
        $canViewClients = auth()->user()->hasPermission('view_clients');
    @endphp

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5 sm:mb-6">
        <div>
            <div class="flex items-center gap-2 text-xs text-zinc-400">
                <a href="{{ route('dashboard') }}" class="hover:text-white">← Dashboard</a>
                <span class="text-zinc-700">/</span>
                <a href="{{ route('routers.index') }}" class="hover:text-white">Router</a>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 mt-2">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">{{ $router->router_name }}</h1>
                @if ($router->status === 'online')
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-3 py-1 text-xs font-medium text-emerald-400">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                        </span>
                        Online
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 rounded-full border border-rose-500/30 bg-rose-500/15 px-3 py-1 text-xs font-medium text-rose-400">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                        Offline
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-zinc-400 mt-1.5 leading-relaxed">
                {{ $router->location }}
                • IP: <span class="font-mono text-zinc-300">{{ $router->public_ip ?? '-' }}</span>
                • Board: <span class="text-zinc-300">{{ $router->board_name ?? '-' }}</span>
                • ROS: <span class="font-mono text-zinc-300">{{ $router->ros_version ?? '-' }}</span>
                • S/N: <span class="font-mono text-zinc-300">{{ $router->serial_number ?? '-' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1.5 overflow-x-auto">
                @foreach (['1h' => '1 Jam', '6h' => '6 Jam', '24h' => '24 Jam', '7d' => '7 Hari'] as $rangeKey => $rangeLabel)
                    <a href="{{ route('routers.show', ['router' => $router, 'range' => $rangeKey]) }}"
                       class="rounded-xl px-3 py-2 text-xs font-medium border whitespace-nowrap transition {{ $activeRange === $rangeKey ? 'border-cyan-500/40 bg-cyan-500/15 text-cyan-300' : 'border-zinc-800 bg-zinc-900 text-zinc-400 hover:text-white' }}">
                        {{ $rangeLabel }}
                    </a>
                @endforeach
            </div>
            @if ($canViewClients)
                <a href="{{ route('routers.clients.index', $router) }}"
                   class="rounded-xl border border-indigo-500/30 bg-indigo-500/15 px-3.5 py-2 text-xs font-semibold text-indigo-300 hover:bg-indigo-500/25 transition">
                    Client LAN ({{ $router->clients_count ?? 0 }})
                </a>
            @endif
            @if ($canManageRouters)
                <button type="button" onclick="document.getElementById('detail-script-modal').classList.remove('hidden')"
                        class="rounded-xl border border-cyan-500/30 bg-cyan-500/15 px-3.5 py-2 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/25 transition cursor-pointer">
                    Script Winbox
                </button>
            @endif
        </div>
    </div>

    {{-- Sub-navigasi Halaman Router --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-1 mb-5 sm:mb-6 border-b border-zinc-800/80">
        <a href="{{ route('routers.show', $router) }}"
           class="px-3.5 py-2 rounded-t-xl text-xs font-semibold whitespace-nowrap border-b-2 border-cyan-400 text-white bg-zinc-900/80">
            Detail &amp; Grafik
        </a>
        @if ($canViewClients)
            <a href="{{ route('routers.clients.index', $router) }}"
               class="px-3.5 py-2 rounded-t-xl text-xs font-medium whitespace-nowrap border-b-2 border-transparent text-indigo-300 hover:text-white hover:bg-zinc-900/50 transition">
                Client LAN ({{ $router->clients_count ?? 0 }})
            </a>
        @endif
        <a href="#static-hosts-section"
           class="px-3.5 py-2 rounded-t-xl text-xs font-medium whitespace-nowrap border-b-2 border-transparent text-zinc-400 hover:text-white hover:bg-zinc-900/50 transition">
            IP Statis ({{ $router->hosts->count() }})
        </a>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400">CPU Load</span>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <p class="text-2xl sm:text-3xl font-bold text-cyan-400 tabular-nums">
                    {{ $latestStats['cpu_load'] !== null ? $latestStats['cpu_load'].'%' : '-' }}
                </p>
                <span class="text-[11px] text-zinc-500 hidden sm:inline">Realtime</span>
            </div>
            <div class="mt-3 w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                <div class="h-full rounded-full {{ ($latestStats['cpu_load'] ?? 0) >= 80 ? 'bg-rose-500' : (($latestStats['cpu_load'] ?? 0) >= 60 ? 'bg-amber-400' : 'bg-cyan-400') }}"
                     style="width: {{ min(100, (int) ($latestStats['cpu_load'] ?? 0)) }}%"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400">RAM Usage</span>
            <div class="mt-2 flex flex-wrap items-baseline justify-between gap-1">
                <p class="text-2xl sm:text-3xl font-bold text-indigo-400 tabular-nums">
                    {{ $latestStats['ram_percent'] !== null ? $latestStats['ram_percent'].'%' : '-' }}
                </p>
                @if ($latestStats['total_memory_mb'] !== null)
                    <span class="text-[10px] sm:text-xs font-mono text-zinc-400">
                        {{ $latestStats['used_memory_mb'] }}/{{ $latestStats['total_memory_mb'] }}MB
                    </span>
                @endif
            </div>
            <div class="mt-3 w-full h-1.5 rounded-full bg-zinc-800 overflow-hidden">
                <div class="h-full rounded-full {{ ($latestStats['ram_percent'] ?? 0) >= 85 ? 'bg-rose-500' : (($latestStats['ram_percent'] ?? 0) >= 65 ? 'bg-amber-400' : 'bg-indigo-400') }}"
                     style="width: {{ min(100, (float) ($latestStats['ram_percent'] ?? 0)) }}%"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400">Uptime</span>
            <p class="mt-2 text-lg sm:text-2xl font-bold font-mono text-white truncate">
                {{ $latestStats['uptime'] ?? '-' }}
            </p>
            <p class="mt-2 text-[11px] sm:text-xs text-zinc-500 truncate">
                {{ $router->last_seen?->diffForHumans() ?? 'Belum pernah' }}
            </p>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <span class="text-[11px] sm:text-xs font-medium uppercase tracking-wider text-zinc-400">Traffic WAN</span>
            <div class="mt-2 space-y-1 text-xs sm:text-sm">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-emerald-400 font-medium">↓ RX</span>
                    <span class="font-mono text-white truncate">{{ $latestStats['rx_formatted'] }}</span>
                </div>
                <div class="flex items-center justify-between gap-1">
                    <span class="text-amber-400 font-medium">↑ TX</span>
                    <span class="font-mono text-white truncate">{{ $latestStats['tx_formatted'] }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-5 sm:mb-6">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3 sm:mb-4">
                <h2 class="text-sm font-semibold text-white">Historis CPU &amp; RAM (%)</h2>
                <span class="text-xs text-zinc-400">Range: {{ strtoupper($activeRange) }}</span>
            </div>
            <div class="h-56 sm:h-64">
                <canvas id="cpuRamChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3 sm:mb-4">
                <h2 class="text-sm font-semibold text-white">Traffic WAN (Mbps)</h2>
                <span class="text-xs text-zinc-400">RX / TX</span>
            </div>
            <div class="h-56 sm:h-64">
                <canvas id="trafficChart"></canvas>
            </div>
        </div>
    </div>

    {{-- ISP Status --}}
    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden mb-5 sm:mb-6">
        <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-zinc-800">
            <h2 class="text-sm font-semibold text-white">Status Per Interface ISP</h2>
        </div>

        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($router->isps as $isp)
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium text-white truncate">{{ $isp->isp_label }}</p>
                        <p class="text-xs font-mono text-zinc-400 mt-0.5 truncate">
                            {{ $isp->interface_name }} • {{ $isp->ping_target }}
                        </p>
                        <p class="text-[11px] text-zinc-500 mt-0.5">{{ $isp->updated_at?->diffForHumans() }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        @if ($isp->status === 'up')
                            <span class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">UP</span>
                        @else
                            <span class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-xs font-medium text-rose-400">DOWN</span>
                        @endif
                        <p class="font-mono text-xs text-zinc-300 mt-1">{{ $isp->latency_ms !== null ? $isp->latency_ms.' ms' : '-' }}</p>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-zinc-500">
                    Belum ada data interface ISP dari router ini.
                </div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 text-left font-medium">Label ISP</th>
                        <th class="px-4 py-3 text-left font-medium">Interface</th>
                        <th class="px-4 py-3 text-left font-medium">Ping Target</th>
                        <th class="px-4 py-3 text-left font-medium">Latency</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($router->isps as $isp)
                        <tr>
                            <td class="px-5 py-3.5 font-medium text-white">{{ $isp->isp_label }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs text-zinc-300">{{ $isp->interface_name }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs text-zinc-400">{{ $isp->ping_target }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs text-zinc-200">
                                {{ $isp->latency_ms !== null ? $isp->latency_ms.' ms' : '-' }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($isp->status === 'up')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">
                                        UP
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-xs font-medium text-rose-400">
                                        DOWN
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs text-zinc-400">{{ $isp->updated_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-zinc-500">
                                Belum ada data interface ISP dari router ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Perangkat Internal / IP Statis --}}
    <div id="static-hosts-section" class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden mb-8">
        <div class="px-5 py-4 border-b border-zinc-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Monitoring Perangkat Internal / IP Statis</h2>
                <p class="text-xs text-zinc-400 mt-0.5">
                    Server lokal, AP, CCTV, atau switch yang tidak memakai DHCP Lease — diping lokal oleh MikroTik setiap menit.
                </p>
            </div>
            @if ($canManageRouters)
                <button type="button" onclick="document.getElementById('add-host-panel').classList.toggle('hidden')"
                        class="w-full sm:w-auto rounded-xl border border-cyan-500/30 bg-cyan-500/15 px-3.5 py-2 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/25 transition cursor-pointer">
                    + Tambah IP Statis
                </button>
            @endif
        </div>

        @if ($canManageRouters)
            <div id="add-host-panel" class="{{ $errors->hasAny(['name', 'ip_address', 'category']) ? '' : 'hidden' }} border-b border-zinc-800 bg-zinc-950/60 p-4 sm:p-5">
                <form method="POST" action="{{ route('routers.hosts.store', $router) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-4">
                        <label for="host_name" class="block text-xs text-zinc-400 mb-1">Nama Perangkat</label>
                        <input id="host_name" name="name" type="text" required value="{{ old('name') }}" placeholder="Contoh: Server Internal"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="host_ip" class="block text-xs text-zinc-400 mb-1">IP Address</label>
                        <input id="host_ip" name="ip_address" type="text" required value="{{ old('ip_address') }}" placeholder="192.168.0.100"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm font-mono text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="host_category" class="block text-xs text-zinc-400 mb-1">Kategori</label>
                        <select id="host_category" name="category"
                                class="w-full rounded-xl border border-zinc-800 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            @foreach ($hostCategories as $catKey => $catLabel)
                                <option value="{{ $catKey }}" @selected(old('category', 'server') === $catKey)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit"
                                class="w-full rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Mobile Host Cards (< md) --}}
        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($router->hosts as $host)
                <div class="p-4 space-y-2.5 {{ !$host->is_active ? 'opacity-60' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-white truncate">{{ $host->name }}</p>
                            <p class="font-mono text-xs text-cyan-300 mt-0.5">{{ $host->ip_address }}</p>
                            <p class="text-[11px] text-zinc-500 mt-0.5">{{ $host->categoryLabel() }} • {{ $host->last_checked_at?->diffForHumans() ?? 'Belum diping' }}</p>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            @if (!$host->is_active)
                                <span class="inline-flex items-center rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-[11px] font-medium text-zinc-400">Nonaktif</span>
                            @elseif ($host->status === 'up')
                                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-medium text-emerald-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> UP
                                </span>
                            @elseif ($host->status === 'down')
                                <span class="inline-flex items-center gap-1 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-[11px] font-medium text-rose-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span> DOWN
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-[11px] font-medium text-zinc-300">Menunggu Sync</span>
                            @endif
                            <div class="font-mono text-xs text-zinc-300">{{ $host->latency_ms !== null ? $host->latency_ms.' ms' : '—' }}</div>
                        </div>
                    </div>
                    @if ($canManageRouters)
                        <div class="flex gap-2 pt-1">
                            <form method="POST" action="{{ route('routers.hosts.update', [$router, $host]) }}" class="flex-1">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $host->name }}">
                                <input type="hidden" name="ip_address" value="{{ $host->ip_address }}">
                                <input type="hidden" name="category" value="{{ $host->category }}">
                                <input type="hidden" name="is_active" value="{{ $host->is_active ? '0' : '1' }}">
                                <button type="submit" class="w-full rounded-xl border border-zinc-700 bg-zinc-800 px-3 py-1.5 text-xs font-medium text-zinc-200 cursor-pointer">
                                    {{ $host->is_active ? 'Pause' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('routers.hosts.destroy', [$router, $host]) }}"
                                  onsubmit="return confirm('Hapus IP statis {{ $host->ip_address }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-rose-500/30 bg-rose-500/15 px-3 py-1.5 text-xs font-medium text-rose-300 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-4 py-8 text-center text-xs text-zinc-500">
                    Belum ada perangkat IP statis. Klik <span class="text-cyan-400">+ Tambah IP Statis</span> untuk memantau server internal (mis. <span class="font-mono">192.168.0.100</span>).
                </div>
            @endforelse
        </div>

        {{-- Desktop Host Table (md+) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 text-left font-medium">Perangkat</th>
                        <th class="px-5 py-3 text-left font-medium">IP Address</th>
                        <th class="px-5 py-3 text-left font-medium">Kategori</th>
                        <th class="px-5 py-3 text-left font-medium">Status</th>
                        <th class="px-5 py-3 text-left font-medium">Latency</th>
                        <th class="px-5 py-3 text-left font-medium">Terakhir Cek</th>
                        @if ($canManageRouters)
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($router->hosts as $host)
                        <tr class="hover:bg-zinc-800/40 transition {{ !$host->is_active ? 'opacity-60' : '' }}">
                            <td class="px-5 py-3.5 font-medium text-white">{{ $host->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-cyan-300">{{ $host->ip_address }}</td>
                            <td class="px-5 py-3.5 text-xs text-zinc-400">{{ $host->categoryLabel() }}</td>
                            <td class="px-5 py-3.5">
                                @if (!$host->is_active)
                                    <span class="inline-flex items-center rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-xs font-medium text-zinc-400">Nonaktif</span>
                                @elseif ($host->status === 'up')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> UP
                                    </span>
                                @elseif ($host->status === 'down')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-500/30 bg-rose-500/15 px-2.5 py-0.5 text-xs font-medium text-rose-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span> DOWN
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-zinc-700 bg-zinc-800 px-2.5 py-0.5 text-xs font-medium text-zinc-300">Menunggu Sync</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-zinc-300">{{ $host->latency_ms !== null ? $host->latency_ms.' ms' : '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-zinc-400">{{ $host->last_checked_at?->diffForHumans() ?? 'Belum diping' }}</td>
                            @if ($canManageRouters)
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" action="{{ route('routers.hosts.update', [$router, $host]) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="name" value="{{ $host->name }}">
                                            <input type="hidden" name="ip_address" value="{{ $host->ip_address }}">
                                            <input type="hidden" name="category" value="{{ $host->category }}">
                                            <input type="hidden" name="is_active" value="{{ $host->is_active ? '0' : '1' }}">
                                            <button type="submit" class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition cursor-pointer">
                                                {{ $host->is_active ? 'Pause' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('routers.hosts.destroy', [$router, $host]) }}"
                                              onsubmit="return confirm('Hapus IP statis {{ $host->ip_address }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-500/30 bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-300 hover:bg-rose-500/25 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageRouters ? 7 : 6 }}" class="px-5 py-8 text-center text-sm text-zinc-500">
                                Belum ada perangkat IP statis. Klik <span class="text-cyan-400">+ Tambah IP Statis</span> untuk memantau server internal (mis. <span class="font-mono">192.168.0.100</span>).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Alert Logs --}}
    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-zinc-800">
            <h2 class="text-sm font-semibold text-white">Riwayat Alert Logs (50 Terbaru)</h2>
        </div>

        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($alertLogs as $log)
                @php
                    $isDownAlert = in_array($log->alert_type, ['router_offline', 'isp_down'], true);
                @endphp
                <div class="p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex rounded-md px-2 py-0.5 text-[11px] font-medium border {{ $isDownAlert ? 'border-rose-500/30 bg-rose-500/15 text-rose-300' : 'border-emerald-500/30 bg-emerald-500/15 text-emerald-300' }}">
                            {{ $log->alert_type }}
                        </span>
                        <span class="text-[11px] {{ $log->is_sent ? 'text-emerald-400' : 'text-zinc-500' }}">
                            {{ $log->is_sent ? 'Terkirim' : 'Tidak terkirim' }}
                        </span>
                    </div>
                    <p class="text-xs text-zinc-200 leading-relaxed">{{ $log->message }}</p>
                    <p class="font-mono text-[11px] text-zinc-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</p>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-zinc-500">
                    Belum ada catatan alert untuk router ini.
                </div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 text-left font-medium">Waktu</th>
                        <th class="px-4 py-3 text-left font-medium">Tipe</th>
                        <th class="px-4 py-3 text-left font-medium">Pesan</th>
                        <th class="px-5 py-3 text-right font-medium">Notifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($alertLogs as $log)
                        <tr>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-zinc-400">
                                {{ $log->created_at?->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @php
                                    $isDownAlert = in_array($log->alert_type, ['router_offline', 'isp_down'], true);
                                @endphp
                                <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium border {{ $isDownAlert ? 'border-rose-500/30 bg-rose-500/15 text-rose-300' : 'border-emerald-500/30 bg-emerald-500/15 text-emerald-300' }}">
                                    {{ $log->alert_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-zinc-200">{{ $log->message }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($log->is_sent)
                                    <span class="text-xs text-emerald-400">Terkirim</span>
                                @else
                                    <span class="text-xs text-zinc-500">Tidak terkirim</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-sm text-zinc-500">
                                Belum ada catatan alert untuk router ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($canManageRouters)
        {{-- Script Modal --}}
        <div id="detail-script-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-3 sm:p-4 backdrop-blur-sm">
            <div class="w-full max-w-3xl max-h-[92vh] overflow-y-auto rounded-2xl border border-zinc-800 bg-zinc-900 p-5 sm:p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base sm:text-lg font-semibold text-white truncate">Script Winbox — {{ $router->router_name }}</h3>
                    <button type="button" onclick="document.getElementById('detail-script-modal').classList.add('hidden')" class="text-zinc-400 hover:text-white cursor-pointer p-1">✕</button>
                </div>
                <textarea id="detail-winbox-code" readonly rows="14"
                          class="w-full rounded-xl border border-zinc-800 bg-zinc-950 p-3 sm:p-4 font-mono text-xs text-emerald-300 focus:outline-none"></textarea>
                <div class="mt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span id="detail-copy-feedback" class="text-xs text-emerald-400 opacity-0 transition">✓ Script berhasil disalin!</span>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('detail-script-modal').classList.add('hidden')"
                                class="rounded-xl border border-zinc-700 px-4 py-2 text-sm text-zinc-300 hover:bg-zinc-800 cursor-pointer">
                            Tutup
                        </button>
                        <button type="button" onclick="copyDetailScript()"
                                class="rounded-xl bg-cyan-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 cursor-pointer">
                            Copy to Clipboard
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    const chartData = @json($chartData);

    function initCharts() {
        if (typeof window.Chart === 'undefined') return;

        const gridColor = 'rgba(63, 63, 70, 0.4)';
        const tickColor = '#a1a1aa';
        const pointRadius = chartData.labels.length <= 3 ? 4 : 2;

        new window.Chart(document.getElementById('cpuRamChart'), {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'CPU Load (%)',
                        data: chartData.cpu,
                        borderColor: '#22d3ee',
                        backgroundColor: 'rgba(34, 211, 238, 0.12)',
                        tension: 0.3,
                        fill: true,
                        pointRadius,
                    },
                    {
                        label: 'RAM Usage (%)',
                        data: chartData.ram,
                        borderColor: '#818cf8',
                        backgroundColor: 'rgba(129, 140, 248, 0.12)',
                        tension: 0.3,
                        fill: true,
                        pointRadius,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        grid: { color: gridColor },
                        ticks: { color: tickColor, callback: (v) => v + '%' },
                    },
                    x: { grid: { color: gridColor }, ticks: { color: tickColor, maxTicksLimit: 6 } },
                },
                plugins: { legend: { labels: { color: '#e4e4e7' } } },
            },
        });

        new window.Chart(document.getElementById('trafficChart'), {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Download RX (Mbps)',
                        data: chartData.rx_mbps,
                        borderColor: '#34d399',
                        backgroundColor: 'rgba(52, 211, 153, 0.12)',
                        tension: 0.3,
                        fill: true,
                        pointRadius,
                    },
                    {
                        label: 'Upload TX (Mbps)',
                        data: chartData.tx_mbps,
                        borderColor: '#fbbf24',
                        backgroundColor: 'rgba(251, 191, 36, 0.10)',
                        tension: 0.3,
                        fill: true,
                        pointRadius,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor } },
                    x: { grid: { color: gridColor }, ticks: { color: tickColor, maxTicksLimit: 6 } },
                },
                plugins: { legend: { labels: { color: '#e4e4e7' } } },
            },
        });
    }

    document.addEventListener('DOMContentLoaded', initCharts);

    async function copyDetailScript() {
        const el = document.getElementById('detail-winbox-code');
        const feedback = document.getElementById('detail-copy-feedback');
        if (!el) return;
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(el.value);
        } else {
            el.select();
            document.execCommand('copy');
        }
        feedback.classList.remove('opacity-0');
        setTimeout(() => feedback.classList.add('opacity-0'), 2500);
    }
</script>
@endpush
