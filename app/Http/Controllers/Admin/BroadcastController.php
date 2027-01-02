<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPengumumanRequest;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\WaliMurid;
use App\Support\SasaranBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BroadcastController extends Controller
{
    private const PER_HALAMAN = 15;

    /** Riwayat broadcast. */
    public function index(): Response
    {
        $daftar = Pengumuman::query()
            ->with('kelas:id,nama_kelas')
            ->withCount('wali as terkirim')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->through(fn ($p) => [
                'id' => $p->id,
                'judul' => $p->judul,
                'sasaran' => $p->kelas?->nama_kelas ?? 'Semua wali',
                'status' => $p->status,
                'dibuat' => $p->created_at->format('Y-m-d'),
                'terkirim' => $p->terkirim,
                'total' => SasaranBroadcast::jumlah($p->kelas_id),
            ]);

        return Inertia::render('Admin/Broadcast/Index', ['judul' => 'Broadcast', 'pengumuman' => $daftar]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Broadcast/Form', $this->propsForm(null, 'Buat broadcast'));
    }

    public function store(SimpanPengumumanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $kelasId = $this->kelasTujuan($data);

        $pengumuman = Pengumuman::create([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kelas_id' => $kelasId,
            'status' => 'draft',
            'user_id' => $request->user()->id,
        ]);

        return $this->setelahSimpan($pengumuman, $request->boolean('lanjut'), 'Broadcast disimpan sebagai draf.');
    }

    /** Detail + daftar kirim: satu baris per wali. */
    public function show(Pengumuman $pengumuman): Response
    {
        $pengumuman->load('kelas:id,nama_kelas');

        $murid = SasaranBroadcast::murid($pengumuman->kelas_id)->orderBy('nama')->get(['id', 'nama', 'wali_murid_id']);
        $anakPerWali = $murid->groupBy('wali_murid_id');

        $waktuKirim = DB::table('pengumuman_wali')
            ->where('pengumuman_id', $pengumuman->id)
            ->pluck('dikirim_pada', 'wali_murid_id');

        $wali = WaliMurid::whereIn('id', $anakPerWali->keys())
            ->orderBy('nama')
            ->get(['id', 'nama', 'hubungan', 'no_wa'])
            ->map(fn ($w) => [
                'id' => $w->id,
                'nama' => $w->nama,
                'hubungan' => $w->hubungan,
                'no_wa' => $w->no_wa,
                'anak' => $anakPerWali[$w->id]->pluck('nama')->values(),
                'dikirim_pada' => isset($waktuKirim[$w->id]) ? substr((string) $waktuKirim[$w->id], 0, 16) : null,
            ])
            ->values();

        return Inertia::render('Admin/Broadcast/Show', [
            'judul' => 'Daftar kirim',
            'namaTpq' => config('tpq.nama'),
            'pengumuman' => [
                'id' => $pengumuman->id,
                'judul' => $pengumuman->judul,
                'isi' => $pengumuman->isi,
                'sasaran' => $pengumuman->kelas?->nama_kelas ?? 'Semua wali',
                'status' => $pengumuman->status,
                'dikirim_pada' => $pengumuman->dikirim_pada?->format('Y-m-d H:i'),
                'bisa_diubah' => ! $this->terkunci($pengumuman),
            ],
            'wali' => $wali,
        ]);
    }

    public function edit(Pengumuman $pengumuman): Response|RedirectResponse
    {
        if ($this->terkunci($pengumuman)) {
            return $this->tolakUbah($pengumuman);
        }

        return Inertia::render('Admin/Broadcast/Form', $this->propsForm($pengumuman, 'Ubah broadcast'));
    }

    public function update(SimpanPengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        if ($this->terkunci($pengumuman)) {
            return $this->tolakUbah($pengumuman);
        }

        $data = $request->validated();

        $pengumuman->update([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kelas_id' => $this->kelasTujuan($data),
        ]);

        return $this->setelahSimpan($pengumuman, $request->boolean('lanjut'), 'Perubahan draf disimpan.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        if ($pengumuman->status === 'terkirim') {
            return back()->with('galat', 'Broadcast yang sudah selesai disimpan sebagai arsip, jadi tidak bisa dihapus.');
        }

        $judul = $pengumuman->judul;
        $pengumuman->delete(); // catatan per wali ikut terhapus (ON DELETE CASCADE)

        return redirect('/admin/broadcast')->with('sukses', "Draf \"{$judul}\" berhasil dihapus.");
    }

    /**
     * Catat bahwa tautan WhatsApp untuk satu wali sudah dibuka (dipanggil saat tombol
     * "Kirim via WhatsApp" ditekan). Aplikasi tidak bisa memastikan pesan benar-benar terkirim.
     */
    public function kirim(Pengumuman $pengumuman, WaliMurid $wali): RedirectResponse
    {
        abort_unless(
            SasaranBroadcast::idWali($pengumuman->kelas_id)->contains((int) $wali->id),
            403,
            'Wali ini bukan sasaran broadcast ini.',
        );

        if ($pengumuman->wali()->where('wali_murid.id', $wali->id)->exists()) {
            $pengumuman->wali()->updateExistingPivot($wali->id, ['dikirim_pada' => now()]);
        } else {
            $pengumuman->wali()->attach($wali->id, ['dikirim_pada' => now()]);
        }

        return back();
    }

    /** Selesaikan broadcast: status menjadi "terkirim". */
    public function selesai(Pengumuman $pengumuman): RedirectResponse
    {
        if ($pengumuman->status !== 'terkirim') {
            $pengumuman->update(['status' => 'terkirim', 'dikirim_pada' => now()]);
        }

        $total = SasaranBroadcast::jumlah($pengumuman->kelas_id);
        $terkirim = $pengumuman->wali()->count();

        return back()->with('sukses', "Broadcast selesai: {$terkirim} dari {$total} wali sudah dikirimi.");
    }

    // ---------- bantu ----------

    /** Pesan hanya boleh diubah selagi draf dan belum ada satu wali pun yang dikirimi. */
    private function terkunci(Pengumuman $pengumuman): bool
    {
        return $pengumuman->status !== 'draft' || $pengumuman->wali()->exists();
    }

    private function tolakUbah(Pengumuman $pengumuman): RedirectResponse
    {
        return redirect("/admin/broadcast/{$pengumuman->id}")
            ->with('galat', 'Pesan ini sudah mulai dikirim, jadi isinya tidak bisa diubah lagi. Buat broadcast baru bila perlu.');
    }

    /** kelas_id sesuai sasaran; gagal bila kelas itu tidak punya wali yang bisa dikirimi. */
    private function kelasTujuan(array $data): ?int
    {
        $kelasId = $data['sasaran'] === 'kelas' ? (int) $data['kelas_id'] : null;

        if (SasaranBroadcast::jumlah($kelasId) === 0) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Tidak ada wali yang bisa dikirimi pada sasaran ini, karena belum ada murid aktif. Pilih kelas lain atau "Semua wali".',
            ]);
        }

        return $kelasId;
    }

    private function setelahSimpan(Pengumuman $pengumuman, bool $lanjut, string $pesan): RedirectResponse
    {
        return $lanjut
            ? redirect("/admin/broadcast/{$pengumuman->id}")->with('sukses', $pesan . ' Pilih wali di bawah untuk mulai mengirim.')
            : redirect('/admin/broadcast')->with('sukses', $pesan);
    }

    private function propsForm(?Pengumuman $pengumuman, string $judul): array
    {
        return [
            'judul' => $judul,
            'namaTpq' => config('tpq.nama'),
            'pengumuman' => $pengumuman ? [
                'id' => $pengumuman->id,
                'judul' => $pengumuman->judul,
                'isi' => $pengumuman->isi,
                'sasaran' => $pengumuman->kelas_id ? 'kelas' : 'semua',
                'kelas_id' => $pengumuman->kelas_id,
            ] : null,
            'daftarKelas' => Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas']),
            'jumlahSemua' => SasaranBroadcast::jumlah(null),
        ];
    }
}
