<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** NF-01: kata sandi di-hash, halaman selain login butuh login. UC-01: login dan logout semua peran. */
class AutentikasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const SALAH = 'Email atau kata sandi tidak cocok. Periksa penulisannya, atau hubungi Admin jika akun Anda dinonaktifkan.';

    public function test_tamu_diarahkan_ke_halaman_masuk_dari_semua_area(): void
    {
        foreach (['/admin/dashboard', '/admin/murid', '/guru/kelas-saya', '/guru/absensi', '/kepala/dashboard', '/kepala/laporan'] as $url) {
            $this->get($url)->assertRedirectToRoute('login');
        }
    }

    public function test_beranda_mengarahkan_tamu_ke_login_dan_pengguna_ke_halaman_awal_perannya(): void
    {
        $this->get('/')->assertRedirectToRoute('login');

        $this->actingAs($this->buatAdmin())->get('/')->assertRedirect('/admin/dashboard');
        $this->actingAs($this->buatKepala())->get('/')->assertRedirect('/kepala/dashboard');
        [$guru] = $this->buatGuru();
        $this->actingAs($guru)->get('/')->assertRedirect('/guru/kelas-saya');
    }

    public function test_halaman_masuk_dapat_dibuka_tamu(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page->component('Login'));
    }

    public function test_admin_berhasil_masuk(): void
    {
        $user = $this->buatAdmin();
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_kepala_berhasil_masuk(): void
    {
        $user = $this->buatKepala();
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/kepala/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guru_berhasil_masuk(): void
    {
        [$user] = $this->buatGuru();
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/guru/kelas-saya');
        $this->assertAuthenticatedAs($user);
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_yang_sama_seperti_email_tak_dikenal(): void
    {
        $user = $this->buatAdmin();

        $this->post('/login', ['email' => $user->email, 'password' => 'salah-sekali'])
            ->assertSessionHasErrors(['email' => self::SALAH]);
        $this->assertGuest();

        // Pesan identik agar penyerang tidak bisa menebak email mana yang terdaftar.
        $this->post('/login', ['email' => 'tidak-ada@tpq.test', 'password' => 'password123'])
            ->assertSessionHasErrors(['email' => self::SALAH]);
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $user = User::create(['nama' => 'Nonaktif', 'email' => 'nonaktif@tpq.test', 'password' => 'password123', 'role' => 'guru', 'is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_isian_kosong_atau_email_tidak_valid_ditolak(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->post('/login', ['email' => 'bukan-email', 'password' => 'x'])->assertSessionHasErrors('email');
    }

    public function test_kata_sandi_disimpan_sebagai_hash_bcrypt_bukan_teks_biasa(): void
    {
        $user = $this->buatAdmin();
        $mentah = User::find($user->id)->password;

        $this->assertNotSame('password123', $mentah);
        $this->assertStringStartsWith('$2y$', $mentah);
        $this->assertTrue(Hash::check('password123', $mentah));
        $this->assertFalse(Hash::check('password124', $mentah));
    }

    public function test_setelah_lima_kali_gagal_login_dikunci_bahkan_dengan_kata_sandi_benar(): void
    {
        $user = $this->buatAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('tunggu');
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertSessionHasErrors('tunggu');
        $this->assertGuest();
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        $this->actingAs($this->buatAdmin())->post('/logout')->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_pengguna_yang_sudah_masuk_tidak_perlu_halaman_masuk(): void
    {
        $this->actingAs($this->buatAdmin())->get('/login')->assertRedirect();
    }

    public function test_akun_yang_dinonaktifkan_saat_masih_masuk_langsung_dikeluarkan(): void
    {
        [$user] = $this->buatGuru();
        $this->actingAs($user)->get('/guru/kelas-saya')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/guru/kelas-saya')->assertRedirectToRoute('login')->assertSessionHas('galat');
        $this->assertGuest();
    }
}
