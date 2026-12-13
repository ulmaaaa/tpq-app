<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\User;
use App\Support\SasaranBroadcast;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelasA = Kelas::where('nama_kelas', 'Jilid 2 Kelas A')->firstOrFail();

        // 1. Sudah selesai: dikirim ke semua wali 5 hari lalu.
        $selesai = Pengumuman::create([
            'judul' => 'Jadwal Ujian Kenaikan Jilid',
            'isi' => "Ujian kenaikan jilid akan dilaksanakan pekan depan.\nMohon ananda hadir tepat waktu dan membawa buku iqro masing-masing.",
            'kelas_id' => null,
            'status' => 'terkirim',
            'dikirim_pada' => now()->subDays(5),
            'user_id' => $admin->id,
        ]);

        $mulai = now()->subDays(5)->setTime(15, 0);
        $selesai->wali()->attach(
            SasaranBroadcast::idWali(null)->mapWithKeys(fn ($id, $i) => [$id => ['dikirim_pada' => $mulai->copy()->addMinutes($i * 2)]])->all(),
        );

        // 2. Draf untuk semua wali, belum ada yang dikirim.
        Pengumuman::create([
            'judul' => 'Rapat Wali Murid',
            'isi' => 'Kami mengundang Bapak/Ibu pada rapat wali murid untuk membahas kegiatan semester ini. Tempat dan waktu menyusul.',
            'kelas_id' => null,
            'status' => 'draft',
            'user_id' => $admin->id,
        ]);

        // 3. Draf khusus Jilid 2 Kelas A, baru sebagian wali yang dikirimi (10 wali pertama).
        $sebagian = Pengumuman::create([
            'judul' => 'Pengumpulan Infaq Bulanan',
            'isi' => 'Mohon infaq bulan ini dapat dikumpulkan paling lambat akhir pekan ini melalui ustadzah di kelas. Terima kasih.',
            'kelas_id' => $kelasA->id,
            'status' => 'draft',
            'user_id' => $admin->id,
        ]);

        $sebagian->wali()->attach(
            SasaranBroadcast::idWali($kelasA->id)->take(10)->mapWithKeys(fn ($id, $i) => [$id => ['dikirim_pada' => now()->subHours(2)->addMinutes($i * 3)]])->all(),
        );
    }
}
