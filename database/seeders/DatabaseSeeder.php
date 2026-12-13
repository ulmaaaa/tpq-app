<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: tabel yang dirujuk foreign key harus terisi lebih dulu.
        $this->call([
            PenggunaSeeder::class,       // users + guru
            KelasSeeder::class,          // kelas (butuh guru)
            MuridSeeder::class,          // wali_murid + murid (butuh kelas)
            MateriSeeder::class,
            KeuanganSeeder::class,       // kategori_transaksi + transaksi_keuangan (butuh admin)
            ProdukSeeder::class,
            PenjualanSeeder::class,      // butuh produk dan admin; mengurangi stok sesuai penjualan
            KegiatanSeeder::class,       // butuh admin
            PengumumanSeeder::class,     // butuh admin, kelas, murid, wali
            AbsensiNilaiSeeder::class,   // butuh murid, kelas, guru, materi
        ]);
    }
}
