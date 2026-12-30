<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\Pengumuman;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** UC-08 (F-09) broadcast ke wali dan UC-07 (F-10) kalender kegiatan. */
class BroadcastKalenderTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    /**
     * Kelas A: wali1 (dua anak), wali2. Kelas B: wali3. Murid nonaktif di kelas A: wali4 (tidak boleh jadi sasaran).
     * Sasaran "semua wali" = wali1, wali2, wali3 (3 wali). Sasaran kelas A = wali1, wali2 (2 wali).
     */
    private function siapkan(): array
    {
        $kelasA = $this->buatKelas(null, 'Kelas A');
        $kelasB = $this->buatKelas(null, 'Kelas B');
        $w1 = $this->buatWali('Wali Satu');
        $w2 = $this->buatWali('Wali Dua');
        $w3 = $this->buatWali('Wali Tiga');
        $w4 = $this->buatWali('Wali Empat');
        $this->buatMurid($kelasA, $w1);
        $this->buatMurid($kelasA, $w1);
        $this->buatMurid($kelasA, $w2);
        $this->buatMurid($kelasB, $w3);
        $this->buatMurid($kelasA, $w4, ['status' => 'nonaktif']);

        return compact('kelasA', 'kelasB', 'w1', 'w2', 'w3', 'w4');
    }

    private function buatPengumuman(?int $kelasId = null, array $ubah = []): Pengumuman
    {
        return Pengumuman::create($ubah + ['judul' => 'Rapat Wali', 'isi' => 'Mohon hadir.', 'kelas_id' => $kelasId, 'status' => 'draft', 'user_id' => $this->buatAdmin()->id]);
    }

    // ---------- broadcast ----------

    public function test_membuat_draf_untuk_semua_wali_dan_daftar_kirim_berisi_satu_baris_per_wali(): void
    {
        $admin = $this->buatAdmin();
        $this->siapkan();

        $this->actingAs($admin)->post('/admin/broadcast', ['judul' => 'Libur', 'isi' => 'Libur hari Senin.', 'sasaran' => 'semua', 'lanjut' => true])->assertSessionHas('sukses');

        $p = Pengumuman::firstOrFail();
        $this->assertSame('draft', $p->status);
        $this->assertNull($p->kelas_id);

        $this->actingAs($admin)->get("/admin/broadcast/{$p->id}")->assertOk()->assertInertia(function (Assert $page) {
            $page->component('Admin/Broadcast/Show')->has('wali', 3)->where('pengumuman.sasaran', 'Semua wali')->where('pengumuman.bisa_diubah', true);

            $semua = collect($page->toArray()['props']['wali']);
            $this->assertEqualsCanonicalizing(['Wali Satu', 'Wali Dua', 'Wali Tiga'], $semua->pluck('nama')->all());   // wali murid nonaktif tidak ikut
            $this->assertCount(2, $semua->firstWhere('nama', 'Wali Satu')['anak']);                                    // dua anak, satu baris
        });
    }

    public function test_sasaran_kelas_hanya_wali_kelas_itu(): void
    {
        $admin = $this->buatAdmin();
        ['kelasA' => $kelasA] = $this->siapkan();

        $this->actingAs($admin)->post('/admin/broadcast', ['judul' => 'Infaq', 'isi' => 'Mohon infaq.', 'sasaran' => 'kelas', 'kelas_id' => $kelasA->id]);
        $p = Pengumuman::firstOrFail();

        $this->assertSame($kelasA->id, $p->kelas_id);
        $this->actingAs($admin)->get("/admin/broadcast/{$p->id}")->assertInertia(fn (Assert $page) => $page->has('wali', 2)->where('pengumuman.sasaran', 'Kelas A'));
    }

    public function test_validasi_broadcast(): void
    {
        $admin = $this->buatAdmin();
        $kosong = $this->buatKelas(null, 'Kelas Kosong');
        $this->siapkan();
        $dasar = ['judul' => 'J', 'isi' => 'I', 'sasaran' => 'semua'];

        $this->actingAs($admin)->post('/admin/broadcast', ['judul' => ''] + $dasar)->assertSessionHasErrors('judul');
        $this->actingAs($admin)->post('/admin/broadcast', ['isi' => ''] + $dasar)->assertSessionHasErrors('isi');
        $this->actingAs($admin)->post('/admin/broadcast', ['isi' => str_repeat('a', 1001)] + $dasar)->assertSessionHasErrors('isi');
        $this->actingAs($admin)->post('/admin/broadcast', ['judul' => str_repeat('a', 151)] + $dasar)->assertSessionHasErrors('judul');
        $this->actingAs($admin)->post('/admin/broadcast', ['sasaran' => 'kelas'] + $dasar)->assertSessionHasErrors('kelas_id');
        $this->actingAs($admin)->post('/admin/broadcast', ['sasaran' => 'kelas', 'kelas_id' => 999999] + $dasar)->assertSessionHasErrors('kelas_id');
        $this->actingAs($admin)->post('/admin/broadcast', ['sasaran' => 'kelas', 'kelas_id' => $kosong->id] + $dasar)->assertSessionHasErrors('kelas_id'); // tak ada wali
        $this->actingAs($admin)->post('/admin/broadcast', ['sasaran' => 'ngawur'] + $dasar)->assertSessionHasErrors('sasaran');

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_menandai_wali_terkirim_dicatat_sekali_walau_ditekan_berulang(): void
    {
        $admin = $this->buatAdmin();
        ['w1' => $w1] = $this->siapkan();
        $p = $this->buatPengumuman();

        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim")->assertRedirect();
        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim")->assertRedirect();
        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim")->assertRedirect();

        $this->assertDatabaseCount('pengumuman_wali', 1);
        $this->assertDatabaseHas('pengumuman_wali', ['pengumuman_id' => $p->id, 'wali_murid_id' => $w1->id]);
        $this->assertNotNull(DB::table('pengumuman_wali')->value('dikirim_pada'));

        $this->actingAs($admin)->get('/admin/broadcast')->assertInertia(fn (Assert $page) => $page->where('pengumuman.data.0.terkirim', 1)->where('pengumuman.data.0.total', 3));
    }

    public function test_wali_di_luar_sasaran_tidak_bisa_dicatat(): void
    {
        $admin = $this->buatAdmin();
        ['kelasA' => $kelasA, 'w3' => $w3, 'w4' => $w4] = $this->siapkan();
        $p = $this->buatPengumuman($kelasA->id);

        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w3->id}/kirim")->assertForbidden();  // wali kelas B
        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w4->id}/kirim")->assertForbidden();  // murid nonaktif
        $this->assertDatabaseCount('pengumuman_wali', 0);
    }

    public function test_pesan_terkunci_setelah_ada_wali_yang_dikirimi(): void
    {
        $admin = $this->buatAdmin();
        ['w1' => $w1] = $this->siapkan();
        $p = $this->buatPengumuman(null, ['judul' => 'Asli']);

        $this->actingAs($admin)->get("/admin/broadcast/{$p->id}/ubah")->assertOk();
        $this->actingAs($admin)->put("/admin/broadcast/{$p->id}", ['judul' => 'Diubah', 'isi' => 'Isi baru', 'sasaran' => 'semua'])->assertRedirect('/admin/broadcast')->assertSessionHas('sukses');
        $this->assertSame('Diubah', $p->fresh()->judul);

        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim");

        $this->actingAs($admin)->get("/admin/broadcast/{$p->id}/ubah")->assertRedirect("/admin/broadcast/{$p->id}")->assertSessionHas('galat');
        $this->actingAs($admin)->put("/admin/broadcast/{$p->id}", ['judul' => 'Dicoba lagi', 'isi' => 'x', 'sasaran' => 'semua'])->assertSessionHas('galat');
        $this->assertSame('Diubah', $p->fresh()->judul);
    }

    public function test_menyelesaikan_broadcast_dan_arsip_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatAdmin();
        ['w1' => $w1] = $this->siapkan();
        $p = $this->buatPengumuman();
        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim");

        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/selesai")->assertSessionHas('sukses');
        $this->assertSame('terkirim', $p->fresh()->status);
        $this->assertNotNull($p->fresh()->dikirim_pada);

        $this->actingAs($admin)->delete("/admin/broadcast/{$p->id}")->assertSessionHas('galat');
        $this->assertDatabaseHas('pengumuman', ['id' => $p->id]);
    }

    public function test_menghapus_draf_juga_menghapus_catatan_pengirimannya(): void
    {
        $admin = $this->buatAdmin();
        ['w1' => $w1] = $this->siapkan();
        $p = $this->buatPengumuman();
        $this->actingAs($admin)->post("/admin/broadcast/{$p->id}/wali/{$w1->id}/kirim");
        $this->assertDatabaseCount('pengumuman_wali', 1);

        $this->actingAs($admin)->delete("/admin/broadcast/{$p->id}")->assertRedirect('/admin/broadcast')->assertSessionHas('sukses');
        $this->assertDatabaseCount('pengumuman', 0);
        $this->assertDatabaseCount('pengumuman_wali', 0);
    }

    // ---------- kalender ----------

    private function kegiatan(string $judul, string $mulai, ?string $selesai = null, ?int $userId = null): Kegiatan
    {
        return Kegiatan::create(['judul' => $judul, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'user_id' => $userId ?? $this->buatAdmin()->id]);
    }

    public function test_admin_mengelola_kegiatan_dan_validasi_tanggal(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/kalender/kegiatan', ['judul' => 'Khataman', 'tanggal_mulai' => '2026-12-20', 'tanggal_selesai' => '2026-12-21', 'lokasi' => 'Aula'])->assertRedirect()->assertSessionHas('sukses');
        $k = Kegiatan::firstOrFail();
        $this->assertSame($admin->id, $k->user_id);

        $this->actingAs($admin)->post('/admin/kalender/kegiatan', ['judul' => 'Salah', 'tanggal_mulai' => '2026-12-20', 'tanggal_selesai' => '2026-12-19'])->assertSessionHasErrors('tanggal_selesai');
        $this->actingAs($admin)->post('/admin/kalender/kegiatan', ['judul' => '', 'tanggal_mulai' => '2026-12-20'])->assertSessionHasErrors('judul');
        $this->actingAs($admin)->post('/admin/kalender/kegiatan', ['judul' => 'X', 'tanggal_mulai' => 'besok'])->assertSessionHasErrors('tanggal_mulai');
        $this->assertDatabaseCount('kegiatan', 1);

        $this->actingAs($admin)->put("/admin/kalender/kegiatan/{$k->id}", ['judul' => 'Khataman Akbar', 'tanggal_mulai' => '2026-12-20'])->assertRedirect();
        $this->assertSame('Khataman Akbar', $k->fresh()->judul);
        $this->assertNull($k->fresh()->tanggal_selesai);

        $this->actingAs($admin)->delete("/admin/kalender/kegiatan/{$k->id}")->assertSessionHas('sukses');
        $this->assertDatabaseCount('kegiatan', 0);
    }

    public function test_guru_dan_kepala_melihat_kalender_tanpa_hak_mengelola(): void
    {
        [$guru] = $this->buatGuru();
        $kepala = $this->buatKepala();
        $admin = $this->buatAdmin();
        $k = $this->kegiatan('Rapat', Carbon::today()->toDateString(), null, $admin->id);

        $this->actingAs($admin)->get('/admin/kalender')->assertInertia(fn (Assert $p) => $p->component('Kalender/Index')->where('bisaKelola', true)->where('dasarUrl', '/admin/kalender')->has('kegiatan', 1));
        $this->actingAs($guru)->get('/guru/kalender')->assertInertia(fn (Assert $p) => $p->where('bisaKelola', false)->where('dasarUrl', '/guru/kalender')->has('kegiatan', 1));
        $this->actingAs($kepala)->get('/kepala/kalender')->assertInertia(fn (Assert $p) => $p->where('bisaKelola', false)->where('dasarUrl', '/kepala/kalender')->has('kegiatan', 1));

        foreach ([$guru, $kepala] as $user) {
            $this->actingAs($user)->post('/admin/kalender/kegiatan', ['judul' => 'Nakal', 'tanggal_mulai' => '2026-12-20'])->assertForbidden();
            $this->actingAs($user)->put("/admin/kalender/kegiatan/{$k->id}", ['judul' => 'Nakal', 'tanggal_mulai' => '2026-12-20'])->assertForbidden();
            $this->actingAs($user)->delete("/admin/kalender/kegiatan/{$k->id}")->assertForbidden();
        }

        $this->assertSame('Rapat', $k->fresh()->judul);
    }

    public function test_kegiatan_beberapa_hari_tampil_di_semua_bulan_yang_dilewatinya(): void
    {
        $admin = $this->buatAdmin();
        $this->kegiatan('Pekan Tilawah', '2026-12-30', '2027-01-02', $admin->id);
        $this->kegiatan('Hanya Desember', '2026-12-05', null, $admin->id);
        $this->kegiatan('Awal Februari', '2027-02-01', null, $admin->id);

        $jumlah = fn (string $bulan) => count($this->actingAs($admin)->get("/admin/kalender?bulan={$bulan}")->assertOk()->inertiaProps('kegiatan'));

        $this->assertSame(2, $jumlah('2026-12'));   // Pekan Tilawah + Hanya Desember
        $this->assertSame(1, $jumlah('2027-01'));   // Pekan Tilawah masih berlangsung
        $this->assertSame(1, $jumlah('2027-02'));
        $this->assertSame(0, $jumlah('2027-03'));
        $this->assertSame(0, $jumlah('2026-11'));
    }

    public function test_parameter_bulan_tidak_sah_dianggap_bulan_ini(): void
    {
        $admin = $this->buatAdmin();
        $ini = Carbon::today()->format('Y-m');

        foreach (['ngawur', '2026-13', '1999-05', '2101-01', '2026-5', ''] as $buruk) {
            $this->assertSame($ini, $this->actingAs($admin)->get('/admin/kalender?bulan=' . urlencode($buruk))->inertiaProps('bulan'), "bulan='{$buruk}'");
        }
        $this->assertSame('2027-01', $this->actingAs($admin)->get('/admin/kalender?bulan=2027-01')->inertiaProps('bulan'));
    }
}
