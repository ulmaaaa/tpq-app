<?php

namespace App\Http\Controllers\Guru;

use App\Models\Murid;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Detail murid (hanya baca). Guru hanya boleh membuka murid di kelasnya sendiri. */
class MuridController extends GuruController
{
    public function show(Request $request, Murid $murid): Response
    {
        $kelas = $this->kelasWajib($request);
        abort_unless((int) $murid->kelas_id === (int) $kelas->id && $murid->status === 'aktif', 404);

        // ?bulan=YYYY-MM; kosong, tidak sah, atau di masa depan = bulan ini.
        $teks = $request->query('bulan');
        $ini = Carbon::today()->startOfMonth();
        $bulan = is_string($teks) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $teks) && $teks <= $ini->format('Y-m')
            ? Carbon::createFromFormat('!Y-m', $teks)
            : $ini;

        $absensi = $murid->absensi()
            ->whereBetween('tanggal', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')
            ->get();

        return Inertia::render('Guru/MuridDetail', [
            'judul' => 'Detail murid',
            'bulan' => $bulan->format('Y-m'),
            'bulanIni' => $ini->format('Y-m'),
            'idMurid' => $murid->id,
            'murid' => [
                'nama' => $murid->nama,
                'nis' => $murid->nis,
                'jenis_kelamin' => $murid->jenis_kelamin,
                'tempat_lahir' => $murid->tempat_lahir,
                'tanggal_lahir' => $murid->tanggal_lahir?->format('Y-m-d'),
                'alamat' => $murid->alamat,
                'kelas' => $kelas->nama_kelas,
            ],
            'wali' => $murid->wali?->only(['nama', 'hubungan', 'no_wa']),
            'hitung' => array_merge(['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0], $absensi->countBy('status')->all()),
            'absensi' => $absensi->map(fn ($a) => [
                'tanggal' => $a->tanggal->format('Y-m-d'),
                'status' => $a->status,
                'keterangan' => $a->keterangan,
            ])->values(),
            'nilai' => $murid->nilai()->with('materi')->orderByDesc('tanggal')->orderByDesc('id')->limit(20)->get()
                ->map(fn ($n) => [
                    'id' => $n->id,
                    'materi' => $n->materi?->nama_materi,
                    'tanggal' => $n->tanggal->format('Y-m-d'),
                    'nilai' => (float) $n->nilai,
                    'lulus' => $n->isLulus(),
                ])->values(),
        ]);
    }
}
