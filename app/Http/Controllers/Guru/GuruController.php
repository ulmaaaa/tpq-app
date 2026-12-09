<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Dasar untuk semua controller Guru.
 * Akses guru dibatasi lewat kelas.guru_id (NF-02): kelas SELALU diambil dari akun yang login,
 * tidak pernah dari kiriman pengguna, sehingga guru tidak bisa membuka kelas guru lain.
 */
abstract class GuruController extends Controller
{
    /** Kelas yang diampu guru yang sedang login (null jika belum ditugaskan). */
    protected function kelasSaya(Request $request): ?Kelas
    {
        return $request->user()->guru?->kelas()->orderBy('id')->first();
    }

    protected function kelasWajib(Request $request): Kelas
    {
        return $this->kelasSaya($request) ?? abort(403, 'Anda belum ditugaskan ke kelas mana pun.');
    }

    /** Murid aktif di kelas, urut nama. */
    protected function muridAktif(Kelas $kelas): Collection
    {
        return $kelas->murid()->where('status', 'aktif')->orderBy('nama')->get();
    }

    /** Tanggal dari ?tanggal=YYYY-MM-DD. Tidak valid atau di masa depan -> hari ini. */
    protected function tanggalDipilih(Request $request): Carbon
    {
        $hariIni = Carbon::today();
        $teks = $request->query('tanggal');

        if (! is_string($teks)) {
            return $hariIni;
        }

        try {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $teks);
        } catch (\Throwable) {
            return $hariIni;
        }

        if ($tanggal->format('Y-m-d') !== $teks || $tanggal->greaterThan($hariIni)) {
            return $hariIni;
        }

        return $tanggal;
    }
}
