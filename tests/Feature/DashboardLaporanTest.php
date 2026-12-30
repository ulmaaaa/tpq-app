<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\DetailPenjualan;
use App\Models\Kegiatan;
use App\Models\Nilai;
use App\Models\Penjualan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** UC-02 dashboard (Admin dan Kepala) dan UC-12 laporan Kepala: angka harus cocok dengan data di database. */
class DashboardLaporanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function hariIni(): string
    {
        return Carbon::today()->toDateString();
    }

    // ---------- dashboard ----------

    private function siapkanDashboard(): array
    {
        $admin = $this->buatAdmin();
        [, $guruAktif] = $this->buatGuru('Guru Aktif');
        $this->buatGuru('Guru Nonaktif', false);
        $kelasA = $this->buatKelas($guruAktif);
        $this->buatKelas();
        $this->buatMurid($kelasA);
        $this->buatMurid($kelasA);
        $this->buatMurid($kelasA);
        $this->buatMurid($kelasA, null, ['status' => 'nonaktif']);
        $this->buatMurid($kelasA, null, ['status' => 'lulus']);

        $masuk = $this->buatKategori('pemasukan');
        $keluar = $this->buatKategori('pengeluaran');
        $this->buatTransaksi($masuk, 1000000, $this->hariIni(), $admin);
        $this->buatTransaksi($keluar, 300000, $this->hariIni(), $admin);
        $this->buatTransaksi($keluar, 125000, Carbon::today()->startOfMonth()->subMonths(2)->addDays(2)->toDateString(), $admin);

        $kemarin = Carbon::yesterday()->toDateString();
        $besok = Carbon::tomorrow()->toDateString();
        Kegiatan::create(['judul' => 'Sudah Lewat', 'tanggal_mulai' => Carbon::today()->subDays(5)->toDateString(), 'tanggal_selesai' => $kemarin, 'user_id' => $admin->id]);
        Kegiatan::create(['judul' => 'Sedang Berlangsung', 'tanggal_mulai' => $kemarin, 'tanggal_selesai' => $besok, 'user_id' => $admin->id]);
        Kegiatan::create(['judul' => 'Lima Hari Lagi', 'tanggal_mulai' => Carbon::today()->addDays(5)->toDateString(), 'user_id' => $admin->id]);

        return [$admin, $this->buatKepala()];
    }

    public function test_dashboard_admin_menampilkan_ringkasan_yang_benar(): void
    {
        [$admin] = $this->siapkanDashboard();

        $r = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Dashboard/Index')->where('bisaKelola', true)->where('dasarUrl', '/admin'));

        $this->assertSame(3, $r->inertiaProps('ringkasan.murid_aktif'));   // nonaktif dan lulus tidak dihitung
        $this->assertSame(2, $r->inertiaProps('ringkasan.jumlah_kelas'));
        $this->assertSame(1, $r->inertiaProps('ringkasan.guru_aktif'));
        $this->assertEqualsWithDelta(575000, $r->inertiaProps('ringkasan.saldo_kas'), 0.01);          // 1.000.000 - 300.000 - 125.000
        $this->assertEqualsWithDelta(1000000, $r->inertiaProps('ringkasan.pemasukan_bulan'), 0.01);
        $this->assertEqualsWithDelta(300000, $r->inertiaProps('ringkasan.pengeluaran_bulan'), 0.01);
        $this->assertSame(Carbon::today()->format('Y-m'), $r->inertiaProps('bulanIni'));
    }

    public function test_dashboard_kepala_sama_isinya_tetapi_hanya_lihat(): void
    {
        [, $kepala] = $this->siapkanDashboard();

        $r = $this->actingAs($kepala)->get('/kepala/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p->where('bisaKelola', false)->where('dasarUrl', '/kepala'));
        $this->assertSame(3, $r->inertiaProps('ringkasan.murid_aktif'));
        $this->assertEqualsWithDelta(575000, $r->inertiaProps('ringkasan.saldo_kas'), 0.01);
    }

    public function test_grafik_enam_bulan_berurutan_dengan_nilai_yang_benar(): void
    {
        [$admin] = $this->siapkanDashboard();

        $grafik = $this->actingAs($admin)->get('/admin/dashboard')->inertiaProps('grafik');

        $this->assertCount(6, $grafik);
        $this->assertSame(Carbon::today()->format('Y-m'), $grafik[5]['bulan']);
        $this->assertSame(Carbon::today()->startOfMonth()->subMonths(5)->format('Y-m'), $grafik[0]['bulan']);
        $this->assertEqualsWithDelta(1000000, $grafik[5]['pemasukan'], 0.01);
        $this->assertEqualsWithDelta(300000, $grafik[5]['pengeluaran'], 0.01);
        $this->assertSame(Carbon::today()->startOfMonth()->subMonths(2)->format('Y-m'), $grafik[3]['bulan']);
        $this->assertEqualsWithDelta(125000, $grafik[3]['pengeluaran'], 0.01);
        $this->assertEqualsWithDelta(0, $grafik[4]['pemasukan'] + $grafik[4]['pengeluaran'], 0.01);   // bulan tanpa transaksi bernilai 0
    }

    public function test_agenda_memuat_yang_berlangsung_dan_akan_datang_tetapi_tidak_yang_sudah_lewat(): void
    {
        [$admin] = $this->siapkanDashboard();

        $agenda = $this->actingAs($admin)->get('/admin/dashboard')->inertiaProps('agenda');

        $this->assertSame(['Sedang Berlangsung', 'Lima Hari Lagi'], array_column($agenda, 'judul'));
    }

    public function test_transaksi_terbaru_maksimal_lima_urut_dari_yang_terbaru(): void
    {
        $admin = $this->buatAdmin();
        $k = $this->buatKategori('pemasukan');
        foreach (range(1, 7) as $hariLalu) {
            $this->buatTransaksi($k, $hariLalu * 1000, Carbon::today()->subDays($hariLalu)->toDateString(), $admin);
        }

        $terbaru = $this->actingAs($admin)->get('/admin/dashboard')->inertiaProps('transaksiTerbaru');

        $this->assertCount(5, $terbaru);
        $this->assertEqualsWithDelta(1000, $terbaru[0]['nominal'], 0.01);   // kemarin
        $this->assertEqualsWithDelta(5000, $terbaru[4]['nominal'], 0.01);
    }

    // ---------- laporan keuangan dan penjualan ----------

    public function test_laporan_keuangan_kepala_sama_dengan_halaman_keuangan_admin(): void
    {
        [$admin, $kepala] = $this->siapkanDashboard();

        foreach (['semua', 'bulan-ini', 'bulan-lalu', 'tahun-ini'] as $periode) {
            $a = $this->actingAs($admin)->get("/admin/keuangan?periode={$periode}");
            $k = $this->actingAs($kepala)->get("/kepala/laporan?periode={$periode}");

            foreach (['saldo_awal', 'pemasukan', 'pengeluaran', 'saldo_akhir', 'saldo_kas'] as $kunci) {
                $this->assertEqualsWithDelta($a->inertiaProps("ringkasan.{$kunci}"), $k->inertiaProps("ringkasan.{$kunci}"), 0.01, "{$kunci} pada periode {$periode}");
            }
            $this->assertEquals($a->inertiaProps('perKategori'), $k->inertiaProps('perKategori'), "rincian kategori periode {$periode}");
        }
    }

    public function test_laporan_penjualan_kepala(): void
    {
        $admin = $this->buatAdmin();
        $kepala = $this->buatKepala();
        $p = $this->buatProduk('Buku', 10000, 100);
        $j = Penjualan::create(['tanggal' => $this->hariIni(), 'nama_pembeli' => 'Ibu Siti', 'total' => 30000, 'user_id' => $admin->id]);
        DetailPenjualan::create(['penjualan_id' => $j->id, 'produk_id' => $p->id, 'jumlah' => 3, 'harga_satuan' => 10000, 'subtotal' => 30000]);

        $r = $this->actingAs($kepala)->get('/kepala/laporan/penjualan')->assertOk();

        $this->assertEqualsWithDelta(30000, $r->inertiaProps('ringkasan.total'), 0.01);
        $this->assertSame(1, $r->inertiaProps('ringkasan.jumlah_transaksi'));
        $this->assertSame(3, $r->inertiaProps('ringkasan.barang_terjual'));
        $this->assertSame('Buku ×3', $r->inertiaProps('riwayat.data.0.barang'));
    }

    // ---------- rekap absensi ----------

    public function test_rekap_absensi_per_kelas_persen_dan_periode(): void
    {
        $kepala = $this->buatKepala();
        [$akun, $guru] = $this->buatGuru();
        $kelasA = $this->buatKelas($guru, 'Kelas A');
        $this->buatKelas(null, 'Kelas B');                                     // tanpa absensi
        $murid = collect(range(1, 5))->map(fn () => $this->buatMurid($kelasA));

        foreach ($murid as $i => $m) {                                          // hari ini: 4 hadir, 1 alpa
            Absensi::create(['murid_id' => $m->id, 'kelas_id' => $kelasA->id, 'tanggal' => $this->hariIni(), 'status' => $i === 4 ? 'alpa' : 'hadir', 'dicatat_oleh' => $akun->id]);
        }
        $lalu = Carbon::today()->subMonthNoOverflow()->startOfMonth()->toDateString();
        foreach ([0, 1] as $i) {                                                // bulan lalu: 2 hadir
            Absensi::create(['murid_id' => $murid[$i]->id, 'kelas_id' => $kelasA->id, 'tanggal' => $lalu, 'status' => 'hadir', 'dicatat_oleh' => $akun->id]);
        }

        $baris = fn ($r, string $nama) => collect($r->inertiaProps('rekap.kelas'))->firstWhere('nama_kelas', $nama);

        $ini = $this->actingAs($kepala)->get('/kepala/laporan/absensi?periode=bulan-ini')->assertOk();
        $a = $baris($ini, 'Kelas A');
        $this->assertSame(5, $a['total']);
        $this->assertSame(4, $a['hadir']);
        $this->assertSame(1, $a['alpa']);
        $this->assertSame(1, $a['hari']);
        $this->assertEqualsWithDelta(80.0, $a['persen_hadir'], 0.001);
        $this->assertNull($baris($ini, 'Kelas B')['persen_hadir']);              // tanpa data = null, bukan 0
        $this->assertEqualsWithDelta(80.0, $ini->inertiaProps('rekap.total.persen_hadir'), 0.001);
        $this->assertSame(5, $a['murid_aktif']);

        $semua = $this->actingAs($kepala)->get('/kepala/laporan/absensi?periode=semua');
        $a = $baris($semua, 'Kelas A');
        $this->assertSame(7, $a['total']);
        $this->assertSame(2, $a['hari']);
        $this->assertEqualsWithDelta(85.7, $a['persen_hadir'], 0.001);           // 6 dari 7

        $this->assertSame(2, $baris($this->actingAs($kepala)->get('/kepala/laporan/absensi?periode=bulan-lalu'), 'Kelas A')['total']);
    }

    // ---------- rekap nilai ----------

    public function test_rekap_nilai_per_kelas_dan_per_materi_cocok_satu_sama_lain(): void
    {
        $kepala = $this->buatKepala();
        [$akun, $guru] = $this->buatGuru();
        $kelasA = $this->buatKelas($guru, 'Kelas A');
        $bacaan = $this->buatMateri('Bacaan');
        $tajwid = $this->buatMateri('Tajwid');
        [$m1, $m2, $m3] = [$this->buatMurid($kelasA), $this->buatMurid($kelasA), $this->buatMurid($kelasA)];
        $tanpaKelas = $this->buatMurid(null);

        $nilai = fn ($murid, $materi, $angka) => Nilai::create(['murid_id' => $murid->id, 'materi_id' => $materi->id, 'jenis_penilaian' => 'harian', 'nilai' => $angka, 'tanggal' => $this->hariIni(), 'dicatat_oleh' => $akun->id]);
        $nilai($m1, $bacaan, 80);
        $nilai($m2, $bacaan, 80);
        $nilai($m3, $bacaan, 60);
        $nilai($m1, $tajwid, 70);          // tepat di batas kelulusan: lulus
        $nilai($tanpaKelas, $bacaan, 10);  // murid tanpa kelas: tidak ikut kedua rekap

        $r = $this->actingAs($kepala)->get('/kepala/laporan/nilai?periode=bulan-ini')->assertOk();

        $total = $r->inertiaProps('perKelas.total');
        $this->assertSame(4, $total['jumlah']);
        $this->assertSame(3, $total['lulus']);
        $this->assertSame(1, $total['ulang']);
        $this->assertEqualsWithDelta(72.5, $total['rata'], 0.001);               // (80+80+60+70)/4
        $this->assertEqualsWithDelta(75.0, $total['persen_lulus'], 0.001);

        $this->assertSame(4, $r->inertiaProps('perMateri.total.jumlah'));         // sama dengan rekap per kelas
        $this->assertEqualsWithDelta(72.5, $r->inertiaProps('perMateri.total.rata'), 0.001);

        $materi = fn (string $nama) => collect($r->inertiaProps('perMateri.kelompok'))->firstWhere('nama', $nama);
        $this->assertSame(3, $materi('Bacaan')['jumlah']);
        $this->assertEqualsWithDelta(73.3, $materi('Bacaan')['rata'], 0.001);     // 220/3
        $this->assertEqualsWithDelta(66.7, $materi('Bacaan')['persen_lulus'], 0.001);
        $this->assertEqualsWithDelta(100.0, $materi('Tajwid')['persen_lulus'], 0.001);
        $this->assertSame(70, $r->inertiaProps('kkm'));

        $kelas = collect($r->inertiaProps('perKelas.kelompok'))->firstWhere('nama', 'Kelas A');
        $this->assertSame(4, $kelas['jumlah']);

        $kosong = $this->actingAs($kepala)->get('/kepala/laporan/nilai?periode=bulan-lalu');
        $this->assertSame(0, $kosong->inertiaProps('perKelas.total.jumlah'));
        $this->assertNull($kosong->inertiaProps('perKelas.total.rata'));
    }
}
