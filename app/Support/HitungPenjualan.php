<?php

namespace App\Support;

/**
 * Perhitungan penjualan tanpa database, agar mudah diuji.
 * Harga SELALU diambil dari data produk (bukan dari kiriman browser), lalu dikalikan jumlah.
 */
class HitungPenjualan
{
    /**
     * @param  array<int, array{produk_id: int|string, jumlah: int|string}>  $items
     * @param  array<int, array{nama_produk: string, harga: int, stok: int}>  $produk  dikunci dengan id produk
     * @return array{baris: array, total: int, galat: array<string, string>}
     */
    public static function hitung(array $items, array $produk): array
    {
        $baris = [];
        $galat = [];
        $total = 0;

        foreach ($items as $i => $item) {
            $id = (int) $item['produk_id'];
            $jumlah = (int) $item['jumlah'];
            $p = $produk[$id] ?? null;

            if ($p === null) {
                $galat["items.$i.produk_id"] = 'Barang tidak ditemukan. Muat ulang halaman, lalu pilih lagi.';
                continue;
            }

            if ($jumlah > $p['stok']) {
                $galat["items.$i.jumlah"] = $p['stok'] <= 0
                    ? "Stok {$p['nama_produk']} sudah habis. Tambah stoknya dulu di tab Produk dan stok."
                    : "Stok {$p['nama_produk']} tinggal {$p['stok']}. Kurangi jumlah, atau tambah stok produk ini dulu.";
                continue;
            }

            $subtotal = $jumlah * $p['harga'];
            $total += $subtotal;

            $baris[] = [
                'produk_id' => $id,
                'jumlah' => $jumlah,
                'harga_satuan' => $p['harga'],
                'subtotal' => $subtotal,
            ];
        }

        return ['baris' => $baris, 'total' => $total, 'galat' => $galat];
    }
}
