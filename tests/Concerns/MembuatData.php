<?php

namespace Tests\Concerns;

use App\Models\Guru;
use App\Models\KategoriTransaksi;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Murid;
use App\Models\Produk;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use App\Models\WaliMurid;

/** Pembuat data uji sederhana lewat Eloquent (nama, email, dan NIS selalu unik). */
trait MembuatData
{
    protected function buatAdmin(): User
    {
        return User::create(['nama' => 'Admin Uji', 'email' => 'admin-' . uniqid() . '@tpq.test', 'password' => 'password123', 'role' => 'admin', 'is_active' => true]);
    }

    protected function buatKepala(): User
    {
        return User::create(['nama' => 'Kepala Uji', 'email' => 'kepala-' . uniqid() . '@tpq.test', 'password' => 'password123', 'role' => 'kepala', 'is_active' => true]);
    }

    /** @return array{0: User, 1: Guru} akun dan data guru */
    protected function buatGuru(string $nama = 'Guru Uji', bool $aktif = true): array
    {
        $user = User::create(['nama' => $nama, 'email' => 'guru-' . uniqid() . '@tpq.test', 'password' => 'password123', 'role' => 'guru', 'is_active' => $aktif]);
        $guru = Guru::create(['user_id' => $user->id, 'nama' => $nama, 'no_hp' => '081234560000', 'status' => $aktif ? 'aktif' : 'nonaktif']);

        return [$user, $guru];
    }

    protected function buatGuruTanpaAkun(string $nama = 'Guru Tanpa Akun'): Guru
    {
        return Guru::create(['user_id' => null, 'nama' => $nama, 'no_hp' => '081234560001', 'status' => 'aktif']);
    }

    protected function buatKelas(?Guru $guru = null, ?string $nama = null, string $tahun = '2026/2027'): Kelas
    {
        return Kelas::create(['nama_kelas' => $nama ?? 'Kelas ' . uniqid(), 'tahun_ajaran' => $tahun, 'guru_id' => $guru?->id]);
    }

    protected function buatWali(?string $nama = null): WaliMurid
    {
        return WaliMurid::create(['nama' => $nama ?? 'Wali ' . uniqid(), 'hubungan' => 'ayah', 'no_wa' => '081200000000']);
    }

    protected function buatMurid(?Kelas $kelas = null, ?WaliMurid $wali = null, array $ubah = []): Murid
    {
        return Murid::create($ubah + [
            'nis' => 'T' . substr(uniqid(), -9),
            'nama' => 'Murid ' . uniqid(),
            'jenis_kelamin' => 'L',
            'tanggal_masuk' => '2024-07-01',
            'status' => 'aktif',
            'wali_murid_id' => ($wali ?? $this->buatWali())->id,
            'kelas_id' => $kelas?->id,
        ]);
    }

    protected function buatMateri(string $nama = 'Bacaan'): Materi
    {
        return Materi::firstOrCreate(['nama_materi' => $nama]);
    }

    protected function buatKategori(string $jenis, ?string $nama = null): KategoriTransaksi
    {
        return KategoriTransaksi::create(['nama_kategori' => $nama ?? 'Kategori ' . uniqid(), 'jenis' => $jenis]);
    }

    protected function buatTransaksi(KategoriTransaksi $kategori, int $nominal, string $tanggal, User $oleh): TransaksiKeuangan
    {
        return TransaksiKeuangan::create(['tanggal' => $tanggal, 'kategori_id' => $kategori->id, 'nominal' => $nominal, 'keterangan' => null, 'user_id' => $oleh->id]);
    }

    protected function buatProduk(string $nama, int $harga, int $stok): Produk
    {
        return Produk::create(['nama_produk' => $nama, 'harga' => $harga, 'stok' => $stok]);
    }
}
