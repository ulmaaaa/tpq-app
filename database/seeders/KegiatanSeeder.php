<?php

namespace Database\Seeders;

use App\Models\Kegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class KegiatanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $hariIni = Carbon::today();

        // [judul, deskripsi, mulai (hari dari sekarang), selesai (atau null), lokasi]
        $daftar = [
            ['Ujian Kenaikan Jilid', 'Ujian bacaan untuk kenaikan jilid.', 7, 8, 'Ruang kelas TPQ'],
            ['Rapat Wali Murid', 'Pembahasan kegiatan dan infaq semester ini.', 14, null, 'Aula TPQ'],
            ['Lomba Hafalan Surat Pendek', 'Lomba antarkelas.', 21, null, 'Aula TPQ'],
            ['Khataman Santri', 'Acara khataman dan doa bersama.', 35, null, 'Aula TPQ'],
        ];

        foreach ($daftar as [$judul, $deskripsi, $mulai, $selesai, $lokasi]) {
            Kegiatan::create([
                'judul' => $judul,
                'jenis' => match (true) {
                    stripos($judul, 'ujian') !== false => 'ujian',
                    stripos($judul, 'rapat') !== false => 'rapat',
                    default => 'kegiatan',
                },
                'jam_mulai' => stripos($judul, 'libur') !== false ? null : '15:30',
                'jam_selesai' => stripos($judul, 'libur') !== false ? null : '17:00',
                'deskripsi' => $deskripsi,
                'tanggal_mulai' => $hariIni->copy()->addDays($mulai)->toDateString(),
                'tanggal_selesai' => $selesai === null ? null : $hariIni->copy()->addDays($selesai)->toDateString(),
                'lokasi' => $lokasi,
                'user_id' => $admin->id,
            ]);
        }
    }
}
