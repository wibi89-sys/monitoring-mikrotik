# Monitoring Mikrotik (Laravel 13 + MySQL + RouterOS v7.18+)

Aplikasi NOC untuk memantau status online/offline multi-router MikroTik, resource CPU/RAM, traffic WAN, status & latency multi-ISP, serta notifikasi otomatis via WhatsApp (Fonnte / Webhook) dan Telegram Bot API.

## Fitur Utama

- **Dashboard NOC Dark Mode** (`/`): Summary cards, status router dengan badge berdenyut, indikator CPU/RAM/Uptime, status & latency tiap ISP, serta auto-refresh setiap 15 detik (`/api/dashboard-status`).
- **Manajemen Router** (`/routers`): CRUD router, regenerate `api_token` 64-karakter, dan modal **Script Winbox** siap salin dengan URL domain & token otomatis.
- **Detail Router** (`/routers/{router}`): Grafik historis CPU, RAM, dan Traffic WAN (Chart.js), status per interface ISP, serta riwayat `alert_logs`.
- **Pengaturan & Notifikasi** (`/settings`): Konfigurasi `offline_timeout_minutes`, webhook WhatsApp/Fonnte, Telegram Bot API, serta tombol **Test Kirim Notifikasi**.
- **Ingest API & Scheduler**: Endpoint `POST /api/ingest` (`X-API-Token`, rate limit 60/menit), deteksi router offline otomatis tiap menit (`routers:check-offline`), dan pembersihan metrik harian > 7 hari (`metrics:prune`).

---

## Instalasi Lokal (Laragon / Development)

```bash
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Akun login default hasil seeder:
- **Email:** `admin@mikrotik.local`
- **Password:** `admin123`

---

## Instalasi di Server Produksi via SSH

1. **Login ke server via SSH & clone repository:**
   ```bash
   ssh user@server-ip
   cd /var/www
   git clone https://github.com/wibi89-sys/monitoring-mikrotik.git
   cd monitoring-mikrotik
   ```

2. **Install dependensi & build aset:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```

3. **Konfigurasi `.env` produksi & database MySQL:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   nano .env
   ```
   Pastikan nilai berikut disesuaikan:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=monitoring_mikrotik
   DB_USERNAME=db_user
   DB_PASSWORD=db_password
   ```

4. **Jalankan migrasi, seeder, dan optimasi cache:**
   ```bash
   php artisan migrate --seed --force
   chmod +x deploy.sh
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. **Atur permission direktori `storage` dan `bootstrap/cache`:**
   ```bash
   chown -R www-data:www-data storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   ```

---

## Konfigurasi Cron Job (Wajib untuk Scheduler)

Laravel Scheduler membutuhkan satu entri Cron Job agar pengecekan router offline (`everyMinute`) dan pembersihan metrik 7 hari (`daily`) berjalan otomatis:

```bash
crontab -e
```

Tambahkan baris berikut (ganti `/var/www/monitoring-mikrotik` sesuai lokasi project di server):

```cron
* * * * * cd /var/www/monitoring-mikrotik && php artisan schedule:run >> /dev/null 2>&1
```

---

## Auto-Deploy dengan GitHub Actions (`.github/workflows/deploy.yml`)

Setiap kali ada push ke branch `main`, workflow akan masuk ke server via SSH (`appleboy/ssh-action`) dan menjalankan `bash deploy.sh`.

Tambahkan **Repository Secrets** di GitHub (`Settings → Secrets and variables → Actions`):

| Secret | Keterangan |
| :--- | :--- |
| `SSH_HOST` | IP atau hostname server |
| `SSH_USERNAME` | Username SSH (mis. `ubuntu` atau `deploy`) |
| `SSH_KEY` | Private SSH key (`~/.ssh/id_ed25519`) |
| `SSH_PORT` | Port SSH (opsional, default `22`) |
| `DEPLOY_PATH` | Path project di server (mis. `/var/www/monitoring-mikrotik`) |

---

## Pemasangan Script di MikroTik (RouterOS v7.18+)

1. Masuk ke menu **Manajemen Router** (`/routers`), tambah router baru.
2. Klik tombol **Script Winbox** pada router tersebut lalu klik **Copy to Clipboard**.
3. Buka **Winbox → New Terminal**, paste script (template juga tersedia di [`mikrotik/monitor_template.rsc`](mikrotik/monitor_template.rsc)).
4. Sesuaikan variabel `wanIface` dan daftar `ispList` (`label`, `interface`, `routing-table`, `ping-target`) jika topologi router berbeda.
