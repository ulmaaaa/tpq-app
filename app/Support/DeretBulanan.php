<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Deret bulanan untuk grafik pemasukan vs pengeluaran. Murni (tanpa database), agar mudah diuji.
 */
class DeretBulanan
{
    /**
     * Kunci bulan ("YYYY-MM") dari yang tertua sampai bulan pada $hariIni, sebanyak $jumlah.
     *
     * @return list<string>
     */
    public static function kunci(string $hariIni, int $jumlah = 6): array
    {
        $awal = (new DateTimeImmutable($hariIni))->modify('first day of this month');
        $hasil = [];

        for ($i = $jumlah - 1; $i >= 0; $i--) {
            $hasil[] = $awal->modify("-{$i} months")->format('Y-m');
        }

        return $hasil;
    }

    /**
     * Susun deret dari baris hasil query ({bulan, jenis, total}). Bulan tanpa transaksi bernilai 0.
     * Baris di luar $kunci diabaikan.
     *
     * @param  list<string>  $kunci
     * @param  iterable<array{bulan: string, jenis: string, total: int|float|string}>  $baris
     * @return list<array{bulan: string, pemasukan: float, pengeluaran: float}>
     */
    public static function susun(array $kunci, iterable $baris): array
    {
        $deret = [];
        foreach ($kunci as $k) {
            $deret[$k] = ['bulan' => $k, 'pemasukan' => 0.0, 'pengeluaran' => 0.0];
        }

        foreach ($baris as $b) {
            if (isset($deret[$b['bulan']]) && in_array($b['jenis'], ['pemasukan', 'pengeluaran'], true)) {
                $deret[$b['bulan']][$b['jenis']] += (float) $b['total'];
            }
        }

        return array_values($deret);
    }
}
