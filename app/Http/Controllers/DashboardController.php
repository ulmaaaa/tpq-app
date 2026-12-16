<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TransaksiKeuangan;
use App\Support\DeretBulanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard untuk Admin dan Kepala TPQ (UC-02). Isinya sama; pintasan hanya untuk Admin.
 */
class DashboardController extends Controller
{
    private const BULAN_GRAFIK = 6;
    private const JUMLAH_TERBARU = 5;

    public function index(Request $request): Response
    {
        $peran = $request->user()->role;
        $hariIni = Carbon::today();
        $awalBulan = $hariIni->copy()->startOfMonth();

        // --- Saldo kas (semua transaksi) dan perubahan bulan berjalan ---
        $semua = $this->jumlahkan(null, null);
        $bulanIni = $this->jumlahkan($awalBulan, $hariIni->copy()->endOfMonth());

        // --- Agenda: yang sedang berlangsung atau akan datang ---
        $agenda = Kegiatan::query()
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_mulai) >= ?', [$hariIni->toDateString()])
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->limit(self::JUMLAH_TERBARU)
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'judul' => $k->judul,
                'lokasi' => $k->lokasi,
                'tanggal_mulai' => $k->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $k->tanggal_selesai?->format('Y-m-d'),
            ]);

        // --- Transaksi terbaru ---
        $terbaru = TransaksiKeuangan::query()
            ->with('kategori:id,nama_kategori,jenis')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(self::JUMLAH_TERBARU)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'tanggal' => $t->tanggal->format('Y-m-d'),
                'kategori' => $t->kategori->nama_kategori,
                'jenis' => $t->kategori->jenis,
                'nominal' => (float) $t->nominal,
                'keterangan' => $t->keterangan,
            ]);

        return Inertia::render('Dashboard/Index', [
            'judul' => 'Dashboard',
            'bisaKelola' => $peran === 'admin',
            'dasarUrl' => $peran === 'admin' ? '/admin' : '/kepala',
            'hariIni' => $hariIni->format('Y-m-d'),
            'bulanIni' => $hariIni->format('Y-m'),
            'ringkasan' => [
                'murid_aktif' => Murid::where('status', 'aktif')->count(),
                'jumlah_kelas' => Kelas::count(),
                'guru_aktif' => Guru::where('status', 'aktif')->count(),
                'saldo_kas' => $semua['pemasukan'] - $semua['pengeluaran'],
                'pemasukan_bulan' => $bulanIni['pemasukan'],
                'pengeluaran_bulan' => $bulanIni['pengeluaran'],
            ],
            'grafik' => $this->grafik($hariIni),
            'agenda' => $agenda,
            'transaksiTerbaru' => $terbaru,
        ]);
    }

    /** Pemasukan dan pengeluaran 6 bulan terakhir (termasuk bulan ini). */
    private function grafik(Carbon $hariIni): array
    {
        $kunci = DeretBulanan::kunci($hariIni->format('Y-m-d'), self::BULAN_GRAFIK);
        $mulai = Carbon::createFromFormat('!Y-m', $kunci[0])->startOfMonth();

        $baris = TransaksiKeuangan::query()
            ->join('kategori_transaksi as k', 'k.id', '=', 'transaksi_keuangan.kategori_id')
            ->where('transaksi_keuangan.tanggal', '>=', $mulai->toDateString())
            ->selectRaw("DATE_FORMAT(transaksi_keuangan.tanggal, '%Y-%m') as bulan, k.jenis as jenis, SUM(transaksi_keuangan.nominal) as total")
            ->groupBy('bulan', 'jenis')
            ->get()
            ->map(fn ($r) => ['bulan' => $r->bulan, 'jenis' => $r->jenis, 'total' => $r->total]);

        return DeretBulanan::susun($kunci, $baris);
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
