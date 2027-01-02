<?php

use App\Http\Controllers\Admin\BroadcastController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\KategoriTransaksiController;
use App\Http\Controllers\Admin\KegiatanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KeuanganController;
use App\Http\Controllers\Admin\MuridController;
use App\Http\Controllers\Admin\PenjualanController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\WaliMuridController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\KelasSayaController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Kepala\LaporanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Beranda: arahkan ke halaman awal sesuai peran, atau ke login jika belum masuk.
Route::get('/', function () {
    return Auth::check()
        ? redirect(Auth::user()->halamanAwal())
        : redirect()->route('login');
});

// Login hanya untuk tamu; pengguna yang sudah masuk dialihkan ke '/'.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Pembuat halaman sementara: menampilkan judul dan tahap (M5, M6, ...) saat modul akan dibangun.
$halaman = fn (string $judul, string $modul) => fn () => Inertia::render('Halaman', [
    'judul' => $judul,
    'modul' => $modul,
]);

$profil = function () {
    $guru = auth()->user()->guru;
    $kelas = $guru?->kelas()->orderBy('id')->first();

    return Inertia::render('Profil', [
        'judul' => 'Profil',
        'detail' => [
            'no_hp' => $guru?->no_hp,
            'kelas' => $kelas?->nama_kelas,
            'jumlahMurid' => $kelas?->murid()->where('status', 'aktif')->count(),
        ],
    ]);
};

// ADMIN
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () use ($halaman, $profil) {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Data master: murid
    Route::get('/murid', [MuridController::class, 'index']);
    Route::get('/murid/tambah', [MuridController::class, 'create']);
    Route::post('/murid', [MuridController::class, 'store']);
    Route::get('/murid/{murid}', [MuridController::class, 'show']);
    Route::get('/murid/{murid}/ubah', [MuridController::class, 'edit']);
    Route::put('/murid/{murid}', [MuridController::class, 'update']);
    Route::delete('/murid/{murid}', [MuridController::class, 'destroy']);

    // Data master: wali murid
    Route::get('/wali-murid', [WaliMuridController::class, 'index']);
    Route::get('/wali-murid/tambah', [WaliMuridController::class, 'create']);
    Route::post('/wali-murid', [WaliMuridController::class, 'store']);
    Route::get('/wali-murid/{wali}', [WaliMuridController::class, 'show']);
    Route::get('/wali-murid/{wali}/ubah', [WaliMuridController::class, 'edit']);
    Route::put('/wali-murid/{wali}', [WaliMuridController::class, 'update']);
    Route::delete('/wali-murid/{wali}', [WaliMuridController::class, 'destroy']);

    // Data master: kelas (tab "Kelas" pada halaman Guru). Didaftarkan SEBELUM /guru/{guru}.
    Route::get('/guru/kelas', [KelasController::class, 'index']);
    Route::get('/guru/kelas/tambah', [KelasController::class, 'create']);
    Route::post('/guru/kelas', [KelasController::class, 'store']);
    Route::get('/guru/kelas/{kelas}', [KelasController::class, 'show'])->whereNumber('kelas');
    Route::get('/guru/kelas/{kelas}/ubah', [KelasController::class, 'edit'])->whereNumber('kelas');
    Route::put('/guru/kelas/{kelas}', [KelasController::class, 'update'])->whereNumber('kelas');
    Route::delete('/guru/kelas/{kelas}', [KelasController::class, 'destroy'])->whereNumber('kelas');

    // Data master: guru (tab "Guru")
    Route::get('/guru', [GuruController::class, 'index']);
    Route::get('/guru/tambah', [GuruController::class, 'create']);
    Route::post('/guru', [GuruController::class, 'store']);
    Route::get('/guru/{guru}', [GuruController::class, 'show'])->whereNumber('guru');
    Route::get('/guru/{guru}/ubah', [GuruController::class, 'edit'])->whereNumber('guru');
    Route::put('/guru/{guru}', [GuruController::class, 'update'])->whereNumber('guru');
    Route::delete('/guru/{guru}', [GuruController::class, 'destroy'])->whereNumber('guru');

    // Keuangan
    Route::get('/keuangan', [KeuanganController::class, 'index']);
    Route::get('/keuangan/transaksi/tambah', [KeuanganController::class, 'create']);
    Route::post('/keuangan/transaksi', [KeuanganController::class, 'store']);
    Route::get('/keuangan/transaksi/{transaksi}/ubah', [KeuanganController::class, 'edit'])->whereNumber('transaksi');
    Route::put('/keuangan/transaksi/{transaksi}', [KeuanganController::class, 'update'])->whereNumber('transaksi');
    Route::delete('/keuangan/transaksi/{transaksi}', [KeuanganController::class, 'destroy'])->whereNumber('transaksi');

    Route::get('/keuangan/kategori', [KategoriTransaksiController::class, 'index']);
    Route::post('/keuangan/kategori', [KategoriTransaksiController::class, 'store']);
    Route::put('/keuangan/kategori/{kategori}', [KategoriTransaksiController::class, 'update'])->whereNumber('kategori');
    Route::delete('/keuangan/kategori/{kategori}', [KategoriTransaksiController::class, 'destroy'])->whereNumber('kategori');

    // Penjualan. Rute tetap (/catat, /produk) didaftarkan SEBELUM rute berangka (/{penjualan}).
    Route::get('/penjualan', [PenjualanController::class, 'index']);
    Route::get('/penjualan/catat', [PenjualanController::class, 'create']);
    Route::post('/penjualan', [PenjualanController::class, 'store']);

    Route::get('/penjualan/produk', [ProdukController::class, 'index']);
    Route::post('/penjualan/produk', [ProdukController::class, 'store']);
    Route::put('/penjualan/produk/{produk}', [ProdukController::class, 'update'])->whereNumber('produk');
    Route::delete('/penjualan/produk/{produk}', [ProdukController::class, 'destroy'])->whereNumber('produk');

    Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->whereNumber('penjualan');
    Route::delete('/penjualan/{penjualan}', [PenjualanController::class, 'destroy'])->whereNumber('penjualan');
    // Broadcast ke wali (tautan WhatsApp)
    Route::get('/broadcast', [BroadcastController::class, 'index']);
    Route::get('/broadcast/buat', [BroadcastController::class, 'create']);
    Route::post('/broadcast', [BroadcastController::class, 'store']);
    Route::get('/broadcast/{pengumuman}', [BroadcastController::class, 'show'])->whereNumber('pengumuman');
    Route::get('/broadcast/{pengumuman}/ubah', [BroadcastController::class, 'edit'])->whereNumber('pengumuman');
    Route::put('/broadcast/{pengumuman}', [BroadcastController::class, 'update'])->whereNumber('pengumuman');
    Route::delete('/broadcast/{pengumuman}', [BroadcastController::class, 'destroy'])->whereNumber('pengumuman');
    Route::post('/broadcast/{pengumuman}/wali/{wali}/kirim', [BroadcastController::class, 'kirim'])->whereNumber(['pengumuman', 'wali']);
    Route::post('/broadcast/{pengumuman}/selesai', [BroadcastController::class, 'selesai'])->whereNumber('pengumuman');
    // Kalender kegiatan: admin mengelola. Rute tetap (/tambah) didaftarkan SEBELUM rute berangka.
    Route::get('/kalender', [KalenderController::class, 'index']);
    Route::get('/kalender/kegiatan/tambah', [KegiatanController::class, 'create']);
    Route::post('/kalender/kegiatan', [KegiatanController::class, 'store']);
    Route::get('/kalender/kegiatan/{kegiatan}/ubah', [KegiatanController::class, 'edit'])->whereNumber('kegiatan');
    Route::put('/kalender/kegiatan/{kegiatan}', [KegiatanController::class, 'update'])->whereNumber('kegiatan');
    Route::delete('/kalender/kegiatan/{kegiatan}', [KegiatanController::class, 'destroy'])->whereNumber('kegiatan');

    Route::get('/profil', $profil);
});

