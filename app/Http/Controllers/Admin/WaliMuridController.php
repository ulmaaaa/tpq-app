<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanWaliRequest;
use App\Models\WaliMurid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WaliMuridController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $wali = WaliMurid::query()
            ->with('murid:id,nama,wali_murid_id')
            ->withCount('murid')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->where(fn ($w) => $w
                    ->where('nama', 'like', $like)
                    ->orWhere('no_wa', 'like', $like)
                    ->orWhereHas('murid', fn ($x) => $x->where('nama', 'like', $like)));
            })
            ->orderBy('nama')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($w) => [
                'id' => $w->id,
                'nama' => $w->nama,
                'hubungan' => $w->hubungan,
                'no_wa' => $w->no_wa,
                'pekerjaan' => $w->pekerjaan,
                'jumlah_anak' => $w->murid_count,
                'anak' => $w->murid->pluck('nama')->values(),
            ]);

        return Inertia::render('Admin/Wali/Index', [
            'judul' => 'Data wali murid',
            'wali' => $wali,
            'filter' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Wali/Form', ['judul' => 'Tambah wali murid', 'wali' => null, 'anak' => []]);
    }

    public function store(SimpanWaliRequest $request): RedirectResponse
    {
        $wali = WaliMurid::create($request->validated());

        return redirect('/admin/wali-murid')->with('sukses', "Wali {$wali->nama} berhasil ditambahkan.");
    }

    /** Detail (profil) wali: hanya baca. Pengubahan lewat tombol "Ubah data". */
    public function show(WaliMurid $wali): Response
    {
        return Inertia::render('Admin/Wali/Show', [
            'judul' => 'Detail wali murid',
            'wali' => [
                'id' => $wali->id,
                'nama' => $wali->nama,
                'hubungan' => $wali->hubungan,
                'no_wa' => $wali->no_wa,
                'alamat' => $wali->alamat,
                'pekerjaan' => $wali->pekerjaan,
            ],
            'anak' => $wali->murid()
                ->with('kelas:id,nama_kelas')
                ->orderBy('nama')
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'nama' => $m->nama,
                    'nis' => $m->nis,
                    'status' => $m->status,
                    'kelas' => $m->kelas?->nama_kelas,
                ]),
        ]);
    }

    public function edit(WaliMurid $wali): Response
    {
        return Inertia::render('Admin/Wali/Form', [
            'judul' => 'Ubah data wali murid',
            'wali' => [
                'id' => $wali->id,
                'nama' => $wali->nama,
                'hubungan' => $wali->hubungan,
                'no_wa' => $wali->no_wa,
                'alamat' => $wali->alamat,
                'pekerjaan' => $wali->pekerjaan,
            ],
            'anak' => $wali->murid()->orderBy('nama')->get(['id', 'nama', 'nis']),
        ]);
    }

    public function update(SimpanWaliRequest $request, WaliMurid $wali): RedirectResponse
    {
        $wali->update($request->validated());

        return redirect("/admin/wali-murid/{$wali->id}")->with('sukses', "Data wali {$wali->nama} berhasil diperbarui.");
    }

    public function destroy(WaliMurid $wali): RedirectResponse
    {
        $jumlah = $wali->murid()->count();

        if ($jumlah > 0) {
            return back()->with('galat', "{$wali->nama} masih terhubung dengan {$jumlah} murid. Ubah wali murid tersebut ke wali lain terlebih dahulu, baru wali ini bisa dihapus.");
        }

        if ($wali->pengumuman()->exists()) {
            return back()->with('galat', "{$wali->nama} sudah tercatat menerima pengumuman, jadi tidak bisa dihapus.");
        }

        $nama = $wali->nama;
        $wali->delete();

        return back()->with('sukses', "Wali {$nama} berhasil dihapus.");
    }
}
