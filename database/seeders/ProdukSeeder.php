<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Buku Iqro 1', 10000, 40],
            ['Buku Iqro 2', 10000, 35],
            ['Buku Iqro 3', 10000, 30],
            ['Juz Amma', 15000, 25],
            ['Seragam TPQ', 85000, 20],
        ];

        foreach ($daftar as [$nama, $harga, $stok]) {
            Produk::create(['nama_produk' => $nama, 'harga' => $harga, 'stok' => $stok]);
        }
    }
}
