<?php

namespace Tests\Unit;

use App\Support\HitungPenjualan;
use PHPUnit\Framework\TestCase;

class HitungPenjualanTest extends TestCase
{
    private function produk(): array
    {
        return [
            1 => ['nama_produk' => 'Buku Iqro 1', 'harga' => 10000, 'stok' => 40],
            2 => ['nama_produk' => 'Seragam TPQ', 'harga' => 85000, 'stok' => 4],
            3 => ['nama_produk' => 'Juz Amma', 'harga' => 15000, 'stok' => 0],
        ];
    }

    public function test_total_dan_baris_dihitung_dari_harga_produk(): void
    {
        $r = HitungPenjualan::hitung([['produk_id' => 1, 'jumlah' => 2], ['produk_id' => 2, 'jumlah' => 1]], $this->produk());

        $this->assertSame(105000, $r['total']);
        $this->assertSame([], $r['galat']);
        $this->assertSame(['produk_id' => 1, 'jumlah' => 2, 'harga_satuan' => 10000, 'subtotal' => 20000], $r['baris'][0]);
    }

    public function test_jumlah_sama_dengan_stok_diperbolehkan(): void
    {
        $r = HitungPenjualan::hitung([['produk_id' => 2, 'jumlah' => 4]], $this->produk());
        $this->assertSame([], $r['galat']);
        $this->assertSame(340000, $r['total']);
    }

    public function test_melebihi_stok_ditolak_dengan_pesan_sisa_stok(): void
    {
        $r = HitungPenjualan::hitung([['produk_id' => 2, 'jumlah' => 5]], $this->produk());

        $this->assertSame('Stok Seragam TPQ tinggal 4. Kurangi jumlah, atau tambah stok produk ini dulu.', $r['galat']['items.0.jumlah']);
        $this->assertSame([], $r['baris']);
        $this->assertSame(0, $r['total']);
    }

    public function test_stok_nol_memakai_pesan_habis(): void
    {
        $r = HitungPenjualan::hitung([['produk_id' => 3, 'jumlah' => 1]], $this->produk());
        $this->assertStringContainsString('sudah habis', $r['galat']['items.0.jumlah']);
    }

    public function test_galat_menunjuk_baris_yang_tepat_dan_semua_dilaporkan_sekaligus(): void
    {
        $this->assertSame(['items.1.jumlah'], array_keys(HitungPenjualan::hitung([['produk_id' => 1, 'jumlah' => 2], ['produk_id' => 2, 'jumlah' => 9]], $this->produk())['galat']));
        $this->assertSame(['items.0.jumlah', 'items.1.jumlah'], array_keys(HitungPenjualan::hitung([['produk_id' => 2, 'jumlah' => 9], ['produk_id' => 3, 'jumlah' => 1]], $this->produk())['galat']));
    }

    public function test_produk_tidak_dikenal_ditolak_dan_id_berbentuk_teks_tetap_benar(): void
    {
        $this->assertArrayHasKey('items.0.produk_id', HitungPenjualan::hitung([['produk_id' => 99, 'jumlah' => 1]], $this->produk())['galat']);

        $r = HitungPenjualan::hitung([['produk_id' => '1', 'jumlah' => '3']], $this->produk());
        $this->assertSame(30000, $r['total']);
        $this->assertSame(1, $r['baris'][0]['produk_id']);
        $this->assertSame(3, $r['baris'][0]['jumlah']);
    }

    public function test_menjual_seluruh_stok_buku(): void
    {
        $this->assertSame(400000, HitungPenjualan::hitung([['produk_id' => 1, 'jumlah' => 40]], $this->produk())['total']);
    }
}
