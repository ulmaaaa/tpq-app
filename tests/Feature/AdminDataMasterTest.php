<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Murid;
use App\Models\User;
use App\Models\WaliMurid;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** UC-03 dan UC-04 (F-02, F-03): data murid, wali, guru, akun guru, dan kelas, beserta validasi (NF-06). */
class AdminDataMasterTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function murid(array $ubah = []): array
    {
        return $ubah + ['nis' => 'N-' . uniqid(), 'nama' => 'Murid Baru', 'jenis_kelamin' => 'P', 'tanggal_masuk' => Carbon::today()->toDateString(), 'status' => 'aktif', 'wali_mode' => 'baru',
            'wali' => ['nama' => 'Wali Baru', 'hubungan' => 'ibu', 'no_wa' => '+62 812-3456-7890']];
    }

    // ---------- murid dan wali ----------

    public function test_menambah_murid_sekaligus_wali_baru_dan_nomor_wa_diseragamkan(): void
    {
        $admin = $this->buatAdmin();
        $kelas = $this->buatKelas();

        $this->actingAs($admin)->post('/admin/murid', $this->murid(['nis' => '2026901', 'kelas_id' => $kelas->id]))->assertRedirect('/admin/murid')->assertSessionHas('sukses');

        $murid = Murid::where('nis', '2026901')->firstOrFail();
        $this->assertSame($kelas->id, $murid->kelas_id);
        $this->assertDatabaseHas('wali_murid', ['id' => $murid->wali_murid_id, 'nama' => 'Wali Baru', 'no_wa' => '081234567890']);
    }

    public function test_menambah_murid_dengan_memilih_wali_yang_ada(): void
    {
        $admin = $this->buatAdmin();
        $wali = $this->buatWali('Hendra');

        $this->actingAs($admin)->post('/admin/murid', ['nis' => 'P1', 'nama' => 'Adik', 'jenis_kelamin' => 'L', 'tanggal_masuk' => Carbon::today()->toDateString(), 'status' => 'aktif', 'wali_mode' => 'pilih', 'wali_murid_id' => $wali->id])->assertRedirect('/admin/murid');

        $this->assertSame($wali->id, Murid::where('nis', 'P1')->value('wali_murid_id'));
        $this->assertDatabaseCount('wali_murid', 1);
    }

    public function test_validasi_form_murid(): void
    {
        $admin = $this->buatAdmin();
        $this->buatMurid(null, null, ['nis' => 'SUDAH']);

        $this->actingAs($admin)->post('/admin/murid', $this->murid(['nis' => 'SUDAH']))->assertSessionHasErrors('nis');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['nama' => '']))->assertSessionHasErrors('nama');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['jenis_kelamin' => 'X']))->assertSessionHasErrors('jenis_kelamin');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['tanggal_masuk' => Carbon::tomorrow()->toDateString()]))->assertSessionHasErrors('tanggal_masuk');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['tanggal_lahir' => Carbon::tomorrow()->toDateString()]))->assertSessionHasErrors('tanggal_lahir');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['status' => 'pindah']))->assertSessionHasErrors('status');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['kelas_id' => 999999]))->assertSessionHasErrors('kelas_id');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['wali_mode' => 'ubah']))->assertSessionHasErrors('wali_mode'); // hanya berlaku saat mengubah
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['wali_mode' => 'pilih', 'wali' => null]))->assertSessionHasErrors('wali_murid_id');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['wali' => ['nama' => 'W', 'hubungan' => 'ibu', 'no_wa' => '123']]))->assertSessionHasErrors('wali.no_wa');
        $this->actingAs($admin)->post('/admin/murid', $this->murid(['wali' => ['nama' => '', 'hubungan' => 'ibu', 'no_wa' => '081234567890']]))->assertSessionHasErrors('wali.nama');

        $this->assertDatabaseCount('murid', 1); // hanya murid awal; semua percobaan ditolak
        $this->assertDatabaseCount('wali_murid', 1);
    }

    public function test_mengubah_data_wali_dari_form_murid_berlaku_juga_untuk_saudara(): void
    {
        $admin = $this->buatAdmin();
        $wali = $this->buatWali('Nama Lama');
        $kakak = $this->buatMurid(null, $wali);
        $adik = $this->buatMurid(null, $wali);

        $this->actingAs($admin)->put("/admin/murid/{$kakak->id}", [
            'nis' => $kakak->nis, 'nama' => $kakak->nama, 'jenis_kelamin' => 'L', 'tanggal_masuk' => '2024-07-01', 'status' => 'aktif',
            'wali_mode' => 'ubah', 'wali' => ['nama' => 'Nama Baru', 'hubungan' => 'ayah', 'no_wa' => '081299998888'],
        ])->assertRedirect("/admin/murid/{$kakak->id}");

        $this->assertDatabaseHas('wali_murid', ['id' => $wali->id, 'nama' => 'Nama Baru', 'no_wa' => '081299998888']);
        $this->assertSame($wali->id, $adik->fresh()->wali_murid_id);
        $this->assertDatabaseCount('wali_murid', 1);
    }

    public function test_mengganti_wali_dengan_wali_baru_atau_wali_lain(): void
    {
        $admin = $this->buatAdmin();
        $lama = $this->buatWali('Lama');
        $lain = $this->buatWali('Lain');
        $murid = $this->buatMurid(null, $lama);
        $dasar = ['nis' => $murid->nis, 'nama' => $murid->nama, 'jenis_kelamin' => 'L', 'tanggal_masuk' => '2024-07-01', 'status' => 'aktif'];

        $this->actingAs($admin)->put("/admin/murid/{$murid->id}", $dasar + ['wali_mode' => 'pilih', 'wali_murid_id' => $lain->id])->assertRedirect();
        $this->assertSame($lain->id, $murid->fresh()->wali_murid_id);

        $this->actingAs($admin)->put("/admin/murid/{$murid->id}", $dasar + ['wali_mode' => 'baru', 'wali' => ['nama' => 'Wali Ketiga', 'hubungan' => 'wali', 'no_wa' => '081211112222']])->assertRedirect();
        $baru = WaliMurid::where('nama', 'Wali Ketiga')->firstOrFail();
        $this->assertSame($baru->id, $murid->fresh()->wali_murid_id);
        $this->assertDatabaseHas('wali_murid', ['id' => $lama->id]); // wali lama tidak ikut terhapus
    }

    public function test_pencarian_dan_saringan_daftar_murid_serta_halaman_15_data(): void
    {
        $admin = $this->buatAdmin();
        $kelas = $this->buatKelas();
        $wali = $this->buatWali('Hendra Saputra');
        $this->buatMurid($kelas, $wali, ['nama' => 'Aisyah Putri', 'nis' => 'A-001']);
        $this->buatMurid(null, null, ['nama' => 'Budi', 'status' => 'lulus']);
        for ($i = 0; $i < 16; $i++) {
            $this->buatMurid($kelas);
        }

        $cari = fn (string $q) => $this->actingAs($admin)->get('/admin/murid?' . $q)->assertOk();

        $cari('q=aisyah')->assertInertia(fn (Assert $p) => $p->has('murid.data', 1));
        $cari('q=A-001')->assertInertia(fn (Assert $p) => $p->has('murid.data', 1));
        $cari('q=Hendra')->assertInertia(fn (Assert $p) => $p->has('murid.data', 1));      // lewat nama wali
        $cari('status=lulus')->assertInertia(fn (Assert $p) => $p->has('murid.data', 1)->where('murid.data.0.nama', 'Budi'));
        $cari('kelas=tanpa')->assertInertia(fn (Assert $p) => $p->has('murid.data', 1));
        $cari('kelas=' . $kelas->id)->assertInertia(fn (Assert $p) => $p->where('murid.total', 17)->has('murid.data', 15));
        $cari('')->assertInertia(fn (Assert $p) => $p->where('murid.total', 18)->where('murid.per_page', 15));
        $cari('q=%25')->assertInertia(fn (Assert $p) => $p->has('murid.data', 0)); // tanda % dicari apa adanya, bukan "semua"
    }

    public function test_murid_yang_punya_riwayat_tidak_bisa_dihapus_tetapi_yang_bersih_bisa(): void
    {
        $admin = $this->buatAdmin();
        [$akunGuru, $guru] = $this->buatGuru();
        $kelas = $this->buatKelas($guru);
        $berriwayat = $this->buatMurid($kelas);
        $bersih = $this->buatMurid();
        Absensi::create(['murid_id' => $berriwayat->id, 'kelas_id' => $kelas->id, 'tanggal' => Carbon::today()->toDateString(), 'status' => 'hadir', 'dicatat_oleh' => $akunGuru->id]);

        $this->actingAs($admin)->delete("/admin/murid/{$berriwayat->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('murid', ['id' => $berriwayat->id]);

        $this->actingAs($admin)->delete("/admin/murid/{$bersih->id}")->assertSessionHas('sukses');
        $this->assertDatabaseMissing('murid', ['id' => $bersih->id]);
    }

    public function test_wali_yang_masih_punya_anak_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAdmin();
        $wali = $this->buatWali();
        $this->buatMurid(null, $wali);
        $kosong = $this->buatWali();

        $this->actingAs($admin)->delete("/admin/wali-murid/{$wali->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('wali_murid', ['id' => $wali->id]);

        $this->actingAs($admin)->delete("/admin/wali-murid/{$kosong->id}")->assertSessionHas('sukses');
        $this->assertDatabaseMissing('wali_murid', ['id' => $kosong->id]);
    }

    public function test_form_wali_menormalkan_dan_memvalidasi_nomor_wa(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/wali-murid', ['nama' => 'Siti', 'hubungan' => 'ibu', 'no_wa' => '6281234567890'])->assertRedirect('/admin/wali-murid');
        $this->assertDatabaseHas('wali_murid', ['nama' => 'Siti', 'no_wa' => '081234567890']);

        foreach (['0812', 'abc', '071234567890', '08123456789012345'] as $buruk) {
            $this->actingAs($admin)->post('/admin/wali-murid', ['nama' => 'X', 'hubungan' => 'ibu', 'no_wa' => $buruk])->assertSessionHasErrors('no_wa');
        }
        $this->actingAs($admin)->post('/admin/wali-murid', ['nama' => 'X', 'hubungan' => 'kakek', 'no_wa' => '081234567890'])->assertSessionHasErrors('hubungan');
        $this->assertDatabaseCount('wali_murid', 1);
    }

    // ---------- guru dan akun guru ----------

    public function test_menambah_guru_beserta_akun_login(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/guru', ['nama' => 'Ustadzah Baru', 'no_hp' => '081234567000', 'status' => 'aktif', 'buat_akun' => true, 'email' => 'baru@tpq.test', 'password' => 'rahasia123'])
            ->assertRedirect('/admin/guru')->assertSessionHas('sukses');

        $user = User::where('email', 'baru@tpq.test')->firstOrFail();
        $this->assertSame('guru', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertDatabaseHas('guru', ['nama' => 'Ustadzah Baru', 'user_id' => $user->id]);
    }

    public function test_guru_tanpa_akun_dan_validasi_akun(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/guru', ['nama' => 'Tanpa Akun', 'status' => 'aktif'])->assertRedirect('/admin/guru');
        $this->assertDatabaseHas('guru', ['nama' => 'Tanpa Akun', 'user_id' => null]);

        $this->buatGuru('Sudah Ada');
        $akun = fn (array $u) => ['nama' => 'G', 'status' => 'aktif', 'buat_akun' => true] + $u;
        $email = User::where('role', 'guru')->value('email');

        $this->actingAs($admin)->post('/admin/guru', $akun(['email' => $email, 'password' => 'rahasia123']))->assertSessionHasErrors('email');        // email kembar
        $this->actingAs($admin)->post('/admin/guru', $akun(['email' => 'bukan-email', 'password' => 'rahasia123']))->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/admin/guru', $akun(['email' => 'ok@tpq.test', 'password' => 'pendek']))->assertSessionHasErrors('password');   // < 8 karakter
        $this->actingAs($admin)->post('/admin/guru', $akun(['email' => 'ok@tpq.test']))->assertSessionHasErrors('password');                            // wajib
        $this->actingAs($admin)->post('/admin/guru', ['nama' => '', 'status' => 'aktif'])->assertSessionHasErrors('nama');
        $this->actingAs($admin)->post('/admin/guru', ['nama' => 'X', 'status' => 'cuti'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->post('/admin/guru', ['nama' => 'X', 'status' => 'aktif', 'no_hp' => '123'])->assertSessionHasErrors('no_hp');

        $this->assertDatabaseCount('guru', 2); // "Sudah Ada" + "Tanpa Akun"
    }

    public function test_mengubah_guru_menyinkronkan_akun_dan_kata_sandi_baru_hanya_bila_diisi(): void
    {
        $admin = $this->buatAdmin();
        [$akun, $guru] = $this->buatGuru('Nama Lama');
        $hashLama = $akun->password;

        $this->actingAs($admin)->put("/admin/guru/{$guru->id}", ['nama' => 'Nama Baru', 'status' => 'aktif', 'email' => $akun->email, 'password' => ''])->assertRedirect("/admin/guru/{$guru->id}");
        $this->assertSame('Nama Baru', $akun->fresh()->nama);
        $this->assertSame($hashLama, $akun->fresh()->password); // kosong = tidak diganti

        $this->actingAs($admin)->put("/admin/guru/{$guru->id}", ['nama' => 'Nama Baru', 'status' => 'aktif', 'email' => $akun->email, 'password' => 'sandibaru99'])->assertRedirect();
        $this->assertTrue(Hash::check('sandibaru99', $akun->fresh()->password));
    }

    public function test_status_nonaktif_menonaktifkan_akun_dan_ditolak_bila_masih_mengampu_kelas(): void
    {
        $admin = $this->buatAdmin();
        [$akun, $guru] = $this->buatGuru();
        $kelas = $this->buatKelas($guru, 'Iqro 1');
        $ubah = ['nama' => $guru->nama, 'status' => 'nonaktif', 'email' => $akun->email];

        $this->actingAs($admin)->put("/admin/guru/{$guru->id}", $ubah)->assertSessionHasErrors('status');
        $this->assertSame('aktif', $guru->fresh()->status);
        $this->assertTrue($akun->fresh()->is_active);

        $kelas->update(['guru_id' => null]);
        $this->actingAs($admin)->put("/admin/guru/{$guru->id}", $ubah)->assertRedirect();
        $this->assertSame('nonaktif', $guru->fresh()->status);
        $this->assertFalse($akun->fresh()->is_active);
    }

    public function test_membuat_akun_untuk_guru_yang_sudah_ada_tanpa_akun(): void
    {
        $admin = $this->buatAdmin();
        $guru = $this->buatGuruTanpaAkun();

        $this->actingAs($admin)->put("/admin/guru/{$guru->id}", ['nama' => $guru->nama, 'status' => 'aktif', 'buat_akun' => true, 'email' => 'baru-ada@tpq.test', 'password' => 'rahasia123'])->assertRedirect();

        $user = User::where('email', 'baru-ada@tpq.test')->firstOrFail();
        $this->assertSame($user->id, $guru->fresh()->user_id);
        $this->assertSame('guru', $user->role);
    }

    public function test_penghapusan_guru_menjaga_kelas_dan_riwayat(): void
    {
        $admin = $this->buatAdmin();

        [, $pengampu] = $this->buatGuru('Pengampu');
        $this->buatKelas($pengampu);
        $this->actingAs($admin)->delete("/admin/guru/{$pengampu->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('guru', ['id' => $pengampu->id]);

        [$akunRiwayat, $berriwayat] = $this->buatGuru('Berriwayat');
        $kelasLain = $this->buatKelas();
        $murid = $this->buatMurid($kelasLain);
        Absensi::create(['murid_id' => $murid->id, 'kelas_id' => $kelasLain->id, 'tanggal' => Carbon::today()->toDateString(), 'status' => 'hadir', 'dicatat_oleh' => $akunRiwayat->id]);
        $this->actingAs($admin)->delete("/admin/guru/{$berriwayat->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('users', ['id' => $akunRiwayat->id]);

        [$akunBersih, $bersih] = $this->buatGuru('Bersih');
        $this->actingAs($admin)->delete("/admin/guru/{$bersih->id}")->assertSessionHas('sukses');
        $this->assertDatabaseMissing('guru', ['id' => $bersih->id]);
        $this->assertDatabaseMissing('users', ['id' => $akunBersih->id]); // akunnya ikut dihapus
    }

    // ---------- kelas ----------

    public function test_menambah_kelas_dengan_guru_pengampu(): void
    {
        $admin = $this->buatAdmin();
        [, $guru] = $this->buatGuru();

        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'Iqro 3', 'tahun_ajaran' => '2026/2027', 'guru_id' => $guru->id])->assertRedirect('/admin/guru/kelas')->assertSessionHas('sukses');
        $this->assertDatabaseHas('kelas', ['nama_kelas' => 'Iqro 3', 'guru_id' => $guru->id]);
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'Tanpa Guru', 'tahun_ajaran' => '2026/2027'])->assertRedirect();
        $this->assertDatabaseHas('kelas', ['nama_kelas' => 'Tanpa Guru', 'guru_id' => null]);
    }

    public function test_aturan_kelas_satu_guru_satu_kelas_dan_validasi(): void
    {
        $admin = $this->buatAdmin();
        [, $guru] = $this->buatGuru();
        [, $nonaktif] = $this->buatGuru('Nonaktif', false);
        $this->buatKelas($guru, 'Iqro 1', '2026/2027');
        $basis = ['nama_kelas' => 'Kelas Baru', 'tahun_ajaran' => '2026/2027'];

        $this->actingAs($admin)->post('/admin/guru/kelas', $basis + ['guru_id' => $guru->id])->assertSessionHasErrors('guru_id');         // sudah mengampu kelas lain
        $this->actingAs($admin)->post('/admin/guru/kelas', $basis + ['guru_id' => $nonaktif->id])->assertSessionHasErrors('guru_id');     // guru nonaktif
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'Iqro 1', 'tahun_ajaran' => '2026/2027'])->assertSessionHasErrors('nama_kelas'); // nama kembar pada tahun sama
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'Iqro 1', 'tahun_ajaran' => '2027/2028'])->assertSessionHasNoErrors();       // tahun lain boleh
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'X', 'tahun_ajaran' => '2026/2028'])->assertSessionHasErrors('tahun_ajaran');
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => 'X', 'tahun_ajaran' => '2026'])->assertSessionHasErrors('tahun_ajaran');
        $this->actingAs($admin)->post('/admin/guru/kelas', ['nama_kelas' => '', 'tahun_ajaran' => '2026/2027'])->assertSessionHasErrors('nama_kelas');

        $this->assertDatabaseCount('kelas', 2);
    }

    public function test_mengubah_kelas_boleh_mempertahankan_gurunya_sendiri(): void
    {
        $admin = $this->buatAdmin();
        [, $guru] = $this->buatGuru();
        $kelas = $this->buatKelas($guru, 'Iqro 1');

        $this->actingAs($admin)->put("/admin/guru/kelas/{$kelas->id}", ['nama_kelas' => 'Iqro 1 Pagi', 'tahun_ajaran' => '2026/2027', 'guru_id' => $guru->id])->assertRedirect("/admin/guru/kelas/{$kelas->id}")->assertSessionHasNoErrors();
        $this->assertSame('Iqro 1 Pagi', $kelas->fresh()->nama_kelas);
    }

    public function test_kelas_yang_masih_berisi_murid_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAdmin();
        $berisi = $this->buatKelas();
        $this->buatMurid($berisi);
        $kosong = $this->buatKelas();

        $this->actingAs($admin)->delete("/admin/guru/kelas/{$berisi->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('kelas', ['id' => $berisi->id]);

        $this->actingAs($admin)->delete("/admin/guru/kelas/{$kosong->id}")->assertSessionHas('sukses');
        $this->assertDatabaseMissing('kelas', ['id' => $kosong->id]);
    }

    public function test_detail_guru_dan_kelas_menampilkan_data_terkait(): void
    {
        $admin = $this->buatAdmin();
        [, $guru] = $this->buatGuru('Ustadzah Rina');
        $kelas = $this->buatKelas($guru, 'Jilid 2 Kelas A');
        $this->buatMurid($kelas);
        $this->buatMurid($kelas, null, ['status' => 'nonaktif']);

        $this->actingAs($admin)->get("/admin/guru/{$guru->id}")->assertInertia(fn (Assert $p) => $p->component('Admin/Guru/Show')->where('guru.kelas.0.nama_kelas', 'Jilid 2 Kelas A')->where('guru.kelas.0.murid_aktif', 1));
        $this->actingAs($admin)->get("/admin/guru/kelas/{$kelas->id}")->assertInertia(fn (Assert $p) => $p->component('Admin/Kelas/Show')->where('jumlahAktif', 1)->has('murid', 2)->where('kelas.guru.nama', 'Ustadzah Rina'));
    }
}
