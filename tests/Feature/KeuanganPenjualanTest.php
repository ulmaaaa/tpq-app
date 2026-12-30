<?php

namespace Tests\Feature;

use App\Models\DetailPenjualan;
use App\Models\Penjualan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** UC-05 (F-04) keuangan dan UC-06 (F-08) penjualan dengan stok. */
class KeuanganPenjualanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function hariIni(): string
    {
        return Carbon::today()->toDateString();
    }

    // ---------- keuangan ----------

    public function test_mencatat_pemasukan_dan_pengeluaran(): void
    {
        $admin = $this->buatAdmin();
        $masuk = $this->buatKategori('pemasukan');
        $keluar = $this->buatKategori('pengeluaran');

        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['kategori_id' => $masuk->id, 'tanggal' => $this->hariIni(), 'nominal' => 150000, 'keterangan' => 'Infaq'])->assertRedirect()->assertSessionHas('sukses');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['kategori_id' => $keluar->id, 'tanggal' => $this->hariIni(), 'nominal' => 40000])->assertRedirect();

        $this->assertDatabaseCount('transaksi_keuangan', 2);
        $this->assertDatabaseHas('transaksi_keuangan', ['kategori_id' => $masuk->id, 'nominal' => 150000, 'keterangan' => 'Infaq', 'user_id' => $admin->id]);
    }

    public function test_validasi_transaksi(): void
    {
        $admin = $this->buatAdmin();
        $k = $this->buatKategori('pemasukan');
        $dasar = ['kategori_id' => $k->id, 'tanggal' => $this->hariIni(), 'nominal' => 1000];

        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['nominal' => 0] + $dasar)->assertSessionHasErrors('nominal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['nominal' => -5] + $dasar)->assertSessionHasErrors('nominal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['nominal' => 12.5] + $dasar)->assertSessionHasErrors('nominal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['nominal' => 'seratus'] + $dasar)->assertSessionHasErrors('nominal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['nominal' => 10000000000] + $dasar)->assertSessionHasErrors('nominal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['tanggal' => Carbon::tomorrow()->toDateString()] + $dasar)->assertSessionHasErrors('tanggal');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['kategori_id' => 999999] + $dasar)->assertSessionHasErrors('kategori_id');
        $this->actingAs($admin)->post('/admin/keuangan/transaksi', ['keterangan' => str_repeat('a', 256)] + $dasar)->assertSessionHasErrors('keterangan');

        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_saldo_dan_ringkasan_periode_dihitung_benar_di_database(): void
    {
        $admin = $this->buatAdmin();
        $masuk = $this->buatKategori('pemasukan', 'Infaq');
        $keluar = $this->buatKategori('pengeluaran', 'Honor');
        $bulanLalu = Carbon::today()->subMonthNoOverflow()->startOfMonth()->toDateString();

        $this->buatTransaksi($masuk, 500000, $bulanLalu, $admin);          // sebelum periode "bulan ini"
        $this->buatTransaksi($masuk, 1000000, $this->hariIni(), $admin);
        $this->buatTransaksi($masuk, 200000, $this->hariIni(), $admin);
        $this->buatTransaksi($keluar, 250000, $this->hariIni(), $admin);

        $bulanIni = $this->actingAs($admin)->get('/admin/keuangan?periode=bulan-ini')->assertOk();
        $this->assertEqualsWithDelta(500000, $bulanIni->inertiaProps('ringkasan.saldo_awal'), 0.01);
        $this->assertEqualsWithDelta(1200000, $bulanIni->inertiaProps('ringkasan.pemasukan'), 0.01);
        $this->assertEqualsWithDelta(250000, $bulanIni->inertiaProps('ringkasan.pengeluaran'), 0.01);
        $this->assertEqualsWithDelta(1450000, $bulanIni->inertiaProps('ringkasan.saldo_akhir'), 0.01);
        $this->assertEqualsWithDelta(1450000, $bulanIni->inertiaProps('ringkasan.saldo_kas'), 0.01);

        $semua = $this->actingAs($admin)->get('/admin/keuangan?periode=semua');
        $this->assertEqualsWithDelta(0, $semua->inertiaProps('ringkasan.saldo_awal'), 0.01);
        $this->assertEqualsWithDelta(1700000, $semua->inertiaProps('ringkasan.pemasukan'), 0.01);
        $this->assertEqualsWithDelta(1450000, $semua->inertiaProps('ringkasan.saldo_akhir'), 0.01);

        $lalu = $this->actingAs($admin)->get('/admin/keuangan?periode=bulan-lalu');
        $this->assertEqualsWithDelta(500000, $lalu->inertiaProps('ringkasan.pemasukan'), 0.01);
        $this->assertEqualsWithDelta(500000, $lalu->inertiaProps('ringkasan.saldo_akhir'), 0.01); // saldo akhir bulan lalu = saldo awal bulan ini

        $kustom = $this->actingAs($admin)->get("/admin/keuangan?periode=kustom&dari={$bulanLalu}&sampai={$bulanLalu}");
        $this->assertEqualsWithDelta(500000, $kustom->inertiaProps('ringkasan.pemasukan'), 0.01);
    }

    public function test_rincian_per_kategori_dan_saringan_riwayat(): void
    {
        $admin = $this->buatAdmin();
        $infaq = $this->buatKategori('pemasukan', 'Infaq');
        $honor = $this->buatKategori('pengeluaran', 'Honor');
        $this->buatTransaksi($infaq, 100, $this->hariIni(), $admin);
        $this->buatTransaksi($infaq, 300, $this->hariIni(), $admin);
        $this->buatTransaksi($honor, 50, $this->hariIni(), $admin);

        $this->actingAs($admin)->get('/admin/keuangan')->assertInertia(fn (Assert $p) => $p
            ->has('perKategori.pemasukan', 1)->where('perKategori.pemasukan.0.jumlah', 2)->has('perKategori.pengeluaran', 1)->where('transaksi.total', 3));
        $this->actingAs($admin)->get('/admin/keuangan?jenis=pengeluaran')->assertInertia(fn (Assert $p) => $p->where('transaksi.total', 1));
        $this->actingAs($admin)->get("/admin/keuangan?kategori={$infaq->id}")->assertInertia(fn (Assert $p) => $p->where('transaksi.total', 2));
    }

    public function test_mengubah_dan_menghapus_transaksi_memengaruhi_saldo(): void
    {
        $admin = $this->buatAdmin();
        $k = $this->buatKategori('pemasukan');
        $t = $this->buatTransaksi($k, 1000, $this->hariIni(), $admin);

        $this->actingAs($admin)->put("/admin/keuangan/transaksi/{$t->id}", ['kategori_id' => $k->id, 'tanggal' => $this->hariIni(), 'nominal' => 2500])->assertRedirect();
        $this->assertEqualsWithDelta(2500, $this->actingAs($admin)->get('/admin/keuangan')->inertiaProps('ringkasan.saldo_kas'), 0.01);

        $this->actingAs($admin)->delete("/admin/keuangan/transaksi/{$t->id}")->assertSessionHas('sukses');
        $this->assertEqualsWithDelta(0, $this->actingAs($admin)->get('/admin/keuangan')->inertiaProps('ringkasan.saldo_kas'), 0.01);
    }

    public function test_kategori_jenis_tidak_bisa_diubah_dan_tidak_bisa_dihapus_bila_dipakai(): void
    {
        $admin = $this->buatAdmin();
        $dipakai = $this->buatKategori('pemasukan', 'Infaq');
        $this->buatTransaksi($dipakai, 1000, $this->hariIni(), $admin);
        $bebas = $this->buatKategori('pengeluaran', 'Lain');

        $this->actingAs($admin)->put("/admin/keuangan/kategori/{$dipakai->id}", ['nama_kategori' => 'Infaq', 'jenis' => 'pengeluaran'])->assertSessionHasErrors('jenis');
        $this->actingAs($admin)->put("/admin/keuangan/kategori/{$dipakai->id}", ['nama_kategori' => 'Infaq Baru', 'jenis' => 'pemasukan'])->assertSessionHasNoErrors();
        $this->assertSame('Infaq Baru', $dipakai->fresh()->nama_kategori);

        $this->actingAs($admin)->delete("/admin/keuangan/kategori/{$dipakai->id}")->assertSessionHas('galat');
        $this->actingAs($admin)->delete("/admin/keuangan/kategori/{$bebas->id}")->assertSessionHas('sukses');

        $this->actingAs($admin)->post('/admin/keuangan/kategori', ['nama_kategori' => 'Infaq Baru', 'jenis' => 'pemasukan'])->assertSessionHasErrors('nama_kategori'); // kembar pada jenis sama
        $this->actingAs($admin)->post('/admin/keuangan/kategori', ['nama_kategori' => 'Infaq Baru', 'jenis' => 'pengeluaran'])->assertSessionHasNoErrors();         // jenis lain boleh
    }

    // ---------- penjualan ----------

    private function jual(array $items, array $tambahan = []): array
    {
        return ['tanggal' => $this->hariIni(), 'items' => $items] + $tambahan;
    }

    public function test_penjualan_mengurangi_stok_dan_total_dihitung_server(): void
    {
        $admin = $this->buatAdmin();
        $iqro = $this->buatProduk('Buku Iqro 1', 10000, 40);
        $seragam = $this->buatProduk('Seragam', 85000, 20);

        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([
            ['produk_id' => $iqro->id, 'jumlah' => 2, 'harga_satuan' => 1],   // harga kiriman browser harus diabaikan
            ['produk_id' => $seragam->id, 'jumlah' => 1, 'subtotal' => 1],
        ], ['nama_pembeli' => 'Ibu Siti', 'total' => 1]))->assertRedirect()->assertSessionHas('sukses');

        $penjualan = Penjualan::firstOrFail();
        $this->assertEqualsWithDelta(105000, (float) $penjualan->total, 0.01);
        $this->assertSame('Ibu Siti', $penjualan->nama_pembeli);
        $this->assertSame(38, $iqro->fresh()->stok);
        $this->assertSame(19, $seragam->fresh()->stok);
        $this->assertDatabaseHas('detail_penjualan', ['penjualan_id' => $penjualan->id, 'produk_id' => $iqro->id, 'jumlah' => 2, 'harga_satuan' => 10000, 'subtotal' => 20000]);
        $this->assertDatabaseHas('detail_penjualan', ['produk_id' => $seragam->id, 'harga_satuan' => 85000, 'subtotal' => 85000]);
    }

    public function test_penjualan_seluruh_stok_diperbolehkan_dan_stok_menjadi_nol(): void
    {
        $admin = $this->buatAdmin();
        $p = $this->buatProduk('Peci', 30000, 4);

        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 4]]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, $p->fresh()->stok);
    }

    public function test_stok_kurang_menolak_seluruh_penjualan_tanpa_mengurangi_stok_apa_pun(): void
    {
        $admin = $this->buatAdmin();
        $cukup = $this->buatProduk('Cukup', 10000, 10);
        $kurang = $this->buatProduk('Kurang', 20000, 2);

        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([
            ['produk_id' => $cukup->id, 'jumlah' => 3],
            ['produk_id' => $kurang->id, 'jumlah' => 5],
        ]))->assertSessionHasErrors('items.1.jumlah');

        // Atomik: baris pertama yang sebenarnya cukup pun tidak boleh ikut berkurang atau tersimpan.
        $this->assertSame(10, $cukup->fresh()->stok);
        $this->assertSame(2, $kurang->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('detail_penjualan', 0);
    }

    public function test_barang_habis_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $habis = $this->buatProduk('Habis', 5000, 0);

        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $habis->id, 'jumlah' => 1]]))->assertSessionHasErrors('items.0.jumlah');
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_validasi_penjualan(): void
    {
        $admin = $this->buatAdmin();
        $p = $this->buatProduk('Buku', 10000, 10);

        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([]))->assertSessionHasErrors('items');
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 0]]))->assertSessionHasErrors('items.0.jumlah');
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => -1]]))->assertSessionHasErrors('items.0.jumlah');
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 1.5]]))->assertSessionHasErrors('items.0.jumlah');
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => 999999, 'jumlah' => 1]]))->assertSessionHasErrors('items.0.produk_id');
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 1], ['produk_id' => $p->id, 'jumlah' => 2]]))->assertSessionHasErrors();
        $this->actingAs($admin)->post('/admin/penjualan', ['tanggal' => Carbon::tomorrow()->toDateString(), 'items' => [['produk_id' => $p->id, 'jumlah' => 1]]])->assertSessionHasErrors('tanggal');

        $this->assertSame(10, $p->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_membatalkan_penjualan_mengembalikan_stok(): void
    {
        $admin = $this->buatAdmin();
        $p = $this->buatProduk('Buku', 10000, 10);
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 4]]));
        $this->assertSame(6, $p->fresh()->stok);

        $penjualan = Penjualan::firstOrFail();
        $this->actingAs($admin)->delete("/admin/penjualan/{$penjualan->id}")->assertRedirect('/admin/penjualan')->assertSessionHas('sukses');

        $this->assertSame(10, $p->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('detail_penjualan', 0);
    }

    public function test_laporan_penjualan_per_periode(): void
    {
        $admin = $this->buatAdmin();
        $a = $this->buatProduk('A', 10000, 100);
        $b = $this->buatProduk('B', 5000, 100);
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $a->id, 'jumlah' => 3], ['produk_id' => $b->id, 'jumlah' => 2]]));
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $a->id, 'jumlah' => 1]]));

        $lalu = Penjualan::create(['tanggal' => Carbon::today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'nama_pembeli' => null, 'total' => 77000, 'user_id' => $admin->id]);
        DetailPenjualan::create(['penjualan_id' => $lalu->id, 'produk_id' => $a->id, 'jumlah' => 7, 'harga_satuan' => 11000, 'subtotal' => 77000]);

        $ini = $this->actingAs($admin)->get('/admin/penjualan?periode=bulan-ini')->assertOk();
        $this->assertEqualsWithDelta(50000, $ini->inertiaProps('ringkasan.total'), 0.01);   // 3x10.000 + 2x5.000 + 1x10.000
        $this->assertSame(2, $ini->inertiaProps('ringkasan.jumlah_transaksi'));
        $this->assertSame(6, $ini->inertiaProps('ringkasan.barang_terjual'));
        $this->assertSame('A', $ini->inertiaProps('perProduk.0.nama'));                        // terlaris di atas
        $this->assertSame(4, $ini->inertiaProps('perProduk.0.jumlah'));

        $semua = $this->actingAs($admin)->get('/admin/penjualan?periode=semua');
        $this->assertEqualsWithDelta(127000, $semua->inertiaProps('ringkasan.total'), 0.01);
        $this->assertSame(13, $semua->inertiaProps('ringkasan.barang_terjual'));
    }

    public function test_produk_yang_pernah_terjual_tidak_bisa_dihapus_dan_validasinya(): void
    {
        $admin = $this->buatAdmin();
        $terjual = $this->buatProduk('Laku', 10000, 10);
        $baru = $this->buatProduk('Baru', 10000, 10);
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $terjual->id, 'jumlah' => 1]]));

        $this->actingAs($admin)->delete("/admin/penjualan/produk/{$terjual->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('produk', ['id' => $terjual->id]);
        $this->actingAs($admin)->delete("/admin/penjualan/produk/{$baru->id}")->assertSessionHas('sukses');

        $this->actingAs($admin)->post('/admin/penjualan/produk', ['nama_produk' => 'Laku', 'harga' => 1000, 'stok' => 1])->assertSessionHasErrors('nama_produk');
        $this->actingAs($admin)->post('/admin/penjualan/produk', ['nama_produk' => 'Z', 'harga' => 0, 'stok' => 1])->assertSessionHasErrors('harga');
        $this->actingAs($admin)->post('/admin/penjualan/produk', ['nama_produk' => 'Z', 'harga' => 1000, 'stok' => -1])->assertSessionHasErrors('stok');
        $this->actingAs($admin)->post('/admin/penjualan/produk', ['nama_produk' => 'Z', 'harga' => 1000, 'stok' => 0])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put("/admin/penjualan/produk/{$terjual->id}", ['nama_produk' => 'Laku', 'harga' => 12000, 'stok' => 50])->assertSessionHasNoErrors();
        $this->assertSame(50, $terjual->fresh()->stok);
    }

    public function test_mengubah_harga_produk_tidak_mengubah_penjualan_lama(): void
    {
        $admin = $this->buatAdmin();
        $p = $this->buatProduk('Buku', 10000, 10);
        $this->actingAs($admin)->post('/admin/penjualan', $this->jual([['produk_id' => $p->id, 'jumlah' => 2]]));

        $this->actingAs($admin)->put("/admin/penjualan/produk/{$p->id}", ['nama_produk' => 'Buku', 'harga' => 99000, 'stok' => 8]);

        $this->assertDatabaseHas('detail_penjualan', ['produk_id' => $p->id, 'harga_satuan' => 10000, 'subtotal' => 20000]);
        $this->assertEqualsWithDelta(20000, (float) Penjualan::firstOrFail()->total, 0.01);
    }
}
