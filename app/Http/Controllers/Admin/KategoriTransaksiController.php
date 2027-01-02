<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKategoriRequest;
use App\Models\KategoriTransaksi;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class KategoriTransaksiController extends Controller
{
    public function index(): Response
    {
        $semua = KategoriTransaksi::withCount('transaksi')
            ->orderBy('nama_kategori')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'nama_kategori' => $k->nama_kategori,
                'jenis' => $k->jenis,
                'jumlah_transaksi' => $k->transaksi_count,
            ]);

        return Inertia::render('Admin/Keuangan/Kategori', [
            'judul' => 'Kategori transaksi',
            'pemasukan' => $semua->where('jenis', 'pemasukan')->values(),
            'pengeluaran' => $semua->where('jenis', 'pengeluaran')->values(),
        ]);
    }

    public function store(SimpanKategoriRequest $request): RedirectResponse
    {
        $kategori = KategoriTransaksi::create($request->validated());

        return back()->with('sukses', "Kategori {$kategori->nama_kategori} berhasil ditambahkan.");
    }

    public function update(SimpanKategoriRequest $request, KategoriTransaksi $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return back()->with('sukses', "Kategori {$kategori->nama_kategori} berhasil diperbarui.");
    }

    public function destroy(KategoriTransaksi $kategori): RedirectResponse
    {
        $jumlah = $kategori->transaksi()->count();

        if ($jumlah > 0) {
            return back()->with('galat', "Kategori {$kategori->nama_kategori} sudah dipakai {$jumlah} transaksi, jadi tidak bisa dihapus. Ubah namanya saja bila perlu.");
        }

        $nama = $kategori->nama_kategori;
        $kategori->delete();

        return back()->with('sukses', "Kategori {$nama} berhasil dihapus.");
    }
}
