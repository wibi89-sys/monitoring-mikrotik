<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ $appBranding['app_name'] ?? config('app.name', 'Monitoring Mikrotik') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/80 p-8 shadow-2xl shadow-black/50 backdrop-blur">
            <div class="flex flex-col items-center text-center mb-8">
                <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                    </svg>
                </div>
                <h1 class="text-xl font-semibold tracking-tight text-white">{{ $appBranding['app_name'] ?? 'Monitoring Mikrotik' }}</h1>
                @if (! empty($appBranding['login_subtitle']))
                    <p class="mt-1 text-sm text-zinc-400">{{ $appBranding['login_subtitle'] }}</p>
                @endif
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-300 mb-1.5">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           placeholder="admin@mikrotik.local"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none focus:ring-1 focus:ring-cyan-500">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-300 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-cyan-500 focus:outline-none focus:ring-1 focus:ring-cyan-500">
                </div>

                <label class="flex items-center gap-2 text-sm text-zinc-400 cursor-pointer select-none">
                    <input type="checkbox" name="remember" value="1"
                           class="h-4 w-4 rounded border-zinc-700 bg-zinc-950 text-cyan-500 focus:ring-cyan-500">
                    Ingat sesi saya
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 focus:outline-none focus:ring-2 focus:ring-cyan-500/50 transition cursor-pointer">
                    Masuk Dashboard
                </button>
            </form>
        </div>
        @if (! empty($appBranding['app_credit']))
            <p class="mt-4 text-center text-xs text-zinc-500">{{ $appBranding['app_credit'] }}</p>
        @endif
    </div>
</body>
</html>
