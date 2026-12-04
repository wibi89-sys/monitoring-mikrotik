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

## Instalasi di Shared Hosting cPanel via SSH

Contoh konfigurasi untuk domain `https://mikrotik.ditjenpasbanten.com/` dengan root project `/home/ditjenpa/mikrotik_app` dan DocumentRoot `/home/ditjenpa/mikrotik_app/public`:

1. **Hubungkan folder project ke Git (jika file awal di-upload manual/ZIP):**
   ```bash
   cd /home/ditjenpa/mikrotik_app
   git init
   git remote add origin https://github.com/wibi89-sys/monitoring-mikrotik.git
   git fetch origin
   git branch -M main
   git reset --hard origin/main
   ```
   *(Folder `vendor/` dan file `.env` yang sudah ada tidak terhapus karena masuk `.gitignore`.)*

2. **Pastikan versi PHP >= 8.3 di MultiPHP Manager cPanel**, serta isi `.env` produksi dan database MySQL (buat Database + User + Privileges di menu **MySQL Databases** cPanel):
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://mikrotik.ditjenpasbanten.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ditjenpa_mikrotik
   DB_USERNAME=ditjenpa_user
   DB_PASSWORD=password_mysql_anda
   ```

3. **Jalankan migrasi, seeder, dan cache:**
   ```bash
   /usr/local/bin/ea-php83 artisan key:generate --force
   /usr/local/bin/ea-php83 artisan migrate --seed --force
   chmod +x deploy.sh
   chmod -R 775 storage bootstrap/cache
   ```
   *(Ganti `ea-php83` menjadi `ea-php84` jika menggunakan PHP 8.4).*

---

## Konfigurasi Cron Job cPanel (Wajib untuk Scheduler)

Di menu **Cron Jobs** cPanel, pilih **Once Per Minute (`* * * * *`)** dan gunakan path binary PHP >= 8.3 (mis. `/usr/local/bin/ea-php83` atau `/usr/local/bin/ea-php84`):

```cron
* * * * * cd /home/ditjenpa/mikrotik_app && /usr/local/bin/ea-php83 artisan schedule:run >> /dev/null 2>&1
```

---

## Auto-Deploy / Update via `git pull origin main`

Karena hasil build Vite (`public/build/`) ikut di-commit ke repository, Anda bisa langsung melakukan update di server cPanel tanpa perlu Node.js di hosting:

```bash
cd /home/ditjenpa/mikrotik_app
git pull origin main
bash deploy.sh
```

*(Jika mengubah CSS/JS di lokal, jalankan `npm run build` sebelum `git commit` dan `git push origin main`.)*

### Opsional: Auto-Deploy GitHub Actions (`.github/workflows/deploy.yml`)

Setiap push ke branch `main`, workflow otomatis SSH ke server dan menjalankan `bash deploy.sh`. Tambahkan **Repository Secrets** di GitHub (`Settings → Secrets and variables → Actions`):

| Secret | Contoh Nilai cPanel |
| :--- | :--- |
| `SSH_HOST` | IP server atau domain SSH |
| `SSH_USERNAME` | `ditjenpa` |
| `SSH_KEY` | Private SSH key (yang public key-nya sudah di-authorize di cPanel **SSH Access**) |
| `SSH_PORT` | Port SSH hosting (default `22`, cek di info cPanel jika berbeda) |
| `DEPLOY_PATH` | `/home/ditjenpa/mikrotik_app` |

---

## Pemasangan Script di MikroTik (RouterOS v7.18+)

1. Masuk ke menu **Manajemen Router** (`/routers`), tambah router baru.
2. Klik tombol **Script Winbox** pada router tersebut lalu klik **Copy to Clipboard**.
3. Buka **Winbox → New Terminal**, paste script (template juga tersedia di [`mikrotik/monitor_template.rsc`](mikrotik/monitor_template.rsc)).
4. Sesuaikan variabel `wanIface` dan daftar `ispList` (`label`, `interface`, `routing-table`, `ping-target`) jika topologi router berbeda.
