<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanProdukRequest;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProdukController extends Controller
{
    /** Stok sebanyak ini atau kurang ditandai "Menipis". */
    private const BATAS_MENIPIS = 5;

    public function index(): Response
    {
        return Inertia::render('Admin/Penjualan/Produk', [
            'judul' => 'Produk dan stok',
            'batasMenipis' => self::BATAS_MENIPIS,
            'produk' => Produk::withCount('detailPenjualan')
                ->orderBy('nama_produk')
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'nama_produk' => $p->nama_produk,
                    'harga' => (int) round((float) $p->harga),
                    'stok' => $p->stok,
                    'pernah_terjual' => $p->detail_penjualan_count > 0,
                ]),
        ]);
    }

    public function store(SimpanProdukRequest $request): RedirectResponse
    {
        $produk = Produk::create($request->validated());

        return back()->with('sukses', "Produk {$produk->nama_produk} berhasil ditambahkan.");
    }

    public function update(SimpanProdukRequest $request, Produk $produk): RedirectResponse
    {
        $produk->update($request->validated());

        return back()->with('sukses', "Produk {$produk->nama_produk} berhasil diperbarui.");
    }

    public function destroy(Produk $produk): RedirectResponse
    {
        if ($produk->detailPenjualan()->exists()) {
            return back()->with('galat', "{$produk->nama_produk} sudah pernah terjual, jadi tidak bisa dihapus agar riwayat penjualan tetap utuh. Atur stoknya menjadi 0 bila tidak dijual lagi.");
        }

        $nama = $produk->nama_produk;
        $produk->delete();

        return back()->with('sukses', "Produk {$nama} berhasil dihapus.");
    }
}
