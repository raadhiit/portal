# Portal Karyawan Gandasari (backend)

Laravel 13 + Filament 5 + `spatie/laravel-permission`. PHP 8.4, MariaDB 10.6, tanpa Node.
Sumber kebenaran: `docs/requirements.md` dan `docs/contract.md`. Deploy: `docs/deploy.md`.

## Setup lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
# .env: APP_ENV=local, APP_DEBUG=true, ADMIN_PATH=<path rahasia>, DB_* (atau DB_CONNECTION=sqlite + file database/database.sqlite)
php artisan migrate:fresh --seed
php artisan portal:create-superadmin you@example.com --name="Nama Anda"   # sandi ditanya interaktif
php artisan serve
```

- Situs publik: `/`, `/pengumuman`, `/hr-policy`. Admin: `/<ADMIN_PATH>` (bukan `/admin`).
- Login admin meminta 2FA (aplikasi authenticator). Pengguna tanpa 2FA diarahkan ke set-up saat login pertama; simpan kode pemulihan.
- Jangan jalankan `storage:link`. Ikon aplikasi dan logo ada di `public/uploads/`, PDF dan lampiran di `storage/app/private`.

## Seeding

| Perintah | Isi |
|---|---|
| `php artisan db:seed` | Role (`superadmin`, `hr_editor`) dan semua permission. Contoh data (5 PT, 5 kategori, 6 aplikasi, 6 pengumuman, dokumen) hanya jika `APP_ENV` bukan `production`. |
| `php artisan db:seed --class=RolePermissionSeeder` | Hanya role/permission (aman dijalankan di produksi, idempoten). |
| `php artisan db:seed --class=SampleDataSeeder` | Contoh data saja (placeholder, ganti dengan konten resmi). |

## Perintah artisan

- `portal:create-superadmin {email} {--name=}`: membuat superadmin. Sandi selalu ditanya (min. 12 karakter), tidak ada sandi bawaan.

## Izin

Permission berformat `<resource>.<aksi>` (`view|create|update|delete`; `audit_logs` hanya `view`), daftar di `App\Support\Permissions`.
`superadmin` lolos semua lewat `Gate::before`. Resource Pengguna dan Peran hanya untuk superadmin walau permission-nya diberikan ke role lain (mencegah eskalasi hak).
Role baru dibuat di CMS (menu Peran & izin).

## Test

```bash
php artisan test
```

Memakai SQLite in-memory. Test controller memakai view stub di `tests/stubs/views` jika view FE belum ada.
