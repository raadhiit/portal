<?php
// Dev fixtures: static data in the shape of docs/contract.md section 5. Not used by production code.
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

$site = ['name' => 'Portal Karyawan', 'logo_url' => null, 'hr_contact_email' => 'hr@example.test', 'hr_contact_phone' => '0771-123456'];

$card = fn (int $id, string $title, string $unit, ?string $pt, string $date, ?string $excerpt = null) => [
    'id' => $id, 'title' => $title, 'excerpt' => $excerpt ?? 'Ringkasan singkat pengumuman nomor '.$id.' untuk karyawan.',
    'date' => Carbon::parse($date), 'sender_unit' => $unit, 'entity' => $pt, 'url' => '/pengumuman/'.$id.'-contoh',
];

$latest = [
    $card(5, 'Cuti bersama Nataru: jadwal dan ketentuan', 'HR', null, '2026-12-16', 'Tanggal cuti bersama akhir tahun dan cara pengajuan untuk tiap unit kerja.'),
    $card(4, 'Update klaim BPJS: dokumen yang perlu disiapkan mulai Januari', 'HR', 'PT Contoh A', '2026-12-14', 'Daftar berkas yang harus disiapkan sebelum mengajukan klaim.'),
    $card(3, 'Medical check up tahunan', 'GA', null, '2026-12-10', 'Jadwal dan lokasi pemeriksaan kesehatan untuk karyawan.'),
    $card(2, 'Perubahan jam operasional kantor selama periode libur akhir tahun, termasuk layanan kantin, parkir, dan loket administrasi di semua lokasi', 'GA', 'PT Contoh B', '2026-12-05', 'Jam kantor dan layanan yang berubah selama libur akhir tahun, termasuk penyesuaian shift untuk karyawan lapangan dan kru kapal yang bertugas pada periode tersebut.'),
];
$featured = array_slice($latest, 0, 3);

$apps = [
    ['id' => 1, 'name' => 'ERP', 'url' => 'https://example.test/erp', 'description' => 'Keuangan dan operasional perusahaan', 'icon_url' => null, 'initials' => 'E'],
    ['id' => 2, 'name' => 'Email', 'url' => 'https://example.test/mail', 'description' => 'Surat dan kalender kantor', 'icon_url' => null, 'initials' => 'E'],
    ['id' => 3, 'name' => 'HRIS', 'url' => 'https://example.test/hris', 'description' => 'Data karyawan, cuti, dan slip gaji', 'icon_url' => null, 'initials' => 'H'],
    ['id' => 4, 'name' => 'Plane', 'url' => 'https://example.test/plane', 'description' => 'Daftar tugas dan proyek tim', 'icon_url' => asset('images/gandasari-logo.png'), 'initials' => 'P'],
    ['id' => 5, 'name' => 'IT Support', 'url' => 'https://example.test/it', 'description' => null, 'icon_url' => null, 'initials' => 'IS'],
    ['id' => 6, 'name' => 'Absensi Lapangan Kapal', 'url' => 'https://example.test/absen', 'description' => 'Catat kehadiran di lapangan dan kapal', 'icon_url' => null, 'initials' => 'AL'],
];

$categories = [
    ['id' => 1, 'name' => 'Cuti & Izin', 'slug' => 'cuti-izin', 'icon_key' => 'sun', 'documents_count' => 8],
    ['id' => 2, 'name' => 'Kehadiran', 'slug' => 'kehadiran', 'icon_key' => 'clock', 'documents_count' => 4],
    ['id' => 3, 'name' => 'Benefit', 'slug' => 'benefit', 'icon_key' => 'heart', 'documents_count' => 6],
    ['id' => 4, 'name' => 'Perjalanan Dinas', 'slug' => 'perjalanan-dinas', 'icon_key' => 'plane', 'documents_count' => 3],
    ['id' => 5, 'name' => 'Kode Etik', 'slug' => 'kode-etik', 'icon_key' => 'shield', 'documents_count' => 2],
    ['id' => 6, 'name' => 'Lainnya', 'slug' => 'lainnya', 'icon_key' => 'file', 'documents_count' => 1],
];

$entities = [['id' => 1, 'name' => 'PT Contoh A'], ['id' => 2, 'name' => 'PT Contoh B']];

