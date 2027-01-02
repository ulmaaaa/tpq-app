<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKelasRequest;
use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(): Response
    {
        $kelas = Kelas::query()
            ->with('guru:id,nama')
            ->withCount(['murid as murid_aktif' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('nama_kelas')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'tahun_ajaran' => $k->tahun_ajaran,
                'guru' => $k->guru?->nama,
                'murid_aktif' => $k->murid_aktif,
            ]);

        return Inertia::render('Admin/Kelas/Index', ['judul' => 'Data kelas', 'kelas' => $kelas]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kelas/Form', $this->propsForm(null, 'Tambah kelas'));
    }

    public function store(SimpanKelasRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Kelas::create([
            'nama_kelas' => $data['nama_kelas'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'guru_id' => $data['guru_id'] ?? null,
        ]);

        return redirect('/admin/guru/kelas')->with('sukses', "Kelas {$data['nama_kelas']} berhasil ditambahkan.");
    }

    /** Detail kelas: hanya baca. */
    public function show(Kelas $kelas): Response
    {
        $kelas->load('guru:id,nama');

        $murid = $kelas->murid()->orderBy('nama')->get(['id', 'nama', 'nis', 'status']);

        return Inertia::render('Admin/Kelas/Show', [
            'judul' => 'Detail kelas',
            'kelas' => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tahun_ajaran' => $kelas->tahun_ajaran,
                'guru' => $kelas->guru ? ['id' => $kelas->guru->id, 'nama' => $kelas->guru->nama] : null,
            ],
            'murid' => $murid,
            'jumlahAktif' => $murid->where('status', 'aktif')->count(),
        ]);
    }

    public function edit(Kelas $kelas): Response
    {
        return Inertia::render('Admin/Kelas/Form', $this->propsForm($kelas, 'Ubah data kelas'));
    }

    public function update(SimpanKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validated();

        $kelas->update([
            'nama_kelas' => $data['nama_kelas'],
            'tahun_ajaran' => $data['tahun_ajaran'],
            'guru_id' => $data['guru_id'] ?? null,
        ]);

        return redirect("/admin/guru/kelas/{$kelas->id}")->with('sukses', "Data kelas {$data['nama_kelas']} berhasil diperbarui.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        $jumlahMurid = $kelas->murid()->count();

        if ($jumlahMurid > 0) {
            return back()->with('galat', "Kelas {$kelas->nama_kelas} masih berisi {$jumlahMurid} murid. Pindahkan murid tersebut ke kelas lain terlebih dahulu.");
        }

        if ($kelas->absensi()->exists() || $kelas->pengumuman()->exists()) {
            return back()->with('galat', "Kelas {$kelas->nama_kelas} sudah punya data absensi atau pengumuman, jadi tidak bisa dihapus.");
        }

        $nama = $kelas->nama_kelas;
        $kelas->delete();

        return back()->with('sukses', "Kelas {$nama} berhasil dihapus.");
    }

    // ---------- bantu ----------

    private function propsForm(?Kelas $kelas, string $judul): array
    {
        // Guru yang sudah mengampu kelas lain ditandai agar tidak dipilih (satu guru, satu kelas).
        $sibuk = Kelas::whereNotNull('guru_id')
            ->when($kelas, fn ($q) => $q->where('id', '!=', $kelas->id))
            ->pluck('nama_kelas', 'guru_id');

        return [
            'judul' => $judul,
            'kelas' => $kelas ? [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tahun_ajaran' => $kelas->tahun_ajaran,
                'guru_id' => $kelas->guru_id,
            ] : null,
            'tahunBawaan' => $this->tahunAjaranBawaan(),
            'daftarGuru' => Guru::where('status', 'aktif')->orderBy('nama')->get(['id', 'nama'])
                ->map(fn ($g) => ['id' => $g->id, 'nama' => $g->nama, 'kelas_lain' => $sibuk->get($g->id)])
                ->values(),
        ];
    }

    /** Tahun ajaran baru dimulai Juli: Juli 2026 sampai Juni 2027 = 2026/2027. */
    private function tahunAjaranBawaan(): string
    {
        $sekarang = now();
        $mulai = $sekarang->month >= 7 ? $sekarang->year : $sekarang->year - 1;

        return $mulai . '/' . ($mulai + 1);
    }
}
