<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Periode laporan dari alamat (?periode=...). Dipakai Keuangan, Penjualan, dan laporan Kepala.
 *   bulan-ini (bawaan) | bulan-lalu | tahun-ini | semua | kustom (dengan ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD)
 * Nilai tidak sah dianggap bulan-ini.
 */
class Periode
{
    public const KUNCI = ['bulan-ini', 'bulan-lalu', 'tahun-ini', 'semua', 'kustom'];

    /** @return array{kunci: string, dari: ?Carbon, sampai: ?Carbon} */
    public static function dariRequest(Request $request): array
    {
        $kunci = $request->query('periode', 'bulan-ini');
        $kunci = is_string($kunci) && in_array($kunci, self::KUNCI, true) ? $kunci : 'bulan-ini';

        if ($kunci === 'kustom') {
            $dari = self::tanggal($request->query('dari'));
            $sampai = self::tanggal($request->query('sampai'));

            if ($dari && $sampai) {
                if ($dari->greaterThan($sampai)) {
                    [$dari, $sampai] = [$sampai, $dari];
                }

                return ['kunci' => 'kustom', 'dari' => $dari, 'sampai' => $sampai];
            }

            $kunci = 'bulan-ini'; // tanggal belum lengkap atau tidak sah
        }

        $hariIni = Carbon::today();
        $bulanLalu = $hariIni->copy()->subMonthNoOverflow();

        return match ($kunci) {
            'bulan-lalu' => ['kunci' => $kunci, 'dari' => $bulanLalu->copy()->startOfMonth(), 'sampai' => $bulanLalu->copy()->endOfMonth()],
            'tahun-ini' => ['kunci' => $kunci, 'dari' => $hariIni->copy()->startOfYear(), 'sampai' => $hariIni->copy()->endOfYear()],
            'semua' => ['kunci' => $kunci, 'dari' => null, 'sampai' => null],
            default => ['kunci' => 'bulan-ini', 'dari' => $hariIni->copy()->startOfMonth(), 'sampai' => $hariIni->copy()->endOfMonth()],
        };
    }

    /** Bentuk yang dikirim ke Vue. */
    public static function untukVue(array $periode): array
    {
        return [
            'kunci' => $periode['kunci'],
            'dari' => $periode['dari']?->format('Y-m-d'),
            'sampai' => $periode['sampai']?->format('Y-m-d'),
        ];
    }

    private static function tanggal(mixed $teks): ?Carbon
    {
        if (! is_string($teks)) {
            return null;
        }

        try {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $teks);
        } catch (\Throwable) {
            return null;
        }

        return $tanggal->format('Y-m-d') === $teks ? $tanggal : null;
    }
}
