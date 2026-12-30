<?php

namespace Tests\Unit;

use App\Support\DeretBulanan;
use PHPUnit\Framework\TestCase;

class DeretBulananTest extends TestCase
{
    public function test_kunci_bulan_berurutan_dari_yang_tertua(): void
    {
        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], DeretBulanan::kunci('2026-12-13'));
        $this->assertSame(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02'], DeretBulanan::kunci('2027-02-28'));
        $this->assertSame(['2026-01', '2026-02', '2026-03'], DeretBulanan::kunci('2026-03-31', 3));
        $this->assertSame(['2028-01', '2028-02'], DeretBulanan::kunci('2028-02-29', 2));
        $this->assertSame(['2026-12'], DeretBulanan::kunci('2026-12-01', 1));
        $this->assertSame('2025-02', DeretBulanan::kunci('2026-01-01', 12)[0]);
    }

    public function test_susun_menjumlahkan_mengisi_nol_dan_mengabaikan_di_luar_rentang(): void
    {
        $kunci = DeretBulanan::kunci('2026-12-13');
        $s = DeretBulanan::susun($kunci, [
            ['bulan' => '2026-09', 'jenis' => 'pemasukan', 'total' => '4800000.00'],
            ['bulan' => '2026-09', 'jenis' => 'pemasukan', 'total' => 1000000],
            ['bulan' => '2026-09', 'jenis' => 'pengeluaran', 'total' => '3950000.00'],
            ['bulan' => '2026-12', 'jenis' => 'pemasukan', 'total' => 2300000],
            ['bulan' => '2025-01', 'jenis' => 'pemasukan', 'total' => 999],
            ['bulan' => '2026-12', 'jenis' => 'lain-lain', 'total' => 999],
        ]);

        $this->assertCount(6, $s);
        $this->assertSame(5800000.0, $s[2]['pemasukan']);
        $this->assertSame(3950000.0, $s[2]['pengeluaran']);
        $this->assertSame(['bulan' => '2026-07', 'pemasukan' => 0.0, 'pengeluaran' => 0.0], $s[0]);
        $this->assertSame(2300000.0, $s[5]['pemasukan']);
        $this->assertSame(0.0, $s[5]['pengeluaran']);
        $this->assertCount(6, DeretBulanan::susun($kunci, []));
    }
}
