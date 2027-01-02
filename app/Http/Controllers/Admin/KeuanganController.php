<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanTransaksiRequest;
use App\Models\KategoriTransaksi;
use App\Models\TransaksiKeuangan;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KeuanganController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        $jenis = $this->teks($request, 'jenis');
        $jenis = in_array($jenis, ['pemasukan', 'pengeluaran'], true) ? $jenis : '';
        $kategori = ctype_digit($this->teks($request, 'kategori')) ? (int) $this->teks($request, 'kategori') : null;
        $q = $this->teks($request, 'q');

        // --- Ringkasan & saldo per periode ---
        $selama = $this->jumlahkan($dari, $sampai);
        $sebelum = $dari ? $this->jumlahkan(null, $dari->copy()->subDay()) : ['pemasukan' => 0.0, 'pengeluaran' => 0.0];
        $semua = $this->jumlahkan(null, null);

        $saldoAwal = $sebelum['pemasukan'] - $sebelum['pengeluaran'];

        // --- Rincian per kategori pada periode ---
        $rincian = TransaksiKeuangan::query()
            ->join('kategori_transaksi as k', 'k.id', '=', 'transaksi_keuangan.kategori_id')
            ->when($dari, fn ($x) => $x->where('transaksi_keuangan.tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('transaksi_keuangan.tanggal', '<=', $sampai->toDateString()))
            ->selectRaw('k.id as id, k.nama_kategori as nama, k.jenis as jenis, SUM(transaksi_keuangan.nominal) as total, COUNT(*) as jumlah')
            ->groupBy('k.id', 'k.nama_kategori', 'k.jenis')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama, 'jenis' => $r->jenis, 'total' => (float) $r->total, 'jumlah' => (int) $r->jumlah]);

        // --- Riwayat transaksi (dengan saringan) ---
        $transaksi = TransaksiKeuangan::query()
            ->with(['kategori:id,nama_kategori,jenis', 'user:id,nama'])
            ->when($dari, fn ($x) => $x->where('tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('tanggal', '<=', $sampai->toDateString()))
            ->when($jenis !== '', fn ($x) => $x->whereHas('kategori', fn ($y) => $y->where('jenis', $jenis)))
            ->when($kategori, fn ($x) => $x->where('kategori_id', $kategori))
            ->when($q !== '', function ($x) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $x->where(fn ($y) => $y
                    ->where('keterangan', 'like', $like)
                    ->orWhereHas('kategori', fn ($z) => $z->where('nama_kategori', 'like', $like)));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($t) => [
                'id' => $t->id,
                'tanggal' => $t->tanggal->format('Y-m-d'),
                'kategori' => $t->kategori->nama_kategori,
                'jenis' => $t->kategori->jenis,
                'nominal' => (float) $t->nominal,
                'keterangan' => $t->keterangan,
                'pencatat' => $t->user->nama,
            ]);

        return Inertia::render('Admin/Keuangan/Index', [
            'judul' => 'Keuangan',
            'periode' => Periode::untukVue($periode),
            'ringkasan' => [
                'saldo_awal' => $saldoAwal,
                'pemasukan' => $selama['pemasukan'],
                'pengeluaran' => $selama['pengeluaran'],
                'saldo_akhir' => $saldoAwal + $selama['pemasukan'] - $selama['pengeluaran'],
                'saldo_kas' => $semua['pemasukan'] - $semua['pengeluaran'],
            ],
            'perKategori' => [
                'pemasukan' => $rincian->where('jenis', 'pemasukan')->values(),
                'pengeluaran' => $rincian->where('jenis', 'pengeluaran')->values(),
            ],
            'transaksi' => $transaksi,
            'filter' => ['jenis' => $jenis, 'kategori' => $kategori ? (string) $kategori : '', 'q' => $q],
            'daftarKategori' => KategoriTransaksi::orderBy('jenis')->orderBy('nama_kategori')->get(['id', 'nama_kategori', 'jenis']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Keuangan/Form', [
            'judul' => 'Catat transaksi',
            'transaksi' => null,
            'daftarKategori' => $this->daftarKategori(),
            'hariIni' => now()->format('Y-m-d'),
        ]);
    }

    public function store(SimpanTransaksiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        TransaksiKeuangan::create([
            'tanggal' => $data['tanggal'],
            'kategori_id' => $data['kategori_id'],
            'nominal' => $data['nominal'],
            'keterangan' => $data['keterangan'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return redirect($this->halamanBulan($data['tanggal']))->with('sukses', 'Transaksi berhasil dicatat.');
    }

    public function edit(TransaksiKeuangan $transaksi): Response
    {
        $transaksi->load('kategori:id,jenis');

        return Inertia::render('Admin/Keuangan/Form', [
            'judul' => 'Ubah transaksi',
            'transaksi' => [
                'id' => $transaksi->id,
                'tanggal' => $transaksi->tanggal->format('Y-m-d'),
                'kategori_id' => $transaksi->kategori_id,
                'jenis' => $transaksi->kategori->jenis,
                'nominal' => (int) $transaksi->nominal,
                'keterangan' => $transaksi->keterangan,
            ],
            'daftarKategori' => $this->daftarKategori(),
            'hariIni' => now()->format('Y-m-d'),
        ]);
    }

    public function update(SimpanTransaksiRequest $request, TransaksiKeuangan $transaksi): RedirectResponse
    {
        $data = $request->validated();

        $transaksi->update([
            'tanggal' => $data['tanggal'],
            'kategori_id' => $data['kategori_id'],
            'nominal' => $data['nominal'],
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return redirect($this->halamanBulan($data['tanggal']))->with('sukses', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(TransaksiKeuangan $transaksi): RedirectResponse
    {
        $transaksi->delete();

        return back()->with('sukses', 'Transaksi berhasil dihapus.');
    }

    // ---------- bantu ----------

    /** Jumlah pemasukan dan pengeluaran pada rentang tanggal (batas null = tanpa batas). */
    private function jumlahkan(?Carbon $dari, ?Carbon $sampai): array
    {
        $hasil = TransaksiKeuangan::query()
            ->join('kategori_transaksi as k', 'k.id', '=', 'transaksi_keuangan.kategori_id')
            ->when($dari, fn ($x) => $x->where('transaksi_keuangan.tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('transaksi_keuangan.tanggal', '<=', $sampai->toDateString()))
            ->selectRaw('k.jenis as jenis, SUM(transaksi_keuangan.nominal) as total')
            ->groupBy('k.jenis')
            ->pluck('total', 'jenis');

        return [
            'pemasukan' => (float) ($hasil['pemasukan'] ?? 0),
            'pengeluaran' => (float) ($hasil['pengeluaran'] ?? 0),
        ];
    }

    private function daftarKategori()
    {
        return KategoriTransaksi::orderBy('nama_kategori')->get(['id', 'nama_kategori', 'jenis']);
    }

    /** Setelah menyimpan, tampilkan bulan transaksi itu agar langsung terlihat di riwayat. */
    private function halamanBulan(string $tanggal): string
    {
        $tgl = Carbon::createFromFormat('!Y-m-d', $tanggal);

        if ($tgl->isSameMonth(Carbon::today())) {
            return '/admin/keuangan';
        }

        return '/admin/keuangan?' . http_build_query([
            'periode' => 'kustom',
            'dari' => $tgl->copy()->startOfMonth()->format('Y-m-d'),
            'sampai' => $tgl->copy()->endOfMonth()->format('Y-m-d'),
        ]);
    }

    private function teks(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci, '');

        return is_string($nilai) ? trim($nilai) : '';
    }
}
