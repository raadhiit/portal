<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\Entity;
use App\Models\PortalApp;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Development sample data. Placeholder content: IT/HR must replace it. */
class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Data contoh hanya untuk lingkungan lokal dan pengujian.');
        }

        SiteSetting::current()->update([
            'site_name' => 'Portal Karyawan Gandasari',
            'hr_contact_email' => 'hr@example.com',
            'hr_contact_phone' => '0770-000000',
        ]);

        $pts = collect(['A', 'B', 'C', 'D', 'E'])->map(fn ($l, $i) => Entity::firstOrCreate(
            ['name' => "PT Contoh $l"], ['sort_order' => $i]
        ));

        $apps = [
            ['ERP', 'Keuangan dan operasional perusahaan'],
            ['Email', 'Surat dan kalender kantor'],
            ['HRIS', 'Data karyawan, cuti, dan slip gaji'],
            ['Plane', 'Daftar tugas dan proyek tim'],
            ['IT Support', 'Lapor kendala komputer dan jaringan'],
            ['Absensi Lapangan Kapal', 'Catat kehadiran di lapangan dan kapal'],
        ];
        foreach ($apps as $i => [$name, $desc]) {
            PortalApp::firstOrCreate(['name' => $name], [
                'url' => 'https://example.com/'.Str::slug($name),
                'description' => $desc,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }

        $announcements = [
            ['Cuti bersama Nataru: jadwal dan ketentuan', 'Tanggal cuti bersama akhir tahun dan cara pengajuan untuk tiap unit kerja.', 'HR', null, true, 0, null],
            ['Update klaim BPJS: dokumen yang perlu disiapkan mulai Januari', 'Daftar berkas yang harus disiapkan sebelum mengajukan klaim.', 'HR', 0, true, 2, null],
            ['Pemeliharaan sistem ERP akhir pekan ini', 'ERP tidak dapat diakses pada Sabtu malam selama pemeliharaan berkala.', 'IT', null, true, 4, null],
            ['Perubahan jam operasional kantor selama periode libur akhir tahun', 'Jam kantor dan layanan yang berubah selama libur akhir tahun.', 'GA', 1, false, 11, null],
            ['Pelatihan keselamatan kerja di galangan', 'Pendaftaran pelatihan K3 untuk karyawan lapangan dan kru kapal.', 'HSE', 2, false, 20, null],
            ['Pengumuman lama yang sudah kedaluwarsa', 'Contoh pengumuman yang tidak tampil di Home tetapi masih ada di arsip.', 'HR', null, false, 60, 30],
        ];
        foreach ($announcements as [$title, $excerpt, $unit, $pt, $featured, $daysAgo, $expiredDaysAgo]) {
            Announcement::firstOrCreate(['title' => $title], [
                'excerpt' => $excerpt,
                'body' => "$excerpt\n\nIsi lengkap pengumuman ini hanya contoh. HR/IT perlu menggantinya dengan konten resmi.",
                'sender_unit' => $unit,
                'entity_id' => $pt === null ? null : $pts[$pt]->id,
                'published_at' => now()->subDays($daysAgo),
                'expires_at' => $expiredDaysAgo ? now()->subDays($expiredDaysAgo) : null,
                'is_published' => true,
                'is_featured' => $featured,
            ]);
        }

        $categories = [
            ['Cuti & Izin', 'sun'], ['Kehadiran', 'clock'], ['Benefit', 'heart'],
            ['Perjalanan Dinas', 'plane'], ['Kode Etik', 'shield'],
        ];
        foreach ($categories as $i => [$name, $icon]) {
            $cat = DocumentCategory::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon_key' => $icon, 'sort_order' => $i,
            ]);

            $doc = Document::firstOrCreate(['title' => "Kebijakan $name"], [
                'type' => 'hr_policy', 'category_id' => $cat->id, 'is_public' => true, 'is_published' => true,
            ]);
            if ($doc->versions()->exists()) {
                continue;
            }
            foreach ([1, 2] as $v) {
                $path = 'documents/'.Str::uuid().'.pdf';
                Storage::disk('private')->put($path, self::pdf("Kebijakan $name (versi $v) - contoh"));
                DocumentVersion::create([
                    'document_id' => $doc->id,
                    'version' => $v,
                    'file_path' => $path,
                    'original_name' => Str::slug($name)."-v$v.pdf",
                    'size' => Storage::disk('private')->size($path),
                    'effective_date' => now()->subMonths(6 - 3 * ($v - 1))->toDateString(),
                    'is_current' => $v === 2,
                ]);
            }
        }

        // One non-public and one draft document, to exercise the visibility rules by hand.
        $cat = DocumentCategory::first();
        Document::firstOrCreate(['title' => 'Dokumen internal (non-publik)'], [
            'category_id' => $cat->id, 'is_public' => false, 'is_published' => true,
        ]);
        Document::firstOrCreate(['title' => 'Draf kebijakan (belum terbit)'], [
            'category_id' => $cat->id, 'is_public' => true, 'is_published' => false,
        ]);
    }

    /** Smallest valid one-page PDF. */
    public static function pdf(string $text): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 14 Tf 50 750 Td ($text) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n$stream\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= sprintf("%010d 00000 n \n", $off);
        }

        return $out."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
