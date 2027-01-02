<?php

namespace App\Http\Controllers\Guru;

use App\Models\Absensi;
use App\Models\Kegiatan;
use App\Models\Nilai;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KelasSayaController extends GuruController
{
    /** Aturan "perlu perhatian" (ubah angkanya di sini bila perlu). */
    private const HARI_PANTAUAN = 30;   // melihat data sekian hari terakhir
    private const BATAS_ALPA = 2;       // alpa sekian kali atau lebih

    public function index(Request $request): Response
    {
        $kelas = $this->kelasSaya($request);

        if (! $kelas) {
            return Inertia::render('Guru/KelasSaya', ['judul' => 'Kelas saya', 'kelas' => null]);
        }

        $hariIni = Carbon::today();
        $murid = $this->muridAktif($kelas);
        $idMurid = $murid->pluck('id');

        // --- Absensi hari ini ---
        $absensiHariIni = Absensi::where('kelas_id', $kelas->id)
            ->where('tanggal', $hariIni->toDateString())
            ->whereIn('murid_id', $idMurid)
            ->get();

        $hitung = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        foreach ($absensiHariIni as $a) {
            $hitung[$a->status]++;
        }

        $terisi = $absensiHariIni->count();
        $statusAbsensi = $terisi === 0 ? 'belum' : ($terisi >= $murid->count() ? 'sudah' : 'sebagian');

        // --- Murid yang perlu perhatian ---
        $mulai = $hariIni->copy()->subDays(self::HARI_PANTAUAN)->toDateString();

        $jumlahAlpa = Absensi::whereIn('murid_id', $idMurid)
            ->where('status', 'alpa')
            ->where('tanggal', '>=', $mulai)
            ->selectRaw('murid_id, count(*) as jumlah')
            ->groupBy('murid_id')
            ->pluck('jumlah', 'murid_id');

        $nilaiRendah = Nilai::whereIn('murid_id', $idMurid)
            ->where('tanggal', '>=', $mulai)
            ->where('nilai', '<', Nilai::KKM)
            ->pluck('murid_id')
            ->unique()
            ->values()
            ->all();

        $daftarMurid = $murid->map(function ($m) use ($jumlahAlpa, $nilaiRendah) {
            $alasan = [];
            $alpa = (int) $jumlahAlpa->get($m->id, 0);

            if ($alpa >= self::BATAS_ALPA) {
                $alasan[] = "Alpa {$alpa} kali";
            }
            if (in_array($m->id, $nilaiRendah, true)) {
                $alasan[] = 'Ada nilai di bawah ' . Nilai::KKM;
            }

            return [
                'id' => $m->id,
                'nama' => $m->nama,
                'nis' => $m->nis,
                'jenis_kelamin' => $m->jenis_kelamin,
                'perhatian' => $alasan,
            ];
        })->values();

        // --- Persentase hadir 7 hari terakhir (termasuk hari ini) ---
        $pekan = Absensi::whereIn('murid_id', $idMurid)
            ->whereBetween('tanggal', [$hariIni->copy()->subDays(6)->toDateString(), $hariIni->toDateString()]);
        $tercatat = (clone $pekan)->count();
        $kehadiran = $tercatat > 0 ? (int) round((clone $pekan)->where('status', 'hadir')->count() * 100 / $tercatat) : null;

        // --- Grafik: persentase hadir per hari, 5 hari tercatat terakhir ---
        $grafik = (clone $pekan)->get()
            ->groupBy(fn ($a) => $a->tanggal->format('Y-m-d'))
            ->sortKeys()
            ->map(fn ($baris, $tanggal) => [
                'tanggal' => $tanggal,
                'persen' => (int) round($baris->where('status', 'hadir')->count() * 100 / $baris->count()),
            ])->values()->take(-5)->values();

        // --- Penilaian terakhir (tanggal dan materi terbaru) ---
        $akhir = Nilai::with('materi')->whereIn('murid_id', $idMurid)->orderByDesc('tanggal')->orderByDesc('id')->first();
        $nilaiTerbaru = null;

        if ($akhir) {
            $set = Nilai::whereIn('murid_id', $idMurid)
                ->where('materi_id', $akhir->materi_id)
                ->whereDate('tanggal', $akhir->tanggal->format('Y-m-d'))
                ->get();
            $lulus = $set->filter(fn ($n) => $n->isLulus())->count();
            $nilaiTerbaru = [
                'materi' => $akhir->materi?->nama_materi,
                'rata' => (int) round($set->avg(fn ($n) => (float) $n->nilai)),
                'lulus' => $lulus,
                'ulang' => $set->count() - $lulus,
            ];
        }

        // --- Agenda terdekat ---
        $agenda = Kegiatan::where('tanggal_mulai', '>=', $hariIni->toDateString())
            ->orderBy('tanggal_mulai')
            ->limit(3)
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'judul' => $k->judul,
                'jenis' => $k->jenis,
                'jam_mulai' => $k->jam_mulai ? substr($k->jam_mulai, 0, 5) : null,
                'jam_selesai' => $k->jam_selesai ? substr($k->jam_selesai, 0, 5) : null,
                'lokasi' => $k->lokasi,
                'tanggal_mulai' => $k->tanggal_mulai->format('Y-m-d'),
            ]);

        return Inertia::render('Guru/KelasSaya', [
            'judul' => 'Kelas saya',
            'guru' => $request->user()->nama,
            'kelas' => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tahun_ajaran' => $kelas->tahun_ajaran,
            ],
            'hariIni' => $hariIni->format('Y-m-d'),
            'absensi' => [
                'status' => $statusAbsensi,   // belum | sebagian | sudah
                'terisi' => $terisi,
                'total' => $murid->count(),
                'hitung' => $hitung,
            ],
            'kehadiranPekan' => $kehadiran,
            'grafik' => $grafik,
            'nilaiTerbaru' => $nilaiTerbaru,
            'jumlahPerluPerhatian' => $daftarMurid->filter(fn ($m) => count($m['perhatian']) > 0)->count(),
            'murid' => $daftarMurid,
            'agenda' => $agenda,
        ]);
    }
}
