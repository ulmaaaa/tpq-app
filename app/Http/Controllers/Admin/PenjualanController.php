<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPenjualanRequest;
use App\Models\DetailPenjualan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Support\HitungPenjualan;
use App\Support\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PenjualanController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        $q = $request->query('q', '');
        $q = is_string($q) ? trim($q) : '';

        $dalamPeriode = fn ($query, string $kolom) => $query
            ->when($dari, fn ($x) => $x->where($kolom, '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where($kolom, '<=', $sampai->toDateString()));

        // --- Ringkasan ---
        $ringkas = $dalamPeriode(Penjualan::query(), 'tanggal')
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as total')
            ->first();

        $barangTerjual = $dalamPeriode(
            DetailPenjualan::query()->join('penjualan as p', 'p.id', '=', 'detail_penjualan.penjualan_id'),
            'p.tanggal',
        )->sum('detail_penjualan.jumlah');

        // --- Rincian per produk (terlaris di atas) ---
        $perProduk = $dalamPeriode(
            DetailPenjualan::query()
                ->join('penjualan as p', 'p.id', '=', 'detail_penjualan.penjualan_id')
                ->join('produk as pr', 'pr.id', '=', 'detail_penjualan.produk_id'),
            'p.tanggal',
        )
            ->selectRaw('pr.id as id, pr.nama_produk as nama, SUM(detail_penjualan.jumlah) as jumlah, SUM(detail_penjualan.subtotal) as total')
            ->groupBy('pr.id', 'pr.nama_produk')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama, 'jumlah' => (int) $r->jumlah, 'total' => (float) $r->total]);

        // --- Riwayat ---
        $riwayat = $dalamPeriode(Penjualan::query()->with(['detail.produk:id,nama_produk', 'user:id,nama']), 'tanggal')
            ->when($q !== '', function ($x) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $x->where(fn ($y) => $y
                    ->where('nama_pembeli', 'like', $like)
                    ->orWhereHas('detail.produk', fn ($z) => $z->where('nama_produk', 'like', $like)));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($p) => [
                'id' => $p->id,
                'tanggal' => $p->tanggal->format('Y-m-d'),
                'nama_pembeli' => $p->nama_pembeli,
                'barang' => $p->detail->map(fn ($d) => "{$d->produk->nama_produk} ×{$d->jumlah}")->implode(', '),
                'total' => (float) $p->total,
            ]);

        return Inertia::render('Admin/Penjualan/Index', [
            'judul' => 'Penjualan',
            'periode' => Periode::untukVue($periode),
            'ringkasan' => [
                'total' => (float) $ringkas->total,
                'jumlah_transaksi' => (int) $ringkas->jumlah,
                'barang_terjual' => (int) $barangTerjual,
            ],
            'perProduk' => $perProduk,
            'riwayat' => $riwayat,
            'filter' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Penjualan/Form', [
            'judul' => 'Catat penjualan',
            'hariIni' => now()->format('Y-m-d'),
            'produk' => Produk::orderBy('nama_produk')->get(['id', 'nama_produk', 'harga', 'stok'])
                ->map(fn ($p) => ['id' => $p->id, 'nama_produk' => $p->nama_produk, 'harga' => (int) round((float) $p->harga), 'stok' => $p->stok]),
        ]);
    }

    /** Simpan penjualan + kurangi stok dalam SATU transaksi database: gagal sebagian = batal seluruhnya. */
    public function store(SimpanPenjualanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $penjualan = DB::transaction(function () use ($data, $request) {
            // Kunci baris produk agar dua penjualan bersamaan tidak membuat stok minus.
            $produk = Produk::whereIn('id', collect($data['items'])->pluck('produk_id'))
                ->lockForUpdate()
                ->get()
                ->mapWithKeys(fn ($p) => [$p->id => [
                    'nama_produk' => $p->nama_produk,
                    'harga' => (int) round((float) $p->harga),
                    'stok' => (int) $p->stok,
                ]])
                ->all();

            $hasil = HitungPenjualan::hitung($data['items'], $produk);

            if ($hasil['galat']) {
                throw ValidationException::withMessages($hasil['galat']);
            }

            $penjualan = Penjualan::create([
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => $data['nama_pembeli'] ?? null,
                'total' => $hasil['total'],
                'user_id' => $request->user()->id,
            ]);

            foreach ($hasil['baris'] as $baris) {
                $penjualan->detail()->create($baris);
                Produk::where('id', $baris['produk_id'])->decrement('stok', $baris['jumlah']);
            }

            return $penjualan;
        });

        return redirect("/admin/penjualan/{$penjualan->id}")->with('sukses', 'Penjualan berhasil dicatat dan stok telah diperbarui.');
    }

    public function show(Penjualan $penjualan): Response
    {
        $penjualan->load(['detail.produk:id,nama_produk', 'user:id,nama']);

        return Inertia::render('Admin/Penjualan/Show', [
            'judul' => 'Detail penjualan',
            'penjualan' => [
                'id' => $penjualan->id,
                'tanggal' => $penjualan->tanggal->format('Y-m-d'),
                'nama_pembeli' => $penjualan->nama_pembeli,
                'total' => (float) $penjualan->total,
                'pencatat' => $penjualan->user->nama,
                'items' => $penjualan->detail->map(fn ($d) => [
                    'id' => $d->id,
                    'nama' => $d->produk->nama_produk,
                    'jumlah' => $d->jumlah,
                    'harga_satuan' => (float) $d->harga_satuan,
                    'subtotal' => (float) $d->subtotal,
                ])->values(),
            ],
        ]);
    }

    /** Batalkan penjualan: stok barang dikembalikan, lalu data penjualan dihapus. */
    public function destroy(Penjualan $penjualan): RedirectResponse
    {
        DB::transaction(function () use ($penjualan) {
            foreach ($penjualan->detail as $d) {
                Produk::where('id', $d->produk_id)->increment('stok', $d->jumlah);
            }

            $penjualan->delete(); // detail_penjualan ikut terhapus (ON DELETE CASCADE)
        });

        return redirect('/admin/penjualan')->with('sukses', 'Penjualan dibatalkan dan stok barang berhasil dikembalikan.');
    }
}
