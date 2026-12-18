# Kontrak teknis (v1, DRAFT)

Status: draft, menunggu persetujuan pemilik. Worker tidak boleh mengubah file ini. Konflik dilaporkan ke koordinator.
Sumber kebutuhan: `docs/requirements.md`. Desain acuan: `docs/mockup/home-v9.html`.

## 1. Lingkungan
- cPanel shared hosting (CloudLinux), PHP 8.4 (CLI: `/opt/alt/php84/usr/bin/php`), Composer 2.11, MariaDB 10.6, tanpa Node, tanpa Redis/queue worker/cron.
- Subdomain dengan document root = `<app>/public` (aplikasi di luar `public_html`).
- Driver: session `file`, cache `file`, queue `sync`, mail tidak dipakai.
- Versi Laravel/Filament: terbaru yang stabil dan kompatibel dengan PHP 8.4. Verifikasi dengan Composer, catat versinya di PR/laporan.

## 2. Kepemilikan file
| Pemilik | Path |
|---|---|
| **BE** | `app/`, `database/`, `routes/`, `config/`, `lang/`, `tests/`, `bootstrap/`, `composer.*`, `.env.example`, Filament (admin) |
| **FE** | `resources/views/**` (kecuali view Filament), `public/css/`, `public/js/`, `public/images/` |
| **Koordinator** | `docs/`, `AGENTS.md`, `CLAUDE.md` |

Controller publik (BE) memanggil `view('nama', $data)` dengan bentuk data di bagian 5. FE hanya memakai key yang tercantum. FE boleh membuat fixture dev di `resources/views/_fixtures/` selama controller BE belum ada.

## 3. Database (utf8mb4)
Semua tabel punya `id` (bigint, PK) dan `created_at/updated_at`, kecuali disebut lain.

**users**: `name`, `email` (unique), `password`, `is_active` bool default 1, kolom 2FA sesuai implementasi MFA Filament yang dipakai. Role dan permission di tabel bawaan `spatie/laravel-permission` (bagian 6), bukan kolom `role`.

**entities** (label PT): `name` (60, unique), `sort_order` int.

**apps**: `name` (60), `url` (2048, hanya http/https), `description` (nullable, 60), `icon_path` (nullable), `sort_order` int, `is_active` bool.

**announcements**: `title` (150), `excerpt` (200), `body` (text, teks polos, nullable), `sender_unit` (40), `entity_id` (FK nullable, null = Semua PT), `published_at` (datetime, nullable), `expires_at` (datetime, nullable), `is_published` bool, `is_featured` bool (carousel; maks. 3 aktif, ditolak di validasi).

**announcement_attachments**: `announcement_id` FK, `path`, `original_name`, `mime`, `size`.

**document_categories**: `name` (60), `slug` (unique), `icon_key` enum(`sun`,`clock`,`heart`,`plane`,`shield`,`file`), `sort_order`.

**documents**: `type` enum(`hr_policy`,`sop`) default `hr_policy`, `category_id` FK, `title` (150), `entity_id` FK nullable, `is_public` bool default 1, `is_published` bool.

**document_versions**: `document_id` FK, `version` int, `file_path`, `original_name`, `size`, `effective_date` date, `is_current` bool, `uploaded_by` FK users. Satu versi `is_current` per dokumen, dijaga di aplikasi dalam transaksi.

**site_settings** (satu baris): `site_name`, `logo_path` nullable, `hr_contact_email`, `hr_contact_phone` nullable.

**audit_logs**: `user_id` nullable, `action` (created/updated/deleted), `auditable_type`, `auditable_id`, `changes` json, `ip` (45), `created_at`. Diisi lewat model observer untuk semua tabel di atas.

## 4. Penyimpanan file
- Disk `private`: `storage/app/private`. PDF dokumen dan lampiran pengumuman. Tidak pernah dijangkau web.
- Disk `uploads`: root `public_path('uploads')`, URL `/uploads`. Hanya ikon aplikasi dan logo situs. **Tanpa `storage:link`.**
- Nama file di disk acak (UUID), nama asli hanya di kolom `original_name`.

## 5. Route publik dan data ke view
| Route | Nama | View |
|---|---|---|
| `GET /` | `home` | `home` |
| `GET /pengumuman?pt=` | `announcements.index` | `announcements.index` |
| `GET /pengumuman/{id}-{slug}` | `announcements.show` | `announcements.show` |
| `GET /hr-policy?kategori=&q=` | `policies.index` | `policies.index` |
| `GET /berkas/dokumen/{version}` | `files.document` | stream PDF |
| `GET /berkas/lampiran/{attachment}` | `files.attachment` | stream file |

Query publik **selalu** memakai scope `published()`; dokumen juga `public()` dan versi `current()`. Pengumuman Home juga `notExpired()`.

