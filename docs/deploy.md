# Panduan deploy (cPanel shared hosting)

Status: draft. Fakta di bawah diverifikasi dari akun hosting pada 2026-12-16.

## Fakta hosting
| Hal | Nilai |
|---|---|
| PHP web | 8.4 (CloudLinux PHP Selector, "account default") |
| PHP CLI | 8.4.28, `/opt/alt/php84/usr/bin/php` |
| Composer | 2.11.2 (`composer` tersedia di SSH) |
| Database | MariaDB 10.6 (versi klien; versi server dicek dengan `SELECT VERSION();`) |
| SSH | Ada, port 4422, login dengan kunci |
| Isolasi akun | Mati (CageFS ditolak admin hosting) |
| Akun yang sama juga menjalankan | `ticketing.<domain>` dan situs utama |

## Konsekuensi
- **Tanpa isolasi**: aplikasi lain di akun ini bisa membaca file portal. Karena itu: aplikasi di luar `public_html`, database dan user database **khusus portal**.
- **CPU/memori dibagi** dengan aplikasi lain di akun. Halaman publik harus ringan dan di-cache.
- Pengaturan PHP global (CloudLinux Selector, tab Options) dipakai bersama dengan `ticketing`. Batas upload khusus portal diatur lewat `public/.user.ini`, bukan global.
- `opcache` belum aktif: aktifkan di PHP Selector (tab Extensions).

## Persiapan di cPanel (sekali)
1. Buat subdomain portal. **Document root: `portal-app/public`** (folder `portal-app` di home, di luar `public_html`).
2. Pastikan baris subdomain itu di PHP Selector: 8.4, ikon CL (CloudLinux PHP Selector), sama dengan `ticketing`.
3. Buat database dan user database baru (MySQL Databases). Berikan semua hak hanya pada database itu.
4. Aktifkan ekstensi `opcache`.

## Instalasi pertama (SSH)
Unggah `employees.csv` ke `~/portal-app/storage/app/private/employees.csv` lewat SFTP atau cPanel. File ini diabaikan Git. Jangan taruh di folder publik. Impor CSV ini sudah cukup untuk direktori, jadi lewati impor SQL terpisah. Setelah impor, seluruh kontak dapat ditelusuri di halaman publik `/direktori`.

Jika data PT, kategori, dan aplikasi sudah disetujui, unggah juga `portal.json` ke folder privat yang sama (format di README). Jika belum, isi lewat CMS.

Di sesi SSH, gunakan jalur PHP lengkap supaya CLI memakai PHP 8.4:
```
cd ~/portal-app
/opt/alt/php84/usr/bin/php $(which composer) install --no-dev --optimize-autoloader
cp .env.example .env     # lalu isi APP_URL (https), DB_*, ADMIN_PATH; APP_ENV=production, APP_DEBUG=false
/opt/alt/php84/usr/bin/php artisan key:generate
/opt/alt/php84/usr/bin/php artisan migrate --force
/opt/alt/php84/usr/bin/php artisan db:seed --force
read -r -p "Email admin: " admin_email
/opt/alt/php84/usr/bin/php artisan portal:create-superadmin "$admin_email"
/opt/alt/php84/usr/bin/php artisan config:cache && /opt/alt/php84/usr/bin/php artisan route:cache && /opt/alt/php84/usr/bin/php artisan view:cache
```
- **Jangan** jalankan `storage:link` (tidak dipakai).
- `storage/` dan `bootstrap/cache/` harus bisa ditulis oleh akun.
- Buat folder `public/uploads/` dan pastikan bisa ditulis.
- Masukkan email admin, nama, dan kata sandi saat diminta.
- Pastikan jumlah karyawan sesuai sumber. Bila CSV tidak tersedia, seeder memberi peringatan dan melewati impor. Setelah impor berhasil, keluarkan berkas impor dari server agar data yang dihapus admin tidak masuk lagi saat seeding berikutnya.
- `public/.user.ini`:
  ```
  upload_max_filesize=10M
  post_max_size=12M
  memory_limit=256M
  max_execution_time=120
  ```
  Perubahan `.user.ini` butuh beberapa menit untuk berlaku (cache PHP).

## Pembaruan
```
cd ~/portal-app
git pull
/opt/alt/php84/usr/bin/php $(which composer) install --no-dev --optimize-autoloader
/opt/alt/php84/usr/bin/php artisan migrate --force
/opt/alt/php84/usr/bin/php artisan optimize:clear && /opt/alt/php84/usr/bin/php artisan config:cache && /opt/alt/php84/usr/bin/php artisan route:cache && /opt/alt/php84/usr/bin/php artisan view:cache
```

## Verifikasi setelah deploy (wajib)
- `https://<subdomain>/.env` dan `/composer.json` harus **404/403**, bukan terunduh.
- `https://<subdomain>/<ADMIN_PATH>` meminta email dan kata sandi tanpa 2FA; `/admin` (jika bukan path yang dipakai) 404.
- Unggah PDF 9 MB berhasil, 11 MB ditolak dengan pesan jelas.
- URL langsung ke file di `storage/` tidak bisa dibuka; `/berkas/dokumen/{id}` untuk dokumen non-publik 404.
- Halaman publik tetap cepat saat `ticketing` sedang dipakai.

## Backup
Tanyakan ke hosting apakah backup otomatis ada dan seberapa sering. Yang harus dibackup: database dan `portal-app/storage/app/private` + `public/uploads`. Jika hosting tidak menyediakan, buat `mysqldump` terjadwal (butuh cron; cek apakah tersedia).

## Keputusan terbuka
- **Belum ada remote Git.** Repo ini lokal. Opsi: repo privat di GitHub dengan *deploy key* untuk `git pull` dari hosting, atau unggah manual (zip/scp). Putuskan sebelum deploy pertama.
- Nama subdomain dan nilai `ADMIN_PATH`.
- Kunci SSH: pakai kunci khusus deploy, simpan di `~/.ssh` dengan izin ketat. Kunci lama di folder Documents harus dicabut di cPanel.
