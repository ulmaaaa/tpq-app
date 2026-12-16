<?php

namespace App\Support\Laporan;

/**
 * Perhitungan rekap laporan Kepala TPQ tanpa database, agar mudah diuji.
 * Query hanya menyiapkan jumlah mentah; persen dan rata-rata dihitung di sini.
 */
class Rekap
{
    /**
     * Rekap absensi per kelas.
     *
     * @param  list<array{id: int, nama_kelas: string, guru: ?string, murid_aktif: int}>  $kelas
     * @param  iterable<array{kelas_id: int|string, status: string, jumlah: int|string}>  $hitung  jumlah catatan per kelas dan status
     * @param  array<int|string, int|string>  $hari  jumlah tanggal berbeda yang punya absensi, per kelas
     * @return array{kelas: list<array>, total: array}
     */
    public static function absensi(array $kelas, iterable $hitung, array $hari): array
    {
        $baris = [];
        foreach ($kelas as $k) {
            $baris[$k['id']] = $k + ['hari' => (int) ($hari[$k['id']] ?? 0), 'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        }

        foreach ($hitung as $h) {
            $id = (int) $h['kelas_id'];

            if (isset($baris[$id]) && in_array($h['status'], ['hadir', 'izin', 'sakit', 'alpa'], true)) {
                $baris[$id][$h['status']] += (int) $h['jumlah'];
            }
        }

        $total = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'murid_aktif' => 0];

        $hasil = [];
        foreach ($baris as $b) {
            $b['total'] = $b['hadir'] + $b['izin'] + $b['sakit'] + $b['alpa'];
            $b['persen_hadir'] = self::persen($b['hadir'], $b['total']);

            foreach (['hadir', 'izin', 'sakit', 'alpa', 'murid_aktif'] as $kunci) {
                $total[$kunci] += $b[$kunci];
            }

            $hasil[] = $b;
        }

        $total['total'] = $total['hadir'] + $total['izin'] + $total['sakit'] + $total['alpa'];
        $total['persen_hadir'] = self::persen($total['hadir'], $total['total']);

        return ['kelas' => $hasil, 'total' => $total];
    }

    /**
     * Rekap nilai per kelompok (kelas atau materi). Rata-rata gabungan dihitung dari JUMLAH nilai
     * dibagi banyaknya nilai, bukan rata-rata dari rata-rata (yang keliru bila banyak nilainya berbeda).
     *
     * @param  list<array{id: int, nama: string}>  $kelompok
     * @param  iterable<array{id: int|string, jumlah: int|string, total_nilai: int|float|string, lulus: int|string}>  $baris
     * @return array{kelompok: list<array>, total: array}
     */
    public static function nilai(array $kelompok, iterable $baris): array
    {
        $isi = [];
        foreach ($kelompok as $k) {
            $isi[$k['id']] = $k + ['jumlah' => 0, 'total_nilai' => 0.0, 'lulus' => 0];
        }

        foreach ($baris as $b) {
            $id = (int) $b['id'];

            if (isset($isi[$id])) {
                $isi[$id]['jumlah'] += (int) $b['jumlah'];
                $isi[$id]['total_nilai'] += (float) $b['total_nilai'];
                $isi[$id]['lulus'] += (int) $b['lulus'];
            }
        }

        $total = ['jumlah' => 0, 'total_nilai' => 0.0, 'lulus' => 0];
        $hasil = [];

        foreach ($isi as $i) {
            $i['ulang'] = $i['jumlah'] - $i['lulus'];
            $i['rata'] = $i['jumlah'] > 0 ? round($i['total_nilai'] / $i['jumlah'], 1) : null;
            $i['persen_lulus'] = self::persen($i['lulus'], $i['jumlah']);

            $total['jumlah'] += $i['jumlah'];
            $total['total_nilai'] += $i['total_nilai'];
            $total['lulus'] += $i['lulus'];

            unset($i['total_nilai']);
            $hasil[] = $i;
        }

        $total['ulang'] = $total['jumlah'] - $total['lulus'];
        $total['rata'] = $total['jumlah'] > 0 ? round($total['total_nilai'] / $total['jumlah'], 1) : null;
        $total['persen_lulus'] = self::persen($total['lulus'], $total['jumlah']);
        unset($total['total_nilai']);

        return ['kelompok' => $hasil, 'total' => $total];
    }

    /** Persen satu angka desimal; null bila tidak ada data (bukan 0, agar tidak terbaca "0% hadir"). */
    public static function persen(int|float $bagian, int|float $seluruh): ?float
    {
        return $seluruh > 0 ? round($bagian / $seluruh * 100, 1) : null;
    }
}