$paged = function (array $items, int $total, int $page = 1) {
    return new LengthAwarePaginator($items, $total, 15, $page, ['path' => '/pengumuman']);
};
$many = [];
for ($i = 15; $i >= 1; $i--) {
    $many[] = $card($i, $i === 7 ? 'Judul sangat panjang untuk menguji pemotongan dua baris pada daftar arsip pengumuman perusahaan yang dibaca dari HP oleh kru kapal' : 'Pengumuman contoh nomor '.$i, $i % 2 ? 'HR' : 'GA', $i % 3 ? null : 'PT Contoh A', '2026-11-'.str_pad((string) (30 - $i), 2, '0', STR_PAD_LEFT));
}

$docs = [
    ['title' => 'Kebijakan Cuti Tahunan dan Cuti Khusus', 'category' => 'Cuti & Izin', 'entity' => null, 'effective_date' => Carbon::parse('2026-01-01'), 'version_id' => 11, 'size' => 482000],
    ['title' => 'Prosedur Pengajuan Izin Sakit dengan Surat Dokter untuk Karyawan Lapangan dan Kru Kapal yang Sedang Bertugas di Luar Wilayah', 'category' => 'Cuti & Izin', 'entity' => 'PT Contoh A', 'effective_date' => Carbon::parse('2025-07-15'), 'version_id' => 12, 'size' => 1250000],
    ['title' => 'Klaim BPJS Kesehatan', 'category' => 'Benefit', 'entity' => null, 'effective_date' => Carbon::parse('2026-03-01'), 'version_id' => 13, 'size' => 3300000],
];

$announcementLong = $card(5, 'Cuti bersama Nataru: jadwal dan ketentuan', 'HR', null, '2026-12-16', 'Tanggal cuti bersama akhir tahun dan cara pengajuan untuk tiap unit kerja.') + [
    'body' => "Yth. seluruh karyawan,\n\nCuti bersama akhir tahun jatuh pada 24, 26, dan 31 Desember.\nPengajuan lewat HRIS paling lambat 20 Desember.\n\n<script>alert('xss')</script> & <b>tidak boleh jadi tebal</b>",
    'attachments' => [
        ['name' => 'Surat-Edaran-Cuti-Bersama-2026.pdf', 'size' => 482000, 'mime' => 'application/pdf', 'url' => '/berkas/lampiran/1'],
        ['name' => 'Jadwal.png', 'size' => 120400, 'mime' => 'image/png', 'url' => '/berkas/lampiran/2'],
    ],
];

return [
    'home' => ['home', compact('site', 'featured', 'apps', 'latest', 'categories')],
    'home-satu-slide' => ['home', ['site' => $site, 'featured' => [$featured[0]], 'apps' => $apps, 'latest' => $latest, 'categories' => $categories]],
    'home-tanpa-carousel' => ['home', ['site' => $site, 'featured' => [], 'apps' => $apps, 'latest' => $latest, 'categories' => $categories]],
    'home-kosong' => ['home', ['site' => $site, 'featured' => [], 'apps' => [], 'latest' => [], 'categories' => []]],
    'pengumuman' => ['announcements.index', ['site' => $site, 'announcements' => $paged($many, 20), 'entities' => $entities]],
    'pengumuman-halaman-2' => ['announcements.index', ['site' => $site, 'announcements' => $paged(array_slice($many, 0, 5), 20, 2), 'entities' => $entities]],
    'pengumuman-kosong' => ['announcements.index', ['site' => $site, 'announcements' => $paged([], 0), 'entities' => []]],
    'pengumuman-detail' => ['announcements.show', ['site' => $site, 'announcement' => $announcementLong]],
    'pengumuman-detail-polos' => ['announcements.show', ['site' => $site, 'announcement' => ['body' => null, 'attachments' => []] + $announcementLong]],
    'hr-policy' => ['policies.index', ['site' => $site, 'categories' => $categories, 'documents' => $docs, 'q' => '', 'kategori' => null]],
    'hr-policy-cari' => ['policies.index', ['site' => $site, 'categories' => $categories, 'documents' => [$docs[0]], 'q' => 'cuti', 'kategori' => null]],
    'hr-policy-tanpa-hasil' => ['policies.index', ['site' => $site, 'categories' => $categories, 'documents' => [], 'q' => 'zzz<b>', 'kategori' => null]],
    'hr-policy-kosong' => ['policies.index', ['site' => $site, 'categories' => [], 'documents' => [], 'q' => '', 'kategori' => null]],
    'error-404' => ['errors.404', ['site' => $site]],
];
