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
- Login admin menggunakan email dan kata sandi tanpa 2FA di semua lingkungan.
- Jangan jalankan `storage:link`. Ikon aplikasi dan logo ada di `public/uploads/`, PDF dan lampiran di `storage/app/private`.

## Seeding

| Perintah | Isi |
|---|---|
| `php artisan db:seed` | Menjalankan `ProductionSeeder` saat `APP_ENV=production`. Data contoh hanya untuk `local` dan `testing`. |
| `php artisan db:seed --class=RolePermissionSeeder` | Role dan izin. Akun bawaan hanya dibuat di lokal bila `LOCAL_SUPERADMIN_PASSWORD` diisi. |
| `php artisan db:seed --class=SampleDataSeeder` | Data contoh, ditolak di luar lokal dan pengujian. |

### Instalasi produksi

Pastikan `APP_ENV=production` dan `APP_DEBUG=false`. Jalankan `php artisan migrate --force`, lalu `php artisan db:seed --force`. Seeder membuat role, izin, dan pengaturan portal dengan kontak HR kosong. Izin role HR yang sudah ada tetap dipertahankan. Buat akun pertama lewat `portal:create-superadmin`.

Berkas berikut bersifat opsional dan disimpan di `storage/app/private/` di luar Git.

- `employees.csv` menggunakan UTF-8 tanpa BOM dengan header `nama,email`. Email yang sudah ada dilewati tanpa membedakan huruf besar dan kecil. Format baris yang salah membatalkan transaksi. Untuk impor susulan gunakan `php artisan db:seed --class=EmployeeSeeder --force`.
- `portal.json` berisi data resmi sesuai format di bawah. Setiap daftar boleh dihilangkan. Urutan mengikuti posisi di daftar. PT dan aplikasi dicocokkan berdasarkan nama, kategori berdasarkan slug nama. Aplikasi baru langsung aktif.

```json
{
  "entities": ["Nama PT"],
  "categories": [{"name": "Nama kategori", "icon": "file"}],
  "apps": [{"name": "Nama aplikasi", "url": "https://example.com"}]
}
```

Gunakan berkas ini untuk pengisian awal. Setelah verifikasi, simpan salinan secara privat di luar server. Jika berkas lama masih tersedia saat seeding ulang, data yang dihapus atau diganti kunci pencocokannya bisa ditambahkan lagi.

## Perintah artisan

- `portal:create-superadmin {email} {--name=}`: membuat superadmin. Sandi selalu ditanya (min. 12 karakter), tidak ada sandi bawaan.
- `portal:reset-2fa {email} {--force}`: menghapus rahasia 2FA dan kode pemulihan pengguna (HP hilang, kode pemulihan habis). Minta konfirmasi kecuali `--force`; tercatat di audit log. Verifikasi identitas orangnya sebelum menjalankan ini.

## Aturan yang dijaga aplikasi

- Superadmin aktif terakhir tidak bisa dinonaktifkan, dihapus, atau dicabut perannya (form CMS menolak, model melempar `ValidationException`). Buat superadmin kedua dulu.
- Mengganti atau menghapus ikon aplikasi dan logo situs ikut menghapus file lamanya di `public/uploads`.
- Cache memakai `serializable_classes=false`: simpan hanya array/skalar (bukan objek seperti Carbon). Cache Home menyimpan tanggal sebagai string ISO 8601 dan mengubahnya kembali ke Carbon saat dibaca.

## Izin

Permission berformat `<resource>.<aksi>` (`view|create|update|delete`; `audit_logs` hanya `view`), daftar di `App\Support\Permissions`.
`superadmin` lolos semua lewat `Gate::before`. Resource Pengguna dan Peran hanya untuk superadmin walau permission-nya diberikan ke role lain (mencegah eskalasi hak).
Role baru dibuat di CMS (menu Peran & izin).

## Bahasa

Locale `id` (`APP_LOCALE=id`). Terjemahan validasi, auth, passwords, pagination ada di `lang/id/`; nama field di `lang/id/validation.php` bagian `attributes` (tambahkan di sana jika ada field baru). `lang/vendor/` menimpa dua kekurangan terjemahan Filament (teks "(wajib diisi)" dan salah ketik "authenticatorp").

## Test

```bash
php artisan test
```

Memakai SQLite in-memory. Test controller memakai view stub di `tests/stubs/views` jika view FE belum ada.
