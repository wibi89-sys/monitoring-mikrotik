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
    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 border-b border-zinc-800/80 bg-zinc-950/90 backdrop-blur">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">
                    <div class="flex items-center gap-6">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                                </svg>
                            </span>
                            <div>
                                <span class="text-sm font-semibold tracking-tight text-white block leading-tight">Monitoring Mikrotik</span>
                                <span class="text-[11px] text-zinc-400 block leading-tight">NOC Multi-Router &amp; ISP</span>
                            </div>
                        </a>

                        <nav class="hidden md:flex items-center gap-1">
                            <a href="{{ route('dashboard') }}"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                Dashboard
                            </a>
                            <a href="{{ route('routers.index') }}"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('routers.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                Manajemen Router
                            </a>
                            <a href="{{ route('users.index') }}"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                Pengguna
                            </a>
                            <a href="{{ route('settings.index') }}"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-900' }}">
                                Pengaturan
                            </a>
                        </nav>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="hidden sm:inline-flex items-center gap-2 rounded-full border border-zinc-800 bg-zinc-900 px-3 py-1 text-xs text-zinc-300">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            {{ auth()->user()->email }}
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-900 px-3 py-1.5 text-xs font-medium text-zinc-300 hover:bg-zinc-800 hover:text-white transition cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="flex md:hidden items-center gap-1 pb-3 overflow-x-auto">
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('routers.index') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('routers.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">
                        Manajemen Router
                    </a>
                    <a href="{{ route('users.index') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('users.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">
                        Pengguna
                    </a>
                    <a href="{{ route('settings.index') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ request()->routeIs('settings.*') ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">
                        Pengaturan
                    </a>
                </nav>
            </div>
        </header>

        <main class="flex-1 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
            @if (session('success'))
                <div class="mb-5 flex items-center justify-between rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 flex items-center justify-between rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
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