// GURU
Route::middleware(['auth', 'role:guru'])->prefix('guru')->group(function () use ($halaman, $profil) {
    Route::get('/kelas-saya', [KelasSayaController::class, 'index']);
    Route::get('/nilai/laporan', [\App\Http\Controllers\Guru\LaporanNilaiController::class, 'index']);
    Route::get('/rapot/{murid}', [\App\Http\Controllers\Guru\LaporanNilaiController::class, 'rapot'])->whereNumber('murid');
    Route::get('/murid/{murid}', [\App\Http\Controllers\Guru\MuridController::class, 'show'])->whereNumber('murid');

    Route::get('/absensi', [AbsensiController::class, 'index']);
    Route::post('/absensi', [AbsensiController::class, 'store']);
    Route::get('/absensi/tersimpan', [AbsensiController::class, 'tersimpan']);

    Route::get('/nilai', [NilaiController::class, 'index']);
    Route::post('/nilai', [NilaiController::class, 'store']);

    Route::get('/kalender', [KalenderController::class, 'index']);   // hanya lihat
    Route::get('/profil', $profil);
});

// KEPALA TPQ
Route::middleware(['auth', 'role:kepala'])->prefix('kepala')->group(function () use ($halaman, $profil) {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/laporan', [LaporanController::class, 'keuangan']);
    Route::get('/laporan/penjualan', [LaporanController::class, 'penjualan']);
    Route::get('/laporan/absensi', [LaporanController::class, 'absensi']);
    Route::get('/laporan/nilai', [LaporanController::class, 'nilai']);
    Route::get('/kalender', [KalenderController::class, 'index']);   // hanya lihat
    Route::get('/profil', $profil);
});
