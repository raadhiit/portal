# Requirements: Portal Karyawan Gandasari (v1)

Status: disepakati dengan pemilik, 2026-12-16. Perubahan hanya lewat koordinator.

## Tujuan
Satu situs publik untuk karyawan (1000+ orang, termasuk lapangan dan kru kapal yang membaca dari HP) yang melakukan tiga hal, urut prioritas:
1. Membuka aplikasi kantor (shortcut, klik langsung membuka link di tab baru).
2. Membaca pengumuman perusahaan.
3. Mencari HR Policy.

Pembaca **tidak login**. Admin (IT dan HR) login ke CMS. Satu portal untuk semua PT, dengan label PT.

## Situs publik
- **Home:** carousel pengumuman unggulan (maks. 3), grid aplikasi, daftar pengumuman terbaru (4-5 item), kategori HR Policy dengan pencarian judul.
- **Pengumuman:** arsip berurut tanggal (filter PT), halaman detail dengan lampiran PDF/gambar. Tiap pengumuman punya URL tetap supaya bisa dibagikan ke WhatsApp/email.
- **HR Policy:** per kategori, hanya versi yang berlaku, tombol buka PDF, pencarian berdasarkan judul/kategori.
- Pengumuman lewat tanggal expired hilang dari Home, tetap ada di arsip.
- Setiap bagian punya penjelasan singkat (maks. 8 kata) yang bisa dibuka lewat ikon di samping judul. **Default tertutup**, pilihan pengguna diingat per perangkat. Prinsip tampilan: sesedikit mungkin teks (masukan GM dan EVP: "kalau terlalu ramai, orang bisa lost in translation"); detail pengumuman hanya di halaman detail.
- State yang wajib: belum ada pengumuman, tidak ada carousel, judul panjang (potong 2 baris), pencarian tanpa hasil, ikon aplikasi kosong (inisial), PDF gagal dibuka (pesan + kontak HR).
- Desain acuan: `docs/mockup/home-v9.html`. Warna dari logo (navy #0E4463, emas #BF802B). Emas tidak dipakai untuk teks kecil (kontras).

## CMS (login wajib, 2FA wajib)
- **superadmin (IT):** semuanya, termasuk akun admin, aplikasi, pengaturan situs, daftar PT, audit log.
- **hr_editor (HR):** pengumuman, dokumen HR Policy, kategori dokumen.
- Draft/publish. Tanpa approval bertingkat. Jejak audit siapa mengubah apa.
- Pengaturan situs: logo, nama portal, kontak HR (dipakai di pesan PDF gagal).
- Upload ikon aplikasi: PNG/WebP saja, persegi, maks. 512 KB. SVG ditolak.
- Upload PDF maks. 10 MB.

## Dokumen dan akses
- Setiap dokumen punya flag `is_public`. **v1 hanya menampilkan dokumen publik** di situs. Dokumen non-publik boleh disimpan dan dikelola di CMS, tapi tidak tampil sampai ada keputusan login pembaca.
- File PDF disimpan privat dan disajikan lewat route yang memeriksa flag. Tidak ada URL langsung ke file.
- Versi lama dokumen disimpan, hanya versi berlaku yang tampil.
- Tabel dokumen punya kolom `type` (`hr_policy`, `sop`). SOP hanya model, **tanpa UI dan tanpa role** di v1.

## Di luar v1
Notifikasi (HR membagikan link pengumuman lewat kanal yang sudah ada), login pembaca, read receipt, approval bertingkat, komentar/like, favorit per user, role per PT, UI dan role SOP, perbandingan antar versi dokumen, rich text editor untuk isi pengumuman.

## Asumsi yang belum diverifikasi
- Deskripsi aplikasi dan ringkasan pengumuman di mockup hanya contoh. IT/HR harus mengisinya.
- Kategori HR Policy di mockup (Cuti & Izin, Kehadiran, Benefit, Perjalanan Dinas, Kode Etik) harus divalidasi ke HR.
- Palet final mengikuti logo; mockup v9 disetujui pemilik.

## Proses (bukan kode)
- HR membagikan link pengumuman ke kanal yang sudah ada. Tanpa itu portal ini tidak diketahui karyawan.
- Saat editor/admin resign, HR memberi tahu IT untuk mencabut akun.
- Seseorang harus bertugas mengganti slide carousel secara rutin.
