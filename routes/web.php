<?php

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

// Pembuat halaman sementara: menampilkan judul dan tahap (M4, M5, ...) saat modul akan dibangun.
$halaman = fn (string $judul, string $modul) => fn () => Inertia::render('Halaman', [
    'judul' => $judul,
    'modul' => $modul,
]);

$profil = fn () => Inertia::render('Profil', ['judul' => 'Profil']);

// ADMIN
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () use ($halaman, $profil) {
    Route::get('/dashboard', $halaman('Dashboard', 'M6'));
    Route::get('/murid', $halaman('Data murid', 'M4'));
    Route::get('/wali-murid', $halaman('Data wali murid', 'M4'));
    Route::get('/guru', $halaman('Data guru', 'M4'));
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
