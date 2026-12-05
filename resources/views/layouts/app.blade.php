<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Monitoring Mikrotik') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased selection:bg-cyan-500/30 selection:text-cyan-200">
    @php
        $authUser = auth()->user();
        $canViewDashboard = $authUser?->hasPermission('view_dashboard') ?? false;
        $canViewRouters = $authUser && ($authUser->hasPermission('manage_routers') || $authUser->hasPermission('view_dashboard') || $authUser->hasPermission('view_clients'));
        $canManageUsers = $authUser?->hasPermission('manage_users') ?? false;
        $canManageSettings = $authUser?->hasPermission('manage_settings') ?? false;
    @endphp
    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 border-b border-zinc-800/80 bg-zinc-950/95 backdrop-blur">
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <div class="flex h-14 sm:h-16 items-center justify-between gap-2 sm:gap-4">
                    <div class="flex items-center gap-4 lg:gap-6 min-w-0">
                        <a href="{{ $canViewDashboard ? route('dashboard') : route('routers.index') }}" class="flex items-center gap-2.5 min-w-0">
                            <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                                </svg>
                            </span>
                            <div class="truncate">
                                <span class="text-sm font-semibold tracking-tight text-white block leading-tight truncate">Monitoring Mikrotik</span>
                                <span class="text-[11px] text-zinc-400 hidden sm:block leading-tight">NOC Multi-Router &amp; ISP</span>
                            </div>
                        </a>

                        <nav class="hidden md:flex items-center gap-1">
                            @if ($canViewDashboard)
                                <a href="{{ route('dashboard') }}"
                                   class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    Dashboard
                                </a>
                            @endif
                            @if ($canViewRouters)
                                <a href="{{ route('routers.index') }}"
                                   class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('routers.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    Router
                                </a>
                            @endif
                            @if ($canManageUsers)
                                <a href="{{ route('users.index') }}"
                                   class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    Pengguna
                                </a>
                            @endif
                            @if ($canManageSettings)
                                <a href="{{ route('settings.index') }}"
                                   class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    Pengaturan
                                </a>
                            @endif
                        </nav>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <span class="hidden sm:inline-flex items-center gap-2 rounded-full border border-zinc-800 bg-zinc-900 px-3 py-1 text-xs text-zinc-300">
                            <span class="h-2 w-2 rounded-full {{ $authUser->isAdmin() ? 'bg-cyan-400' : 'bg-emerald-400' }}"></span>
                            <span class="max-w-[160px] truncate">{{ $authUser->name }}</span>
                            <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-zinc-800 text-zinc-400">{{ $authUser->isAdmin() ? 'Admin' : 'Operator' }}</span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 sm:px-3 py-1.5 text-xs font-medium text-zinc-300 hover:bg-zinc-800 hover:text-white transition cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span class="hidden xs:inline sm:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="flex md:hidden items-center gap-1.5 pb-2.5 overflow-x-auto no-scrollbar">
                    @if ($canViewDashboard)
                        <a href="{{ route('dashboard') }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Dashboard
                        </a>
                    @endif
                    @if ($canViewRouters)
                        <a href="{{ route('routers.index') }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('routers.*') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Router
                        </a>
                    @endif
                    @if ($canManageUsers)
                        <a href="{{ route('users.index') }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Pengguna
                        </a>
                    @endif
                    @if ($canManageSettings)
                        <a href="{{ route('settings.index') }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Pengaturan
                        </a>
                    @endif
                </nav>
            </div>
        </header>

        <main class="flex-1 mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8 py-4 sm:py-6">
            @if (session('success'))
                <div class="mb-4 sm:mb-5 flex items-center justify-between rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs sm:text-sm text-emerald-300">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 sm:mb-5 flex items-center justify-between rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs sm:text-sm text-rose-300">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 sm:mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs sm:text-sm text-rose-300">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
