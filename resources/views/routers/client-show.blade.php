@extends('layouts.app')

@section('title', ($client->hostname ?: $client->ip_address).' — Detail Client')

@section('content')
    @php
        $canBlockClients = auth()->user()->hasPermission('block_clients');
    @endphp

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5 sm:mb-6">
        <div>
            <div class="flex items-center gap-2 text-xs text-zinc-400">
                <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                <span class="text-zinc-700">/</span>
                <a href="{{ route('routers.show', $router) }}" class="hover:text-white">{{ $router->router_name }}</a>
                <span class="text-zinc-700">/</span>
                <a href="{{ route('routers.clients.index', $router) }}" class="hover:text-white">Client LAN</a>
                @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2.5 mt-2">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">{{ $client->hostname ?: 'Unknown Device' }}</h1>
                @if ($client->is_blocked)
                    <span class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/15 px-3 py-1 text-xs font-medium text-rose-400">
                        {{ $client->blocked_applied ? 'Akses Diblokir (Aktif di MikroTik)' : 'Akses Diblokir (Menunggu Sync)' }}
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/15 px-3 py-1 text-xs font-medium text-emerald-400">
                        Akses Diizinkan
                    </span>
                @endif
                @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-zinc-400 mt-1.5 leading-relaxed">
                IP: <span class="font-mono text-cyan-300">{{ $client->ip_address }}</span>
                • MAC: <span class="font-mono text-zinc-300">{{ $client->mac_address }}</span>
                • DHCP: <span class="text-zinc-300">{{ $client->dhcp_server ?? '-' }}</span>
                • Status: <span class="text-zinc-300">{{ ucfirst($client->lease_status) }}</span>
                • Last seen: <span class="text-zinc-300">{{ $client->last_seen?->diffForHumans() ?? '-' }}</span>
            </p>
        </div>

        @if ($canBlockClients)
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('routers.clients.limit', [$router, $client]) }}" class="flex items-center gap-2">
                    @csrf
                    <input type="text" name="bandwidth_limit" value="{{ old('bandwidth_limit', $client->bandwidth_limit) }}"
                           placeholder="Up/Down e.g. 2M/5M"
                           class="w-36 sm:w-44 rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-xs font-mono text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none">
                    <button type="submit"
                            class="rounded-xl border border-amber-500/30 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-500/25 transition cursor-pointer">
                        Set Limit
                    </button>
                </form>

                <form method="POST" action="{{ route('routers.clients.toggle-block', [$router, $client]) }}" class="flex-1 sm:flex-none">
                    @csrf
                    @if ($client->is_blocked)
                        <button type="submit"
                                class="w-full sm:w-auto rounded-xl border border-emerald-500/30 bg-emerald-500/15 px-4 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/25 transition cursor-pointer">
                            Buka Blokir Akses
                        </button>
                    @else
                        <button type="submit"
                                onclick="return confirm('Hentikan akses internet untuk {{ $client->ip_address }}?')"
                                class="w-full sm:w-auto rounded-xl border border-rose-500/30 bg-rose-500/15 px-4 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-500/25 transition cursor-pointer">
                            Hentikan Akses Internet
                        </button>
                    @endif
                </form>

                <form method="POST" action="{{ route('routers.clients.destroy', [$router, $client]) }}"
                      onsubmit="return confirm('Hapus catatan client ini dari database?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-xl border border-zinc-800 bg-zinc-900 px-3.5 py-2 text-xs font-medium text-zinc-400 hover:text-rose-300 hover:border-rose-500/30 transition cursor-pointer">
                        Hapus
                    </button>
                </form>
                @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
        @endif
    </div>

    <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-zinc-800">
            <h2 class="text-sm font-semibold text-white">Aktivitas Tujuan &amp; Domain yang Dibuka</h2>
            <p class="text-xs text-zinc-400 mt-0.5">Koneksi aktif: {{ $client->active_connections }} • 100 tujuan terbaru</p>
        </div>

        {{-- Mobile Cards (< md) --}}
        <div class="md:hidden divide-y divide-zinc-800/80">
            @forelse ($activities as $activity)
                <div class="p-4 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-medium text-sm text-white break-all">{{ $activity->domain ?: $activity->dst_address }}</span>
                        <span class="shrink-0 inline-flex items-center rounded-md border border-zinc-700 bg-zinc-950 px-2 py-0.5 text-[11px] font-mono text-cyan-300">
                            {{ $activity->serviceLabel() }}@if($activity->dst_port):{{ $activity->dst_port }}@endif
                        </span>
                        @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
                    <div class="flex items-center justify-between text-xs text-zinc-400">
                        <span class="font-mono">{{ $activity->dst_address }}</span>
                        <span>{{ $activity->hit_count }}x • {{ $activity->last_seen_at?->diffForHumans() }}</span>
                        @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
                    @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
            @empty
                <div class="px-4 py-10 text-center text-sm text-zinc-500">
                    Belum ada aktivitas koneksi yang tercatat untuk client ini.
                    @if ($client->bandwidth_limit)
                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-mono font-medium text-amber-300">
                        Limit {{ $client->bandwidth_limit }} ({{ $client->limit_applied ? 'Aktif' : 'Pending' }})
                    </span>
                @endif
            </div>
            @endforelse
        </div>

        {{-- Desktop Table (md+) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-800 text-sm">
                <thead class="bg-zinc-950/60 text-xs uppercase tracking-wider text-zinc-400">
                    <tr>
                        <th class="px-5 py-3 text-left font-medium">Domain / Host</th>
                        <th class="px-4 py-3 text-left font-medium">IP Tujuan</th>
                        <th class="px-4 py-3 text-left font-medium">Layanan / Port</th>
                        <th class="px-4 py-3 text-left font-medium">Terdeteksi</th>
                        <th class="px-5 py-3 text-right font-medium">Terakhir Akses</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/80">
                    @forelse ($activities as $activity)
                        <tr class="hover:bg-zinc-800/40 transition">
                            <td class="px-5 py-3.5 font-medium text-white">
                                {{ $activity->domain ?: '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-zinc-300">{{ $activity->dst_address }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border border-zinc-700 bg-zinc-950 px-2 py-0.5 text-xs font-mono text-cyan-300">
                                    {{ $activity->serviceLabel() }}
                                    @if ($activity->dst_port)
                                        ({{ $activity->dst_port }}/{{ $activity->protocol }})
                                    @endif
                                </span>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-zinc-300">{{ $activity->hit_count }}x</td>
                            <td class="px-5 py-3.5 text-right text-xs text-zinc-400">
                                {{ $activity->last_seen_at?->format('Y-m-d H:i:s') }}
                                <span class="text-zinc-600">({{ $activity->last_seen_at?->diffForHumans() }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">
                                Belum ada aktivitas koneksi yang tercatat untuk client ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
