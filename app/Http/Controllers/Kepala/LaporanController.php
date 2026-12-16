<?php

namespace App\Http\Controllers\Kepala;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\DetailPenjualan;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Penjualan;
use App\Models\TransaksiKeuangan;
use App\Support\Laporan\Rekap;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Laporan Kepala TPQ (UC-12): hanya lihat. Empat segmen: keuangan, penjualan, absensi per kelas, rekap nilai.
 * Semua segmen memakai pemilih periode yang sama (bawaan: bulan ini).
 */
class LaporanController extends Controller
{
    private const PER_HALAMAN = 10;

    public function keuangan(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        $selama = $this->jumlahkan($dari, $sampai);
        $sebelum = $dari ? $this->jumlahkan(null, $dari->copy()->subDay()) : ['pemasukan' => 0.0, 'pengeluaran' => 0.0];
        $semua = $this->jumlahkan(null, null);
        $saldoAwal = $sebelum['pemasukan'] - $sebelum['pengeluaran'];

        $rincian = TransaksiKeuangan::query()
            ->join('kategori_transaksi as k', 'k.id', '=', 'transaksi_keuangan.kategori_id')
            ->when($dari, fn ($x) => $x->where('transaksi_keuangan.tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('transaksi_keuangan.tanggal', '<=', $sampai->toDateString()))
            ->selectRaw('k.id as id, k.nama_kategori as nama, k.jenis as jenis, SUM(transaksi_keuangan.nominal) as total, COUNT(*) as jumlah')
            ->groupBy('k.id', 'k.nama_kategori', 'k.jenis')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama, 'jenis' => $r->jenis, 'total' => (float) $r->total, 'jumlah' => (int) $r->jumlah]);

        $riwayat = TransaksiKeuangan::query()
            ->with('kategori:id,nama_kategori,jenis')
            ->when($dari, fn ($x) => $x->where('tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('tanggal', '<=', $sampai->toDateString()))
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
            ]);

        return Inertia::render('Kepala/Laporan/Keuangan', [
            'judul' => 'Laporan',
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
            'transaksi' => $riwayat,
        ]);
    }

    public function penjualan(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        $dalamPeriode = fn ($query, string $kolom) => $query
            ->when($dari, fn ($x) => $x->where($kolom, '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where($kolom, '<=', $sampai->toDateString()));

        $ringkas = $dalamPeriode(Penjualan::query(), 'tanggal')
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as total')
            ->first();

        $barangTerjual = $dalamPeriode(
            DetailPenjualan::query()->join('penjualan as p', 'p.id', '=', 'detail_penjualan.penjualan_id'),
            'p.tanggal',
        )->sum('detail_penjualan.jumlah');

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

        $riwayat = $dalamPeriode(Penjualan::query()->with('detail.produk:id,nama_produk'), 'tanggal')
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

        return Inertia::render('Kepala/Laporan/Penjualan', [
            'judul' => 'Laporan',
            'periode' => Periode::untukVue($periode),
            'ringkasan' => [
                'total' => (float) $ringkas->total,
                'jumlah_transaksi' => (int) $ringkas->jumlah,
                'barang_terjual' => (int) $barangTerjual,
            ],
            'perProduk' => $perProduk,
            'riwayat' => $riwayat,
        ]);
    }

    /** Rekap absensi per kelas pada periode. */
    public function absensi(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        $dalamPeriode = fn ($query) => $query
            ->when($dari, fn ($x) => $x->where('tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('tanggal', '<=', $sampai->toDateString()));

        $kelas = Kelas::query()
            ->with('guru:id,nama')
            ->withCount(['murid as murid_aktif' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('nama_kelas')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'guru' => $k->guru?->nama,
                'murid_aktif' => (int) $k->murid_aktif,
            ])
            ->all();

        $hitung = $dalamPeriode(Absensi::query())
            ->selectRaw('kelas_id, status, COUNT(*) as jumlah')
            ->groupBy('kelas_id', 'status')
            ->get()
            ->map(fn ($r) => ['kelas_id' => $r->kelas_id, 'status' => $r->status, 'jumlah' => $r->jumlah])
            ->all();

        $hari = $dalamPeriode(Absensi::query())
            ->selectRaw('kelas_id, COUNT(DISTINCT tanggal) as hari')
            ->groupBy('kelas_id')
            ->pluck('hari', 'kelas_id')
            ->all();

        return Inertia::render('Kepala/Laporan/Absensi', [
            'judul' => 'Laporan',
            'periode' => Periode::untukVue($periode),
            'rekap' => Rekap::absensi($kelas, $hitung, $hari),
        ]);
    }

    /** Rekap nilai per kelas (kelas murid saat ini) dan per materi pada periode. */
    public function nilai(Request $request): Response
    {
        $periode = Periode::dariRequest($request);
        $dari = $periode['dari'];
        $sampai = $periode['sampai'];

        // Dasar yang SAMA untuk kedua rekap supaya totalnya selalu cocok: nilai murid yang punya kelas.
        $dasar = fn () => Nilai::query()
            ->join('murid as m', 'm.id', '=', 'nilai.murid_id')
            ->whereNotNull('m.kelas_id')
            ->when($dari, fn ($x) => $x->where('nilai.tanggal', '>=', $dari->toDateString()))
            ->when($sampai, fn ($x) => $x->where('nilai.tanggal', '<=', $sampai->toDateString()));

        $ekspresi = 'COUNT(*) as jumlah, SUM(nilai.nilai) as total_nilai, SUM(CASE WHEN nilai.nilai >= ? THEN 1 ELSE 0 END) as lulus';

        $barisKelas = $dasar()
            ->selectRaw("m.kelas_id as id, {$ekspresi}", [Nilai::KKM])
            ->groupBy('m.kelas_id')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'jumlah' => $r->jumlah, 'total_nilai' => $r->total_nilai, 'lulus' => $r->lulus])
            ->all();

        $barisMateri = $dasar()
            ->selectRaw("nilai.materi_id as id, {$ekspresi}", [Nilai::KKM])
            ->groupBy('nilai.materi_id')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'jumlah' => $r->jumlah, 'total_nilai' => $r->total_nilai, 'lulus' => $r->lulus])
            ->all();

        $daftarKelas = Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas])->all();
        $daftarMateri = Materi::orderBy('id')->get(['id', 'nama_materi'])->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama_materi])->all();

        return Inertia::render('Kepala/Laporan/Nilai', [
            'judul' => 'Laporan',
            'periode' => Periode::untukVue($periode),
            'kkm' => Nilai::KKM,
            'perKelas' => Rekap::nilai($daftarKelas, $barisKelas),
            'perMateri' => Rekap::nilai($daftarMateri, $barisMateri),
        ]);
    }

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
}
