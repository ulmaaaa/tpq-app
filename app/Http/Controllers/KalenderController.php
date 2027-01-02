<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kalender kegiatan untuk semua peran. Admin boleh mengelola (lewat Admin\KegiatanController);
 * Kepala TPQ dan Guru hanya melihat.
 */
class KalenderController extends Controller
{
    private const DASAR = [
        'admin' => '/admin/kalender',
        'kepala' => '/kepala/kalender',
        'guru' => '/guru/kalender',
    ];

    public function index(Request $request): Response
    {
        $peran = $request->user()->role;
        $awal = $this->bulanDipilih($request);
        $akhir = $awal->copy()->endOfMonth();

        // Kegiatan yang beririsan dengan bulan ini (termasuk yang berlangsung beberapa hari).
        $kegiatan = Kegiatan::query()
            ->where('tanggal_mulai', '<=', $akhir->toDateString())
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_mulai) >= ?', [$awal->toDateString()])
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'judul' => $k->judul,
                'jenis' => $k->jenis,
                'jam_mulai' => $k->jam_mulai ? substr($k->jam_mulai, 0, 5) : null,
                'jam_selesai' => $k->jam_selesai ? substr($k->jam_selesai, 0, 5) : null,
                'deskripsi' => $k->deskripsi,
                'lokasi' => $k->lokasi,
                'tanggal_mulai' => $k->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $k->tanggal_selesai?->format('Y-m-d'),
            ]);

        return Inertia::render('Kalender/Index', [
            'judul' => 'Kalender',
            'dasarUrl' => self::DASAR[$peran],
            'bisaKelola' => $peran === 'admin',
            'bulan' => $awal->format('Y-m'),
            'hariIni' => Carbon::today()->format('Y-m-d'),
            'kegiatan' => $kegiatan,
        ]);
    }

    /** ?bulan=YYYY-MM; tidak sah atau di luar 2000-2100 dianggap bulan ini. */
    private function bulanDipilih(Request $request): Carbon
    {
        $bawaan = Carbon::today()->startOfMonth();
        $teks = $request->query('bulan');

        if (! is_string($teks)) {
            return $bawaan;
        }

        try {
            $bulan = Carbon::createFromFormat('!Y-m', $teks);
        } catch (\Throwable) {
            return $bawaan;
        }

        if ($bulan->format('Y-m') !== $teks || $bulan->year < 2000 || $bulan->year > 2100) {
            return $bawaan;
        }

        return $bulan;
    }
}
