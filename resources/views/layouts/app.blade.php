<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $appBranding['app_name'] ?? config('app.name', 'Monitoring Mikrotik') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased selection:bg-cyan-500/30 selection:text-cyan-200">
    @php
        $authUser = auth()->user();
        $canViewDashboard = $authUser?->hasPermission('view_dashboard') ?? false;
        $canViewClients = $authUser?->hasPermission('view_clients') ?? false;
        $canViewRouters = $authUser && ($authUser->hasPermission('manage_routers') || $authUser->hasPermission('view_dashboard') || $canViewClients);
        $canManageUsers = $authUser?->hasPermission('manage_users') ?? false;
        $canManageSettings = $authUser?->hasPermission('manage_settings') ?? false;
        $isRouterNavActive = request()->routeIs('routers.index', 'routers.show');
        $isClientNavActive = request()->routeIs('clients.*', 'routers.clients.*');
        $homeRoute = $canViewDashboard
            ? route('dashboard')
            : ($canViewRouters ? route('routers.index') : ($canViewClients ? route('clients.index') : route('settings.index')));
    @endphp
    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 border-b border-zinc-800/80 bg-zinc-950/95 backdrop-blur">
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <div class="flex h-14 sm:h-16 items-center justify-between gap-2 sm:gap-4">
                    <div class="flex items-center gap-4 lg:gap-6 min-w-0">
                        <a href="{{ $homeRoute }}" class="flex items-center gap-2.5 min-w-0">
                            <span class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                                </svg>
                            </span>
                            <div class="truncate">
                                <span class="text-sm font-semibold tracking-tight text-white block leading-tight truncate">{{ $appBranding['app_name'] ?? 'Monitoring Mikrotik' }}</span>
                                @if (! empty($appBranding['app_tagline']))
                                    <span class="text-[11px] text-zinc-400 hidden sm:block leading-tight truncate">{{ $appBranding['app_tagline'] }}</span>
                                @endif
                            </div>
                        </a>

                        <nav class="hidden md:flex items-center gap-1">
                            @if ($canViewDashboard)
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                    </svg>
                                    Dashboard
                                </a>
                            @endif
                            @if ($canViewRouters)
                                <a href="{{ route('routers.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $isRouterNavActive ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7" />
                                    </svg>
                                    Router
                                </a>
                            @endif
                            @if ($canViewClients)
                                <a href="{{ route('clients.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ $isClientNavActive ? 'bg-indigo-500/20 text-indigo-200 border border-indigo-500/30' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                                    </svg>
                                    Client LAN
                                </a>
                            @endif
                            @if ($canManageUsers)
                                <a href="{{ route('users.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                    Pengguna
                                </a>
                            @endif
                            @if ($canManageSettings)
                                <a href="{{ route('settings.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                    <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    Pengaturan
                                </a>
                            @endif
                        </nav>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <span class="inline-flex items-center gap-1.5 sm:gap-2 rounded-full border border-zinc-800 bg-zinc-900 px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs text-zinc-300">
                            <span class="h-2 w-2 rounded-full {{ $authUser->isAdmin() ? 'bg-cyan-400' : 'bg-emerald-400' }}"></span>
                            <span class="max-w-[90px] sm:max-w-[160px] truncate">{{ $authUser->name }}</span>
                            <span class="hidden sm:inline text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-zinc-800 text-zinc-400">{{ $authUser->isAdmin() ? 'Admin' : 'Operator' }}</span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 sm:px-3 py-1.5 text-xs font-medium text-zinc-300 hover:bg-zinc-800 hover:text-white transition cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="flex md:hidden items-center gap-1.5 pb-2.5 overflow-x-auto">
                    @if ($canViewDashboard)
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Dashboard
                        </a>
                    @endif
                    @if ($canViewRouters)
                        <a href="{{ route('routers.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ $isRouterNavActive ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Router
                        </a>
                    @endif
                    @if ($canViewClients)
                        <a href="{{ route('clients.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ $isClientNavActive ? 'bg-indigo-500/20 text-indigo-200 border border-indigo-500/30' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Client LAN
                        </a>
                    @endif
                    @if ($canManageUsers)
                        <a href="{{ route('users.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
                            Pengguna
                        </a>
                    @endif
                    @if ($canManageSettings)
                        <a href="{{ route('settings.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white border border-zinc-700' : 'text-zinc-400 bg-zinc-900/60 hover:text-white' }}">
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

        @if (! empty($appBranding['app_credit']))
            <footer class="border-t border-zinc-800/70 bg-zinc-950/60 py-3.5 px-3 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-zinc-500">
                    <span class="text-center sm:text-left">{{ $appBranding['app_credit'] }}</span>
                    <span class="font-mono text-[11px] text-zinc-600">{{ $appBranding['app_name'] ?? 'Monitoring Mikrotik' }}</span>
                </div>
            </footer>
        @endif
    </div>

    @stack('scripts')
</body>
</html>
