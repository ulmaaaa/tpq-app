<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanMuridRequest;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\WaliMurid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MuridController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $kelas = (string) $request->query('kelas', '');
        $status = (string) $request->query('status', '');

        $murid = Murid::query()
            ->with(['kelas:id,nama_kelas', 'wali:id,nama,no_wa'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->where(fn ($w) => $w
                    ->where('nama', 'like', $like)
                    ->orWhere('nis', 'like', $like)
                    ->orWhereHas('wali', fn ($x) => $x->where('nama', 'like', $like)));
            })
            ->when($kelas === 'tanpa', fn ($query) => $query->whereNull('kelas_id'))
            ->when(ctype_digit($kelas), fn ($query) => $query->where('kelas_id', (int) $kelas))
            ->when(in_array($status, ['aktif', 'nonaktif', 'lulus'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('nama')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($m) => [
                'id' => $m->id,
                'nis' => $m->nis,
                'nama' => $m->nama,
                'jenis_kelamin' => $m->jenis_kelamin,
                'status' => $m->status,
                'kelas' => $m->kelas?->nama_kelas,
                'wali' => $m->wali->nama,
                'no_wa' => $m->wali->no_wa,
            ]);

        return Inertia::render('Admin/Murid/Index', [
            'judul' => 'Data murid',
            'murid' => $murid,
            'filter' => ['q' => $q, 'kelas' => $kelas, 'status' => $status],
            'daftarKelas' => Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Murid/Form', $this->propsForm(null, 'Tambah murid'));
    }

    public function store(SimpanMuridRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            Murid::create($this->atribut($data, $this->idWali($data)));
        });

        return redirect('/admin/murid')->with('sukses', "Murid {$data['nama']} berhasil ditambahkan.");
    }

    /** Detail (profil) murid: hanya baca. Pengubahan lewat tombol "Ubah data". */
    public function show(Murid $murid): Response
    {
        $murid->load(['kelas.guru:id,nama', 'wali']);

        $hari = 30;
        $hitung = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];

        $rekap = $murid->absensi()
            ->where('tanggal', '>=', now()->subDays($hari)->toDateString())
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        foreach ($rekap as $status => $jumlah) {
            $hitung[$status] = (int) $jumlah;
        }

        $nilaiTerbaru = $murid->nilai()
            ->with('materi:id,nama_materi')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'materi' => $n->materi->nama_materi,
                'jenis' => $n->jenis_penilaian,
                'nilai' => (float) $n->nilai,
                'lulus' => $n->isLulus(),
                'tanggal' => $n->tanggal->format('Y-m-d'),
                'catatan' => $n->catatan,
            ]);

        return Inertia::render('Admin/Murid/Show', [
            'judul' => 'Detail murid',
            'murid' => [
                'id' => $murid->id,
                'nis' => $murid->nis,
                'nama' => $murid->nama,
                'jenis_kelamin' => $murid->jenis_kelamin,
                'tempat_lahir' => $murid->tempat_lahir,
                'tanggal_lahir' => $murid->tanggal_lahir?->format('Y-m-d'),
                'alamat' => $murid->alamat,
                'tanggal_masuk' => $murid->tanggal_masuk->format('Y-m-d'),
                'status' => $murid->status,
                'kelas' => $murid->kelas ? [
                    'nama_kelas' => $murid->kelas->nama_kelas,
                    'tahun_ajaran' => $murid->kelas->tahun_ajaran,
                    'guru' => $murid->kelas->guru?->nama,
                ] : null,
                'wali' => [
                    'nama' => $murid->wali->nama,
                    'hubungan' => $murid->wali->hubungan,
                    'no_wa' => $murid->wali->no_wa,
                    'pekerjaan' => $murid->wali->pekerjaan,
                    'alamat' => $murid->wali->alamat,
                    'anak_lain' => $this->anakLain($murid),
                ],
            ],
            'kehadiran' => ['hari' => $hari, 'hitung' => $hitung, 'total' => array_sum($hitung)],
            'nilaiTerbaru' => $nilaiTerbaru,
        ]);
    }

    public function edit(Murid $murid): Response
    {
        return Inertia::render('Admin/Murid/Form', $this->propsForm($murid, 'Ubah data murid'));
    }

    public function update(SimpanMuridRequest $request, Murid $murid): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $murid) {
            $murid->update($this->atribut($data, $this->idWali($data, $murid)));
        });

        return redirect("/admin/murid/{$murid->id}")->with('sukses', "Data murid {$data['nama']} berhasil diperbarui.");
    }

    public function destroy(Murid $murid): RedirectResponse
    {
        // Data induk tidak dihapus bila sudah punya riwayat (foreign key RESTRICT): cukup dinonaktifkan.
        if ($murid->absensi()->exists() || $murid->nilai()->exists()) {
            return back()->with('galat', "{$murid->nama} sudah punya data absensi atau nilai, jadi tidak bisa dihapus. Ubah statusnya menjadi Nonaktif atau Lulus.");
        }

        $nama = $murid->nama;
        $murid->delete();

        return back()->with('sukses', "Murid {$nama} berhasil dihapus.");
    }

    // ---------- bantu ----------

    private function propsForm(?Murid $murid, string $judul): array
    {
        return [
            'judul' => $judul,
            'murid' => $murid ? [
                'id' => $murid->id,
                'nis' => $murid->nis,
                'nama' => $murid->nama,
                'jenis_kelamin' => $murid->jenis_kelamin,
                'tempat_lahir' => $murid->tempat_lahir,
                'tanggal_lahir' => $murid->tanggal_lahir?->format('Y-m-d'),
                'alamat' => $murid->alamat,
                'tanggal_masuk' => $murid->tanggal_masuk->format('Y-m-d'),
                'status' => $murid->status,
                'wali_murid_id' => $murid->wali_murid_id,
                'kelas_id' => $murid->kelas_id,
            ] : null,
            'wali' => $murid ? [
                'id' => $murid->wali->id,
                'nama' => $murid->wali->nama,
                'hubungan' => $murid->wali->hubungan,
                'no_wa' => $murid->wali->no_wa,
                'alamat' => $murid->wali->alamat,
                'pekerjaan' => $murid->wali->pekerjaan,
            ] : null,
            'anakLain' => $murid ? $this->anakLain($murid) : [],
            'daftarKelas' => Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas']),
            'daftarWali' => WaliMurid::orderBy('nama')->get(['id', 'nama', 'hubungan', 'no_wa']),
            'nisSaran' => $murid ? null : $this->nisSaran(),
            'hariIni' => now()->format('Y-m-d'),
        ];
    }

    /** Nama saudara (murid lain dengan wali yang sama). */
    private function anakLain(Murid $murid): array
    {
        return $murid->wali->murid()
            ->where('id', '!=', $murid->id)
            ->orderBy('nama')
            ->pluck('nama')
            ->all();
    }

    /** Saran NIS berikutnya: tahun sekarang + nomor urut terbesar + 1 (pola data contoh: 2024001). Bisa diubah admin. */
    private function nisSaran(): string
    {
        $urutan = Murid::pluck('nis')
            ->filter(fn ($nis) => preg_match('/^\d{7}$/', $nis))
            ->map(fn ($nis) => (int) substr($nis, 4))
            ->max() ?? 0;

        return now()->format('Y') . str_pad((string) ($urutan + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Id wali sesuai pilihan admin:
     *  - baru  : buat wali baru
     *  - ubah  : perbarui data wali murid ini yang sekarang (berlaku juga untuk saudaranya)
     *  - pilih : pakai wali yang sudah ada
     */
    private function idWali(array $data, ?Murid $murid = null): int
    {
        if ($data['wali_mode'] === 'baru') {
            return WaliMurid::create($data['wali'])->id;
        }

        if ($data['wali_mode'] === 'ubah' && $murid) {
            $murid->wali->update($data['wali']);

            return $murid->wali->id;
        }

        return (int) $data['wali_murid_id'];
    }

    private function atribut(array $data, int $idWali): array
    {
        return [
            'nis' => $data['nis'],
            'nama' => $data['nama'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'tanggal_masuk' => $data['tanggal_masuk'],
            'status' => $data['status'],
            'wali_murid_id' => $idWali,
            'kelas_id' => $data['kelas_id'] ?? null,
        ];
    }
}