Data `home`:
```
site:        { name, logo_url|null, hr_contact_email, hr_contact_phone|null }
featured:    [ announcementCard ]   // maks. 3, is_featured
apps:        [ { id, name, url, description|null, icon_url|null, initials } ]
latest:      [ announcementCard ]   // 5 terbaru, tidak mengecualikan featured
categories:  [ { id, name, slug, icon_key, documents_count } ]
```
`announcementCard` = `{ id, title, excerpt, date (Carbon), sender_unit, entity|null, url }`.
Aplikasi dengan `is_active=false` dan item tidak terbit tidak pernah dikirim ke view. `initials` = huruf pertama dari maks. 2 kata pertama nama.

Data `announcements.index`: `site`, paginator `announcementCard` (15/halaman), `entities` untuk filter.
Data `announcements.show`: `site`, `announcement` (kartu + `body`, `attachments` [{name, size, mime, url}]).
Data `policies.index`: `site`, `categories`, `documents` [{title, category, entity|null, effective_date, version_id, size}], `q`, `kategori`.

Pencarian `q`: LIKE pada judul dokumen dan nama kategori, input di-escape.

## 6. Admin (Filament)
- Path dari env `ADMIN_PATH` (bukan `admin`).
- 2FA wajib untuk semua pengguna. Verifikasi dukungan di versi Filament yang dipasang, jangan berasumsi.
- Pembatasan percobaan login (maks. 5/menit/IP+email).
- Izin berbasis **permission** memakai `spatie/laravel-permission` (satu-satunya dependensi tambahan untuk ini; alasan: role/permission baru bisa ditambah tanpa mengubah kode). Jangan menambah Filament Shield kecuali BE melaporkan alasannya ke koordinator.
- Permission per resource dan aksi, format `<resource>.<aksi>`, aksi: `view`, `create`, `update`, `delete`. Contoh: `announcements.update`, `apps.create`. `audit_logs` hanya `view`. Setiap Filament resource dijaga lewat policy yang memanggil `can()` pada permission tersebut.
- Role awal (di-seed, bisa ditambah dari CMS oleh superadmin): `superadmin` (semua permission, via `Gate::before`) dan `hr_editor`.
- Resource untuk mengelola role dan permission hanya tampil bagi superadmin.

| Resource | superadmin | hr_editor |
|---|---|---|
| users, roles, apps, entities, site_settings, audit_logs | semua (audit_logs hanya `view`) | tanpa akses |
| announcements, documents, document_categories | semua | semua |

- Pengguna `is_active=false` tidak bisa login.

## 7. Validasi dan keamanan (wajib)
- PDF maks. **10 MB**, MIME diperiksa dari isi file, bukan hanya ekstensi.
- Ikon aplikasi: PNG/WebP, persegi, maks. 512 KB, minimal 128 px. **SVG ditolak.**
- Lampiran pengumuman: PDF atau PNG/JPG/WebP, maks. 5 MB per file.
- URL aplikasi: hanya `http`/`https`. Link keluar memakai `rel="noopener noreferrer"` dan `target="_blank"`.
- Semua output di-escape. `body` pengumuman: teks polos, newline jadi `<br>`, tanpa HTML dari pengguna.
- Route file: 404 untuk dokumen non-publik, tidak terbit, atau bukan versi `current`. Header `X-Content-Type-Options: nosniff`, `Content-Disposition: inline`.
- `APP_DEBUG=false` di produksi. Tidak ada kredensial di repo. Akun superadmin pertama dibuat lewat perintah artisan, tanpa password default di kode.
- Home di-cache beberapa menit (file cache) dan dibersihkan saat konten diubah.

## 8. Mockup dan perilaku front-end
- Responsif lewat lebar kontainer; di HP aplikasi 2 kolom, carousel tanpa panah.
- Carousel **autoplay**, pindah slide tiap 6 detik, berputar. Syarat wajib (aksesibilitas, WCAG 2.2.2):
  - Berhenti saat hover, fokus keyboard, atau sentuhan; berhenti saat tab tidak terlihat.
  - Ada tombol jeda/putar yang terlihat (area sentuh 44 px). Mockup v9 belum punya tombol ini; FE menambahkannya dengan gaya yang sama.
  - Tidak autoplay jika `prefers-reduced-motion: reduce`.
  - Tetap bisa digeser manual, mendukung keyboard dan `aria-*` (`aria-live="off"` saat autoplay jalan, `polite` saat dijeda).
  - Satu slide saja: tanpa autoplay dan tanpa kontrol.
- Penjelasan bagian (maks. 8 kata) bisa dibuka lewat ikon di samping judul, **default tertutup**, pilihan disimpan di `localStorage` per bagian. Teks di Home seminimal mungkin: kartu aplikasi hanya ikon dan nama (kolom deskripsi tetap ada di data, tidak ditampilkan), item pengumuman hanya tanggal, judul, dan label PT (tanpa ringkasan dan unit pengirim).
- Hormati `prefers-reduced-motion`. Font Instrument Sans (self-hosted, tanpa CDN). Ukuran teks isi minimal 14 px, metadata minimal 13 px, area sentuh minimal 44 px.

## 9. Keputusan yang belum diambil
- Remote Git dan cara deploy (lihat `docs/deploy.md`).
- Nama subdomain dan `ADMIN_PATH`.
- Daftar PT dan kategori HR Policy final dari HR.
