<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Materi;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AbsensiNilaiSeeder extends Seeder
{
    public function run(): void
    {
        // Angka acak dibuat tetap (seed) agar data contoh selalu sama.
        mt_srand(2027);

        $hariIni = Carbon::today();
        $sekarang = now();
        $idMateri = Materi::pluck('id');

        $absensi = [];
        $nilai = [];

        foreach (Kelas::with(['guru', 'murid' => fn ($q) => $q->where('status', 'aktif')])->get() as $kelas) {
            $pencatat = $kelas->guru->user_id;

            // Absensi 14 hari terakhir, hanya Senin sampai Jumat. HARI INI sengaja dikosongkan
            // agar kartu "Absensi hari ini" di dasbor guru berstatus belum diisi.
            for ($i = 14; $i >= 1; $i--) {
                $tanggal = $hariIni->copy()->subDays($i);

                if ($tanggal->isWeekend()) {
                    continue;
                }

                foreach ($kelas->murid as $murid) {
                    $acak = mt_rand(1, 100);
                    $status = $acak <= 88 ? 'hadir' : ($acak <= 92 ? 'izin' : ($acak <= 96 ? 'sakit' : 'alpa'));

                    $absensi[] = [
                        'murid_id' => $murid->id,
                        'kelas_id' => $kelas->id,
                        'tanggal' => $tanggal->toDateString(),
                        'status' => $status,
                        'keterangan' => null,
                        'dicatat_oleh' => $pencatat,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ];
                }
            }

            // Satu nilai harian per murid per materi, nilainya 55,0 sampai 100,0.
            foreach ($kelas->murid as $murid) {
                foreach ($idMateri as $materiId) {
                    $nilai[] = [
                        'murid_id' => $murid->id,
                        'materi_id' => $materiId,
                        'jenis_penilaian' => 'harian',
                        'nilai' => mt_rand(550, 1000) / 10,
                        'tanggal' => $hariIni->copy()->subDays(mt_rand(1, 20))->toDateString(),
                        'catatan' => null,
                        'dicatat_oleh' => $pencatat,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ];
                }
            }
        }

        DB::transaction(function () use ($absensi, $nilai) {
            foreach (array_chunk($absensi, 500) as $bagian) {
                DB::table('absensi')->insert($bagian);
            }
            foreach (array_chunk($nilai, 500) as $bagian) {
                DB::table('nilai')->insert($bagian);
            }
        });
    }
}
