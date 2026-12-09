<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        // nama kelas => nama guru pengampu
        $peta = [
            'Jilid 2 Kelas A' => 'Ustadzah Rina Maulida',
            'Iqro 1' => 'Ustadz Hasan Basri',
            'Iqro 2' => 'Ustadzah Laila Nur Azizah',
            'Jilid 1' => 'Ustadz Mukhlis Hidayat',
            'Jilid 3' => 'Ustadzah Siti Khotimah',
            "Al-Qur'an 1" => 'Ustadzah Nur Hidayati',
            "Al-Qur'an 2" => 'Ustadz Fahmi Ramadhan',
        ];

        foreach ($peta as $namaKelas => $namaGuru) {
            $guru = Guru::where('nama', $namaGuru)->firstOrFail();

            Kelas::create([
                'nama_kelas' => $namaKelas,
                'tahun_ajaran' => '2026/2027',
                'guru_id' => $guru->id,
            ]);
        }
    }
}
