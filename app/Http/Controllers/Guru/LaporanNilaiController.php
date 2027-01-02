<?php

namespace App\Http\Controllers\Guru;

use App\Models\Materi;
use App\Models\Murid;
use App\Models\Nilai;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Laporan nilai per materi, per bulan, dan per murid (rapot per semester). Hanya kelas sendiri. */
class LaporanNilaiController extends GuruController
{
    private const JENIS = ['harian', 'hafalan', 'ujian'];

    public function index(Request $request): Response
    {
        $kelas = $this->kelasWajib($request);
        $materi = Materi::orderBy('id')->get(['id', 'nama_materi']);
        $materiId = (int) $request->query('materi_id');
        $materiId = $materi->contains('id', $materiId) ? $materiId : (int) $materi->first()?->id;

        $teks = $request->query('bulan');
        $bulan = is_string($teks) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $teks)
            ? Carbon::createFromFormat('!Y-m', $teks)
            : Carbon::today()->startOfMonth();

        $murid = $this->muridAktif($kelas);
        $nilai = Nilai::whereIn('murid_id', $murid->pluck('id'))
            ->where('materi_id', $materiId)
            ->whereBetween('tanggal', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->get()->groupBy('murid_id');

        return Inertia::render('Guru/LaporanNilai', [
            'judul' => 'Laporan nilai',
            'kelas' => $kelas->nama_kelas,
            'materi' => $materi,
            'filter' => ['materi_id' => $materiId, 'bulan' => $bulan->format('Y-m')],
            'baris' => $murid->map(fn ($m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'rata' => $this->rataPerJenis($nilai->get($m->id, collect())),
            ])->values(),
        ]);
    }

    /** Rapot satu murid untuk satu semester. Ganjil = Juli-Desember, Genap = Januari-Juni. */
    public function rapot(Request $request, Murid $murid): Response
    {
        $kelas = $this->kelasWajib($request);
        abort_unless((int) $murid->kelas_id === (int) $kelas->id && $murid->status === 'aktif', 404);

        $hariIni = Carbon::today();
        $tahun = (int) $request->query('tahun', $hariIni->year);
        $tahun = $tahun >= 2000 && $tahun <= 2099 ? $tahun : $hariIni->year;
        $semester = $request->query('semester');
        $semester = in_array($semester, ['ganjil', 'genap'], true) ? $semester : ($hariIni->month >= 7 ? 'ganjil' : 'genap');

        $awal = Carbon::create($tahun, $semester === 'ganjil' ? 7 : 1, 1);
        $rentang = [$awal->toDateString(), $awal->copy()->addMonths(5)->endOfMonth()->toDateString()];
        $nilai = $murid->nilai()->whereBetween('tanggal', $rentang)->get()->groupBy('materi_id');
        $absensi = $murid->absensi()->whereBetween('tanggal', $rentang)->get()->countBy('status');

        return Inertia::render('Guru/Rapot', [
            'judul' => 'Rapot',
            'lembaga' => config('tpq.nama'),
            'guru' => $request->user()->guru->nama,
            'murid' => ['id' => $murid->id, 'nama' => $murid->nama, 'nis' => $murid->nis, 'kelas' => $kelas->nama_kelas],
            'filter' => ['tahun' => $tahun, 'semester' => $semester],
            'tahunAjaran' => $semester === 'ganjil' ? "{$tahun}/".($tahun + 1) : ($tahun - 1)."/{$tahun}",
            'baris' => Materi::orderBy('id')->get()->map(fn ($m) => [
                'materi' => $m->nama_materi,
                'rata' => $this->rataPerJenis($nilai->get($m->id, collect())),
            ])->values(),
            'absensi' => array_merge(['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0], $absensi->all()),
        ]);
    }

    private function rataPerJenis($nilai): array
    {
        return collect(self::JENIS)->mapWithKeys(function ($jenis) use ($nilai) {
            $set = $nilai->where('jenis_penilaian', $jenis);

            return [$jenis => $set->isEmpty() ? null : round($set->avg(fn ($n) => (float) $n->nilai), 1)];
        })->all();
    }
}
