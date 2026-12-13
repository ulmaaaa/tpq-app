<?php

namespace Database\Seeders;

use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PenjualanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $produk = Produk::all()->keyBy('nama_produk');

        // [berapa hari lalu, nama pembeli, [[nama produk, jumlah], ...]]
        // Total terjual: Seragam 16, Juz Amma 9, Iqro 1 = 7, Iqro 2 = 6, Iqro 3 = 3 (Seragam tersisa 4: tampil "Menipis").
        $data = [
            [40, 'Wali murid Jilid 1', [['Buku Iqro 1', 2], ['Juz Amma', 1]]],
            [33, null, [['Seragam TPQ', 4]]],
            [26, 'Ibu Siti', [['Buku Iqro 2', 3], ['Buku Iqro 3', 1]]],
            [20, null, [['Juz Amma', 5]]],
            [14, 'Wali Zahra', [['Seragam TPQ', 6], ['Buku Iqro 1', 1]]],
            [9, null, [['Buku Iqro 1', 4], ['Buku Iqro 2', 2]]],
            [6, 'Pak Hendra', [['Seragam TPQ', 5]]],
            [3, null, [['Juz Amma', 3], ['Buku Iqro 3', 2]]],
            [1, 'Wali Rafi', [['Seragam TPQ', 1], ['Buku Iqro 2', 1]]],
        ];

        foreach ($data as [$hariLalu, $pembeli, $barang]) {
            $total = 0;
            $baris = [];

            foreach ($barang as [$nama, $jumlah]) {
                $p = $produk[$nama];
                $harga = (int) round((float) $p->harga);
                $subtotal = $jumlah * $harga;
                $total += $subtotal;

                $baris[] = ['produk_id' => $p->id, 'jumlah' => $jumlah, 'harga_satuan' => $harga, 'subtotal' => $subtotal];
                $p->decrement('stok', $jumlah);
            }

            $penjualan = Penjualan::create([
                'tanggal' => Carbon::today()->subDays($hariLalu)->toDateString(),
                'nama_pembeli' => $pembeli,
                'total' => $total,
                'user_id' => $admin->id,
            ]);

            $penjualan->detail()->createMany($baris);
        }
    }
}
