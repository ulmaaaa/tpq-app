<?php

namespace Database\Seeders;

use App\Models\KategoriTransaksi;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class KeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $kategori = [
            'infaq' => KategoriTransaksi::create(['nama_kategori' => 'Infaq Bulanan', 'jenis' => 'pemasukan']),
            'donasi' => KategoriTransaksi::create(['nama_kategori' => 'Donasi', 'jenis' => 'pemasukan']),
            'honor' => KategoriTransaksi::create(['nama_kategori' => 'Honor Guru', 'jenis' => 'pengeluaran']),
            'ops' => KategoriTransaksi::create(['nama_kategori' => 'Operasional', 'jenis' => 'pengeluaran']),
            'perlengkapan' => KategoriTransaksi::create(['nama_kategori' => 'Perlengkapan', 'jenis' => 'pengeluaran']),
        ];

        // [kategori, berapa bulan lalu, tanggal, nominal, keterangan]
        // Total pemasukan Rp 18.500.000 dikurangi total pengeluaran Rp 14.250.000 = saldo Rp 4.250.000.
        $data = [
            ['infaq', 3, 5, 4800000, 'Infaq bulanan murid'],
            ['donasi', 3, 12, 1000000, 'Donasi dari donatur'],
            ['ops', 3, 20, 450000, 'Listrik dan kebersihan'],
            ['honor', 3, 25, 3500000, 'Honor guru bulanan'],

            ['infaq', 2, 5, 4900000, 'Infaq bulanan murid'],
            ['perlengkapan', 2, 10, 1200000, 'Papan tulis dan spidol'],
            ['ops', 2, 18, 600000, 'Listrik dan kebersihan'],
            ['honor', 2, 25, 3500000, 'Honor guru bulanan'],

            ['infaq', 1, 5, 5000000, 'Infaq bulanan murid'],
            ['perlengkapan', 1, 12, 1000000, 'Alat tulis dan buku absensi'],
            ['donasi', 1, 15, 500000, 'Donasi dari donatur'],
            ['ops', 1, 20, 500000, 'Listrik dan kebersihan'],
            ['honor', 1, 25, 3500000, 'Honor guru bulanan'],

            // Bulan berjalan: memakai tanggal 1 agar tidak pernah jatuh di masa depan.
            ['infaq', 0, 1, 2300000, 'Infaq bulanan murid (sebagian)'],
        ];

        foreach ($data as [$kunci, $bulanLalu, $hari, $nominal, $keterangan]) {
            TransaksiKeuangan::create([
                'tanggal' => Carbon::today()->startOfMonth()->subMonths($bulanLalu)->addDays($hari - 1)->toDateString(),
                'kategori_id' => $kategori[$kunci]->id,
                'nominal' => $nominal,
                'keterangan' => $keterangan,
                'user_id' => $admin->id,
            ]);
        }
    }
}
