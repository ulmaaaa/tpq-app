<?php

use App\Http\Controllers\Admin\MuridController;
use App\Http\Controllers\Admin\WaliMuridController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\KelasSayaController;
use App\Http\Controllers\Guru\NilaiController;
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

// Pembuat halaman sementara: menampilkan judul dan tahap (M4b, M5, ...) saat modul akan dibangun.
$halaman = fn (string $judul, string $modul) => fn () => Inertia::render('Halaman', [
    'judul' => $judul,
    'modul' => $modul,
]);

$profil = fn () => Inertia::render('Profil', ['judul' => 'Profil']);

// ADMIN
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () use ($halaman, $profil) {
    Route::get('/dashboard', $halaman('Dashboard', 'M6'));

    // Data master: murid
    Route::get('/murid', [MuridController::class, 'index']);
    Route::get('/murid/tambah', [MuridController::class, 'create']);
    Route::post('/murid', [MuridController::class, 'store']);
    Route::get('/murid/{murid}', [MuridController::class, 'show']);   // detail (hanya baca)
    Route::get('/murid/{murid}/ubah', [MuridController::class, 'edit']);
    Route::put('/murid/{murid}', [MuridController::class, 'update']);
    Route::delete('/murid/{murid}', [MuridController::class, 'destroy']);

    // Data master: wali murid
    Route::get('/wali-murid', [WaliMuridController::class, 'index']);
    Route::get('/wali-murid/tambah', [WaliMuridController::class, 'create']);
    Route::post('/wali-murid', [WaliMuridController::class, 'store']);
    Route::get('/wali-murid/{wali}', [WaliMuridController::class, 'show']);   // detail (hanya baca)
    Route::get('/wali-murid/{wali}/ubah', [WaliMuridController::class, 'edit']);
    Route::put('/wali-murid/{wali}', [WaliMuridController::class, 'update']);
    Route::delete('/wali-murid/{wali}', [WaliMuridController::class, 'destroy']);

    Route::get('/guru', $halaman('Data guru', 'M4b'));
    Route::get('/keuangan', $halaman('Keuangan', 'M5'));
    Route::get('/penjualan', $halaman('Penjualan', 'M5'));
    Route::get('/broadcast', $halaman('Broadcast', 'M6'));
    Route::get('/kalender', $halaman('Kalender', 'M6'));
    Route::get('/profil', $profil);
});

// GURU
Route::middleware(['auth', 'role:guru'])->prefix('guru')->group(function () use ($halaman, $profil) {
    Route::get('/kelas-saya', [KelasSayaController::class, 'index']);

    Route::get('/absensi', [AbsensiController::class, 'index']);
    Route::post('/absensi', [AbsensiController::class, 'store']);
    Route::get('/absensi/tersimpan', [AbsensiController::class, 'tersimpan']);

    Route::get('/nilai', [NilaiController::class, 'index']);
    Route::post('/nilai', [NilaiController::class, 'store']);

    Route::get('/kalender', $halaman('Kalender', 'M6'));
    Route::get('/profil', $profil);
});

// KEPALA TPQ
Route::middleware(['auth', 'role:kepala'])->prefix('kepala')->group(function () use ($halaman, $profil) {
    Route::get('/dashboard', $halaman('Dashboard', 'M6'));
    Route::get('/laporan', $halaman('Laporan', 'M7'));
    Route::get('/kalender', $halaman('Kalender', 'M6'));
    Route::get('/profil', $profil);
});
