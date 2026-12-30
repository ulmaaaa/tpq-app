<?php

namespace Tests\Unit;

use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

/** Periode laporan memakai Carbon yang sebenarnya; tanggal "hari ini" dibekukan agar hasilnya pasti. */
class PeriodeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function periode(array $query, string $hariIni = '2026-12-11'): array
    {
        Carbon::setTestNow(Carbon::parse($hariIni));

        return Periode::untukVue(Periode::dariRequest(Request::create('/x', 'GET', $query)));
    }

    public function test_bawaan_dan_preset(): void
    {
        $this->assertSame(['kunci' => 'bulan-ini', 'dari' => '2026-12-01', 'sampai' => '2026-12-31'], $this->periode([]));
        $this->assertSame(['kunci' => 'bulan-ini', 'dari' => '2026-12-01', 'sampai' => '2026-12-31'], $this->periode(['periode' => 'bulan-ini']));
        $this->assertSame(['kunci' => 'bulan-lalu', 'dari' => '2026-11-01', 'sampai' => '2026-11-30'], $this->periode(['periode' => 'bulan-lalu']));
        $this->assertSame(['kunci' => 'tahun-ini', 'dari' => '2026-01-01', 'sampai' => '2026-12-31'], $this->periode(['periode' => 'tahun-ini']));
        $this->assertSame(['kunci' => 'semua', 'dari' => null, 'sampai' => null], $this->periode(['periode' => 'semua']));
    }

    public function test_bulan_lalu_melewati_batas_tahun_dan_tidak_meluap(): void
    {
        $this->assertSame(['kunci' => 'bulan-lalu', 'dari' => '2025-12-01', 'sampai' => '2025-12-31'], $this->periode(['periode' => 'bulan-lalu'], '2026-01-15'));
        $this->assertSame(['kunci' => 'bulan-lalu', 'dari' => '2026-02-01', 'sampai' => '2026-02-28'], $this->periode(['periode' => 'bulan-lalu'], '2026-03-31'));
    }

    public function test_rentang_kustom(): void
    {
        $this->assertSame(['kunci' => 'kustom', 'dari' => '2026-10-05', 'sampai' => '2026-11-20'], $this->periode(['periode' => 'kustom', 'dari' => '2026-10-05', 'sampai' => '2026-11-20']));
        $this->assertSame(['kunci' => 'kustom', 'dari' => '2026-10-05', 'sampai' => '2026-11-20'], $this->periode(['periode' => 'kustom', 'dari' => '2026-11-20', 'sampai' => '2026-10-05']), 'rentang terbalik ditukar');
    }

    public function test_masukan_tidak_sah_kembali_ke_bulan_ini(): void
    {
        $bulanIni = ['kunci' => 'bulan-ini', 'dari' => '2026-12-01', 'sampai' => '2026-12-31'];

        $this->assertSame($bulanIni, $this->periode(['periode' => 'kustom', 'dari' => '2026-10-05']));
        $this->assertSame($bulanIni, $this->periode(['periode' => 'kustom', 'dari' => '2026-13-45', 'sampai' => 'abc']));
        $this->assertSame($bulanIni, $this->periode(['periode' => 'kustom', 'dari' => '2026-02-31', 'sampai' => '2026-03-01']));
        $this->assertSame($bulanIni, $this->periode(['periode' => 'minggu-depan']));
        $this->assertSame($bulanIni, $this->periode(['periode' => ['x']]));
    }
}
