<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** NF-02: akses di luar peran = HTTP 403. Setiap halaman diuji untuk ketiga peran dan untuk tamu. */
class AksesPeranTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    /** @return array{0: array<string, list<string>>, 1: array<string, \App\Models\User>} */
    private function siapkan(): array
    {
        $admin = $this->buatAdmin();
        $kepala = $this->buatKepala();
        [$akunGuru, $guru] = $this->buatGuru();
        $kelas = $this->buatKelas($guru);
        $wali = $this->buatWali();
        $murid = $this->buatMurid($kelas, $wali);
        $this->buatMateri();

        $area = [
            'admin' => [
                '/admin/dashboard', '/admin/profil',
                '/admin/murid', '/admin/murid/tambah', "/admin/murid/{$murid->id}", "/admin/murid/{$murid->id}/ubah",
                '/admin/wali-murid', '/admin/wali-murid/tambah', "/admin/wali-murid/{$wali->id}", "/admin/wali-murid/{$wali->id}/ubah",
                '/admin/guru', '/admin/guru/tambah', "/admin/guru/{$guru->id}", "/admin/guru/{$guru->id}/ubah",
                '/admin/guru/kelas', '/admin/guru/kelas/tambah', "/admin/guru/kelas/{$kelas->id}", "/admin/guru/kelas/{$kelas->id}/ubah",
                '/admin/keuangan', '/admin/keuangan/transaksi/tambah', '/admin/keuangan/kategori',
                '/admin/penjualan', '/admin/penjualan/catat', '/admin/penjualan/produk',
                '/admin/broadcast', '/admin/broadcast/buat',
                '/admin/kalender', '/admin/kalender/kegiatan/tambah',
            ],
            'guru' => ['/guru/kelas-saya', '/guru/absensi', '/guru/nilai', '/guru/kalender', '/guru/profil'],
            'kepala' => ['/kepala/dashboard', '/kepala/laporan', '/kepala/laporan/penjualan', '/kepala/laporan/absensi', '/kepala/laporan/nilai', '/kepala/kalender', '/kepala/profil'],
        ];

        return [$area, ['admin' => $admin, 'guru' => $akunGuru, 'kepala' => $kepala]];
    }

    public function test_setiap_halaman_hanya_terbuka_untuk_perannya_dan_403_untuk_peran_lain(): void
    {
        [$area, $pengguna] = $this->siapkan();

        foreach ($area as $pemilik => $daftar) {
            foreach ($daftar as $url) {
                foreach ($pengguna as $peran => $user) {
                    $respons = $this->actingAs($user)->get($url);
                    $harapan = $peran === $pemilik ? 200 : 403;

                    $this->assertSame($harapan, $respons->status(), "GET {$url} sebagai {$peran}: seharusnya {$harapan}, tetapi {$respons->status()}");
                }
            }
        }
    }

    public function test_tamu_tidak_bisa_membuka_halaman_mana_pun(): void
    {
        [$area] = $this->siapkan();

        foreach ($area as $daftar) {
            foreach ($daftar as $url) {
                $respons = $this->get($url);

                $this->assertSame(302, $respons->status(), "GET {$url} sebagai tamu seharusnya dialihkan ke login");
                $this->assertStringEndsWith('/login', (string) $respons->headers->get('Location'), "GET {$url} sebagai tamu");
            }
        }
    }

    public function test_guru_dan_kepala_tidak_bisa_mengubah_data_admin(): void
    {
        [, $pengguna] = $this->siapkan();
        $murid = $this->buatMurid();

        foreach (['guru', 'kepala'] as $peran) {
            $user = $pengguna[$peran];

            $this->actingAs($user)->post('/admin/murid', [])->assertForbidden();
            $this->actingAs($user)->put("/admin/murid/{$murid->id}", [])->assertForbidden();
            $this->actingAs($user)->delete("/admin/murid/{$murid->id}")->assertForbidden();
            $this->actingAs($user)->post('/admin/keuangan/transaksi', [])->assertForbidden();
            $this->actingAs($user)->post('/admin/penjualan', [])->assertForbidden();
            $this->actingAs($user)->post('/admin/broadcast', [])->assertForbidden();
            $this->actingAs($user)->post('/admin/kalender/kegiatan', [])->assertForbidden();
            $this->actingAs($user)->post('/admin/guru', [])->assertForbidden();
        }

        $this->assertDatabaseHas('murid', ['id' => $murid->id]);
    }

    public function test_admin_dan_kepala_tidak_bisa_mencatat_absensi_atau_nilai(): void
    {
        [, $pengguna] = $this->siapkan();

        foreach (['admin', 'kepala'] as $peran) {
            $this->actingAs($pengguna[$peran])->post('/guru/absensi', [])->assertForbidden();
            $this->actingAs($pengguna[$peran])->post('/guru/nilai', [])->assertForbidden();
        }

        $this->assertDatabaseCount('absensi', 0);
        $this->assertDatabaseCount('nilai', 0);
    }

    public function test_alamat_tidak_ada_menghasilkan_404(): void
    {
        [, $pengguna] = $this->siapkan();

        $this->actingAs($pengguna['admin'])->get('/admin/halaman-ngawur')->assertNotFound();
        $this->actingAs($pengguna['admin'])->get('/admin/murid/999999')->assertNotFound();
        $this->actingAs($pengguna['admin'])->get('/admin/guru/kelas/999999')->assertNotFound();
    }
}
