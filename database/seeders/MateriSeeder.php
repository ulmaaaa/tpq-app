<?php

namespace Database\Seeders;

use App\Models\Materi;
use Illuminate\Database\Seeder;

class MateriSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Bacaan', 'Kelancaran dan ketepatan membaca (Iqro atau Al-Qur\'an)'],
            ['Tajwid', 'Hukum bacaan dan makharijul huruf'],
            ['Hafalan', 'Hafalan surat pendek, doa, dan bacaan salat'],
        ];

        foreach ($daftar as [$nama, $keterangan]) {
            Materi::create(['nama_materi' => $nama, 'keterangan' => $keterangan]);
        }
    }
}
