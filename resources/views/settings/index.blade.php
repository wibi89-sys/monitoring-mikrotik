@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-white">Pengaturan Aplikasi, Monitoring &amp; Notifikasi</h1>
        <p class="text-sm text-zinc-400 mt-0.5">Kelola identitas aplikasi, credit footer, batas timeout, dan integrasi WhatsApp / Telegram</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-2xl border border-zinc-800 bg-zinc-900/70 p-6">
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <h2 class="text-sm font-semibold text-white mb-1">Identitas, Credit &amp; Teks Aplikasi</h2>
                    <p class="text-xs text-zinc-400 mb-4">Mengubah nama aplikasi, subjudul, credit footer, dan keterangan di halaman login maupun dashboard.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="app_name" class="block text-sm text-zinc-300 mb-1.5">Nama Aplikasi</label>
                            <input id="app_name" name="app_name" type="text" maxlength="80"
                                   value="{{ old('app_name', $settings['app_name'] ?? 'Monitoring Mikrotik') }}"
                                   placeholder="Monitoring Mikrotik"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        </div>

                        <div>
                            <label for="app_tagline" class="block text-sm text-zinc-300 mb-1.5">Subjudul Header (Tagline)</label>
                            <input id="app_tagline" name="app_tagline" type="text" maxlength="120"
                                   value="{{ old('app_tagline', $settings['app_tagline'] ?? '') }}"
                                   placeholder="NOC Multi-Router & ISP"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="app_credit" class="block text-sm text-zinc-300 mb-1.5">Teks Credit / Footer Aplikasi</label>
                            <input id="app_credit" name="app_credit" type="text" maxlength="200"
                                   value="{{ old('app_credit', $settings['app_credit'] ?? '') }}"
                                   placeholder="© 2026 Monitoring Mikrotik • Tim IT / NOC"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <p class="mt-1 text-xs text-zinc-500">Tampil di footer seluruh halaman dan bawah form login (kosongkan jika tidak ingin menampilkan footer).</p>
                        </div>

                        <div>
                            <label for="dashboard_title" class="block text-sm text-zinc-300 mb-1.5">Judul Halaman Dashboard</label>
                            <input id="dashboard_title" name="dashboard_title" type="text" maxlength="120"
                                   value="{{ old('dashboard_title', $settings['dashboard_title'] ?? 'NOC Monitoring Dashboard') }}"
                                   placeholder="NOC Monitoring Dashboard"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        </div>

                        <div>
                            <label for="dashboard_subtitle" class="block text-sm text-zinc-300 mb-1.5">Deskripsi Dashboard</label>
                            <input id="dashboard_subtitle" name="dashboard_subtitle" type="text" maxlength="200"
                                   value="{{ old('dashboard_subtitle', $settings['dashboard_subtitle'] ?? '') }}"
                                   placeholder="Status realtime router MikroTik dan konektivitas multi-ISP"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="login_subtitle" class="block text-sm text-zinc-300 mb-1.5">Keterangan Halaman Login</label>
                            <input id="login_subtitle" name="login_subtitle" type="text" maxlength="180"
                                   value="{{ old('login_subtitle', $settings['login_subtitle'] ?? '') }}"
                                   placeholder="Masuk ke NOC Dashboard untuk memantau router & ISP"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <hr class="border-zinc-800">

                <div>
                    <h2 class="text-sm font-semibold text-white mb-3">Monitoring, Anti-Flapping &amp; Timeout</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="offline_timeout_minutes" class="block text-sm text-zinc-300 mb-1.5">
                                Timeout Router Offline (menit)
                            </label>
                            <input id="offline_timeout_minutes" name="offline_timeout_minutes" type="number" min="1" max="1440"
                                   value="{{ old('offline_timeout_minutes', $settings['offline_timeout_minutes']) }}"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <p class="mt-1 text-xs text-zinc-500">
                                Router ditandai offline jika tidak ada metrik melebihi menit ini.
                            </p>
                        </div>

                        <div>
                            <label for="isp_down_threshold" class="block text-sm text-zinc-300 mb-1.5">
                                Ambang Kegagalan Berturut (Anti-Flapping)
                            </label>
                            <input id="isp_down_threshold" name="isp_down_threshold" type="number" min="1" max="10"
                                   value="{{ old('isp_down_threshold', $settings['isp_down_threshold'] ?? 2) }}"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <p class="mt-1 text-xs text-zinc-500">
                                Alert ISP / Host Down baru dikirim setelah gagal ping berturut-turut N kali (default: 2).
                            </p>
                        </div>

                        <div>
                            <label for="alert_cooldown_minutes" class="block text-sm text-zinc-300 mb-1.5">
                                Jeda Cooldown Alert (menit)
                            </label>
                            <input id="alert_cooldown_minutes" name="alert_cooldown_minutes" type="number" min="0" max="1440"
                                   value="{{ old('alert_cooldown_minutes', $settings['alert_cooldown_minutes'] ?? 5) }}"
                                   class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                            <p class="mt-1 text-xs text-zinc-500">
                                Jeda minimum antar alert untuk ISP / Host / Router yang sama (0 = tanpa jeda).
                            </p>
                        </div>
                    </div>
                </div>

                <hr class="border-zinc-800">

                <div>
                    <h2 class="text-sm font-semibold text-white mb-3">Channel Notifikasi</h2>
                    <label for="notification_channel" class="block text-sm text-zinc-300 mb-1.5">Channel Aktif</label>
                    <select id="notification_channel" name="notification_channel"
                            class="w-full sm:w-64 rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        <option value="none" @selected(old('notification_channel', $settings['notification_channel']) === 'none')>Nonaktif (None)</option>
                        <option value="fonnte" @selected(old('notification_channel', $settings['notification_channel']) === 'fonnte')>WhatsApp (Fonnte / Webhook)</option>
                        <option value="telegram" @selected(old('notification_channel', $settings['notification_channel']) === 'telegram')>Telegram Bot API</option>
                        <option value="both" @selected(old('notification_channel', $settings['notification_channel']) === 'both')>Keduanya (WhatsApp &amp; Telegram)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-zinc-800/80 bg-zinc-950/50 p-4">
                    <div class="sm:col-span-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-emerald-400">WhatsApp Webhook / Fonnte</h3>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="fonnte_api_url" class="block text-xs font-medium text-zinc-300 mb-1">URL Webhook / Fonnte Endpoint</label>
                        <input id="fonnte_api_url" name="fonnte_api_url" type="url"
                               value="{{ old('fonnte_api_url', $settings['fonnte_api_url']) }}"
                               placeholder="https://api.fonnte.com/send"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="fonnte_token" class="block text-xs font-medium text-zinc-300 mb-1">Fonnte API Token</label>
                        <input id="fonnte_token" name="fonnte_token" type="text"
                               value="{{ old('fonnte_token', $settings['fonnte_token']) }}"
                               placeholder="Token Authorization Fonnte"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="fonnte_target" class="block text-xs font-medium text-zinc-300 mb-1">Nomor WA / Group ID Global (Opsional)</label>
                        <input id="fonnte_target" name="fonnte_target" type="text"
                               value="{{ old('fonnte_target', $settings['fonnte_target']) }}"
                               placeholder="6281234567890"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                        <p class="mt-1 text-[11px] text-zinc-500">Kosongkan jika hanya ingin mengirim notifikasi ke nomor WhatsApp masing-masing user sesuai perangkat yang diakses.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-zinc-800/80 bg-zinc-950/50 p-4">
                    <div class="sm:col-span-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-cyan-400">Telegram Bot API</h3>
                    </div>
                    <div>
                        <label for="telegram_bot_token" class="block text-xs font-medium text-zinc-300 mb-1">Telegram Bot Token</label>
                        <input id="telegram_bot_token" name="telegram_bot_token" type="text"
                               value="{{ old('telegram_bot_token', $settings['telegram_bot_token']) }}"
                               placeholder="123456789:ABCdef..."
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="telegram_chat_id" class="block text-xs font-medium text-zinc-300 mb-1">Telegram Chat ID</label>
                        <input id="telegram_chat_id" name="telegram_chat_id" type="text"
                               value="{{ old('telegram_chat_id', $settings['telegram_chat_id']) }}"
                               placeholder="-100123456789"
                               class="w-full rounded-xl border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 hover:bg-cyan-400 transition cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-6 h-fit">
            <h2 class="text-sm font-semibold text-white">Uji Pengiriman Notifikasi</h2>
            <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">
                Pastikan Anda sudah menyimpan pengaturan channel dan kredensial di samping sebelum menekan tombol uji coba di bawah ini.
            </p>

            <form method="POST" action="{{ route('settings.test-notification') }}" class="mt-5">
                @csrf
                <button type="submit"
                        class="w-full rounded-xl border border-emerald-500/30 bg-emerald-500/15 px-4 py-2.5 text-sm font-semibold text-emerald-300 hover:bg-emerald-500/25 transition cursor-pointer">
                    Test Kirim Notifikasi
                </button>
            </form>
        </div>
    </div>
@endsection
