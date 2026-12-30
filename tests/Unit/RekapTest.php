<?php

namespace Tests\Unit;

use App\Support\Laporan\Rekap;
use PHPUnit\Framework\TestCase;

class RekapTest extends TestCase
{
    private function kelas(): array
    {
        return [
            ['id' => 1, 'nama_kelas' => 'Jilid 2 Kelas A', 'guru' => 'Ustadzah Rina', 'murid_aktif' => 24],
            ['id' => 2, 'nama_kelas' => 'Iqro 1', 'guru' => 'Ustadz Hasan', 'murid_aktif' => 14],
            ['id' => 3, 'nama_kelas' => 'Iqro 2', 'guru' => null, 'murid_aktif' => 14],
        ];
    }

    private function hitung(): array
    {
        return [
            ['kelas_id' => 1, 'status' => 'hadir', 'jumlah' => '200'], ['kelas_id' => 1, 'status' => 'izin', 'jumlah' => 10],
            ['kelas_id' => 1, 'status' => 'sakit', 'jumlah' => 6], ['kelas_id' => 1, 'status' => 'alpa', 'jumlah' => 4],
            ['kelas_id' => 2, 'status' => 'hadir', 'jumlah' => 100], ['kelas_id' => 2, 'status' => 'alpa', 'jumlah' => 40],
        ];
    }

    public function test_rekap_absensi_per_kelas(): void
    {
        $r = Rekap::absensi($this->kelas(), $this->hitung(), [1 => '10', 2 => 10]);

        $this->assertSame([1, 2, 3], array_column($r['kelas'], 'id'));
        $this->assertSame(220, $r['kelas'][0]['total']);
        $this->assertSame(90.9, $r['kelas'][0]['persen_hadir']);
        $this->assertSame(71.4, $r['kelas'][1]['persen_hadir']);
        $this->assertSame(10, $r['kelas'][0]['hari']);
    }

    public function test_kelas_tanpa_absensi_bernilai_null_bukan_nol(): void
    {
        $k = Rekap::absensi($this->kelas(), $this->hitung(), [1 => 10, 2 => 10])['kelas'][2];

        $this->assertNull($k['persen_hadir']);
        $this->assertSame(0, $k['total']);
        $this->assertSame(0, $k['hari']);
    }

    public function test_total_gabungan_dihitung_dari_jumlah_bukan_rata_rata_persen(): void
    {
        $t = Rekap::absensi($this->kelas(), $this->hitung(), [])['total'];

        $this->assertSame(300, $t['hadir']);
        $this->assertSame(360, $t['total']);
        $this->assertSame(83.3, $t['persen_hadir']);
        $this->assertNotSame(round((90.9 + 71.4) / 2, 1), $t['persen_hadir']);
        $this->assertSame(52, $t['murid_aktif']);
    }

    public function test_kelas_dan_status_tak_dikenal_diabaikan(): void
    {
        $r = Rekap::absensi($this->kelas(), [['kelas_id' => 99, 'status' => 'hadir', 'jumlah' => 5], ['kelas_id' => 1, 'status' => 'terlambat', 'jumlah' => 5]], []);
        $this->assertSame(0, $r['total']['total']);
        $this->assertNull(Rekap::absensi([], [], [])['total']['persen_hadir']);
    }

    private function kelompok(): array
    {
        return [['id' => 1, 'nama' => 'Jilid 2 Kelas A'], ['id' => 2, 'nama' => 'Iqro 1'], ['id' => 3, 'nama' => 'Kosong']];
    }

    public function test_rekap_nilai_rata_lulus_dan_persen(): void
    {
        $n = Rekap::nilai($this->kelompok(), [
            ['id' => 1, 'jumlah' => 3, 'total_nilai' => '240.00', 'lulus' => 2],
            ['id' => 2, 'jumlah' => 1, 'total_nilai' => 50, 'lulus' => 0],
        ]);

        $this->assertSame(80.0, $n['kelompok'][0]['rata']);
        $this->assertSame(50.0, $n['kelompok'][1]['rata']);
        $this->assertSame(1, $n['kelompok'][0]['ulang']);
        $this->assertSame(66.7, $n['kelompok'][0]['persen_lulus']);
        $this->assertArrayNotHasKey('total_nilai', $n['kelompok'][0]);
        $this->assertArrayNotHasKey('total_nilai', $n['total']);
    }

    public function test_rata_rata_gabungan_berbobot_bukan_rata_rata_dari_rata_rata(): void
    {
        $t = Rekap::nilai($this->kelompok(), [
            ['id' => 1, 'jumlah' => 3, 'total_nilai' => '240.00', 'lulus' => 2],
            ['id' => 2, 'jumlah' => 1, 'total_nilai' => 50, 'lulus' => 0],
        ])['total'];

        $this->assertSame(72.5, $t['rata']);            // (240 + 50) / 4
        $this->assertNotSame(65.0, $t['rata']);         // (80 + 50) / 2 adalah cara yang keliru
        $this->assertSame(4, $t['jumlah']);
        $this->assertSame(2, $t['lulus']);
        $this->assertSame(2, $t['ulang']);
        $this->assertSame(50.0, $t['persen_lulus']);
    }

    public function test_kelompok_tanpa_nilai_tetap_tampil_dengan_null(): void
    {
        $k = Rekap::nilai($this->kelompok(), [])['kelompok'][2];

        $this->assertNull($k['rata']);
        $this->assertNull($k['persen_lulus']);
        $this->assertSame(0, $k['jumlah']);
    }

    public function test_beberapa_baris_pada_kelompok_sama_dijumlahkan_dan_persen_aman(): void
    {
        $this->assertSame(80.0, Rekap::nilai($this->kelompok(), [['id' => 1, 'jumlah' => 1, 'total_nilai' => 70, 'lulus' => 1], ['id' => 1, 'jumlah' => 1, 'total_nilai' => 90, 'lulus' => 1]])['kelompok'][0]['rata']);
        $this->assertSame(33.3, Rekap::persen(1, 3));
        $this->assertNull(Rekap::persen(0, 0));
        $this->assertNull(Rekap::persen(5, 0));
    }
}
