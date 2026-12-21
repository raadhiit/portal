<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $stream = Storage::disk('private')->readStream('employees.csv');
        if (! is_resource($stream)) {
            throw new RuntimeException('Tidak dapat membaca storage/app/private/employees.csv.');
        }

        try {
            if (fgetcsv($stream, escape: '') !== ['nama', 'email']) {
                throw new RuntimeException('Header CSV harus nama,email.');
            }

            $added = DB::transaction(function () use ($stream) {
                $known = Employee::pluck('email')->mapWithKeys(fn ($email) => [strtolower(trim($email)) => true]);
                $added = 0;
                $line = 1;
                while (($row = fgetcsv($stream, escape: '')) !== false) {
                    $line++;
                    if ($row === [null]) {
                        continue;
                    }
                    $nama = trim($row[0]);
                    $email = trim($row[1] ?? '');
                    if (count($row) !== 2 || $nama === '' || ! mb_check_encoding($nama, 'UTF-8')
                        || mb_strlen($nama) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException("Data karyawan tidak valid pada baris $line.");
                    }

                    $key = strtolower($email);
                    if (! isset($known[$key])) {
                        Employee::create(compact('nama', 'email'));
                        $known[$key] = true;
                        $added++;
                    }
                }

                return $added;
            });
            $this->command?->info("Karyawan baru: $added.");
        } finally {
            fclose($stream);
        }
    }
}
