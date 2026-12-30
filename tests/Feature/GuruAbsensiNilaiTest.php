<?php

namespace Tests\Feature;

use App\Models\Nilai;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** UC-09, UC-10, UC-11 (F-05, F-06, F-07) dan pembatasan akses guru ke kelasnya sendiri (NF-02). */
class GuruAbsensiNilaiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    /** @return array{0: \App\Models\User, 1: \App\Models\Kelas, 2: \App\Models\Murid, 3: \App\Models\Murid} */
    private function kelasDenganDuaMurid(string $nama = 'Guru A'): array
    {
        [$akun, $guru] = $this->buatGuru($nama);
        $kelas = $this->buatKelas($guru);

        return [$akun, $kelas, $this->buatMurid($kelas), $this->buatMurid($kelas)];
    }

    private function hariIni(): string
    {
        return Carbon::today()->toDateString();
    }

    // ---------- melihat murid kelas (UC-09) ----------

    public function test_guru_hanya_melihat_murid_aktif_di_kelasnya_sendiri(): void
    {
        [$akun, $kelas] = $this->kelasDenganDuaMurid();
        $this->buatMurid($kelas, null, ['status' => 'nonaktif']);
        $this->buatMurid($kelas, null, ['status' => 'lulus']);

        [, $kelasLain] = $this->kelasDenganDuaMurid('Guru B');
        $this->assertNotSame($kelas->id, $kelasLain->id);

        $this->actingAs($akun)->get('/guru/absensi')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Guru/Absensi')->has('murid', 2)->where('kelas.id', $kelas->id));

        $this->actingAs($akun)->get('/guru/kelas-saya')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Guru/KelasSaya')->has('murid', 2)->where('absensi.total', 2));
    }

    public function test_guru_tanpa_kelas_melihat_pesan_dan_tidak_bisa_menyimpan(): void
    {
        [$akun] = $this->buatGuru();

        $this->actingAs($akun)->get('/guru/absensi')->assertOk()->assertInertia(fn (Assert $p) => $p->where('kelas', null));
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => 1, 'status' => 'hadir']]])->assertForbidden();
        $this->actingAs($akun)->post('/guru/nilai', [])->assertForbidden();
        $this->assertDatabaseCount('absensi', 0);
    }

    // ---------- absensi (UC-10) ----------

    public function test_guru_menyimpan_absensi_satu_kelas(): void
    {
        [$akun, $kelas, $m1, $m2] = $this->kelasDenganDuaMurid();

        $this->actingAs($akun)->post('/guru/absensi', [
            'tanggal' => $this->hariIni(),
            'items' => [
                ['murid_id' => $m1->id, 'status' => 'hadir'],
                ['murid_id' => $m2->id, 'status' => 'sakit', 'keterangan' => 'demam'],
            ],
        ])->assertRedirect('/guru/absensi/tersimpan?tanggal=' . $this->hariIni());

        $this->assertDatabaseCount('absensi', 2);
        $this->assertDatabaseHas('absensi', ['murid_id' => $m2->id, 'kelas_id' => $kelas->id, 'status' => 'sakit', 'keterangan' => 'demam', 'dicatat_oleh' => $akun->id]);
        $this->assertDatabaseHas('absensi', ['murid_id' => $m1->id, 'status' => 'hadir', 'keterangan' => null]);
    }

    public function test_menyimpan_ulang_di_tanggal_yang_sama_memperbarui_dan_tidak_menggandakan(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();
        $data = fn (string $status1) => ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => $m1->id, 'status' => $status1], ['murid_id' => $m2->id, 'status' => 'hadir']]];

        $this->actingAs($akun)->post('/guru/absensi', $data('hadir'))->assertRedirect();
        $this->actingAs($akun)->post('/guru/absensi', $data('alpa'))->assertRedirect();
        $this->actingAs($akun)->post('/guru/absensi', $data('izin'))->assertRedirect();

        $this->assertDatabaseCount('absensi', 2);
        $this->assertDatabaseHas('absensi', ['murid_id' => $m1->id, 'status' => 'izin']);
    }

    public function test_keterangan_dihapus_bila_status_hadir(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => $m1->id, 'status' => 'izin', 'keterangan' => 'acara keluarga'], ['murid_id' => $m2->id, 'status' => 'hadir', 'keterangan' => 'sisa']]]);

        $this->assertDatabaseHas('absensi', ['murid_id' => $m1->id, 'keterangan' => 'acara keluarga']);
        $this->assertDatabaseHas('absensi', ['murid_id' => $m2->id, 'keterangan' => null]);
    }

    public function test_absensi_hari_lampau_boleh_tetapi_masa_depan_ditolak(): void
    {
        [$akun, , $m1] = $this->kelasDenganDuaMurid();
        $kemarin = Carbon::yesterday()->toDateString();

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $kemarin, 'items' => [['murid_id' => $m1->id, 'status' => 'hadir']]])->assertRedirect();
        $this->assertDatabaseHas('absensi', ['murid_id' => $m1->id, 'tanggal' => $kemarin]);

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => Carbon::tomorrow()->toDateString(), 'items' => [['murid_id' => $m1->id, 'status' => 'hadir']]])->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('absensi', 1);
    }

    public function test_validasi_absensi(): void
    {
        [$akun, , $m1] = $this->kelasDenganDuaMurid();
        $tanggal = $this->hariIni();

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $tanggal, 'items' => [['murid_id' => $m1->id, 'status' => 'terlambat']]])->assertSessionHasErrors('items.0.status');
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $tanggal, 'items' => [['murid_id' => $m1->id]]])->assertSessionHasErrors('items.0.status');
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $tanggal, 'items' => []])->assertSessionHasErrors('items');
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => 'kemarin', 'items' => [['murid_id' => $m1->id, 'status' => 'hadir']]])->assertSessionHasErrors('tanggal');
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $tanggal, 'items' => [['murid_id' => $m1->id, 'status' => 'hadir'], ['murid_id' => $m1->id, 'status' => 'alpa']]])->assertSessionHasErrors();
        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $tanggal, 'items' => [['murid_id' => $m1->id, 'status' => 'izin', 'keterangan' => str_repeat('a', 256)]]])->assertSessionHasErrors('items.0.keterangan');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_guru_tidak_bisa_mencatat_absensi_murid_kelas_lain(): void
    {
        [$akunA, , $mA] = $this->kelasDenganDuaMurid('Guru A');
        [, , $mB] = $this->kelasDenganDuaMurid('Guru B');

        $this->actingAs($akunA)->post('/guru/absensi', ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => $mA->id, 'status' => 'hadir'], ['murid_id' => $mB->id, 'status' => 'hadir']]])->assertForbidden();

        $this->assertDatabaseCount('absensi', 0); // tidak ada yang tersimpan, termasuk murid kelas sendiri
    }

    public function test_murid_nonaktif_tidak_bisa_diabsen(): void
    {
        [$akun, $kelas] = $this->kelasDenganDuaMurid();
        $nonaktif = $this->buatMurid($kelas, null, ['status' => 'nonaktif']);

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => $nonaktif->id, 'status' => 'hadir']]])->assertForbidden();
        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_layar_absensi_tersimpan_dan_kartu_dasbor_guru(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();

        $this->actingAs($akun)->get('/guru/kelas-saya')->assertInertia(fn (Assert $p) => $p->where('absensi.status', 'belum'));
        $this->actingAs($akun)->get('/guru/absensi/tersimpan?tanggal=' . $this->hariIni())->assertRedirect(); // belum ada data: kembali ke form

        $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => $this->hariIni(), 'items' => [['murid_id' => $m1->id, 'status' => 'hadir'], ['murid_id' => $m2->id, 'status' => 'alpa']]]);

        $this->actingAs($akun)->get('/guru/absensi/tersimpan?tanggal=' . $this->hariIni())->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Guru/AbsensiTersimpan')->where('ringkasan.hadir', 1)->where('ringkasan.alpa', 1)->where('ringkasan.total', 2)->has('tidakHadir', 1));

        $this->actingAs($akun)->get('/guru/kelas-saya')->assertInertia(fn (Assert $p) => $p->where('absensi.status', 'sudah')->where('absensi.hitung.hadir', 1));
    }

    public function test_murid_perlu_perhatian_bila_alpa_dua_kali_atau_nilai_di_bawah_kkm(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();
        $materi = $this->buatMateri();

        foreach ([1, 2] as $mundur) {
            $this->actingAs($akun)->post('/guru/absensi', ['tanggal' => Carbon::today()->subDays($mundur)->toDateString(), 'items' => [['murid_id' => $m1->id, 'status' => 'alpa'], ['murid_id' => $m2->id, 'status' => 'hadir']]]);
        }
        Nilai::create(['murid_id' => $m2->id, 'materi_id' => $materi->id, 'jenis_penilaian' => 'harian', 'nilai' => 69.99, 'tanggal' => $this->hariIni(), 'dicatat_oleh' => $akun->id]);

        $this->actingAs($akun)->get('/guru/kelas-saya')->assertInertia(fn (Assert $p) => $p->where('jumlahPerluPerhatian', 2));
    }

    // ---------- nilai (UC-11) ----------

    private function dataNilai(array $items, ?int $materiId = null, string $jenis = 'harian'): array
    {
        return ['materi_id' => $materiId ?? $this->buatMateri()->id, 'jenis' => $jenis, 'tanggal' => $this->hariIni(), 'items' => $items];
    }

    public function test_guru_menyimpan_dan_mengubah_nilai_tanpa_menggandakan(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();
        $materi = $this->buatMateri();

        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => 85.5, 'catatan' => 'Iqro 2 halaman 15'], ['murid_id' => $m2->id, 'nilai' => 60]], $materi->id))
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertDatabaseCount('nilai', 2);
        $this->assertDatabaseHas('nilai', ['murid_id' => $m1->id, 'materi_id' => $materi->id, 'jenis_penilaian' => 'harian', 'nilai' => 85.5, 'catatan' => 'Iqro 2 halaman 15', 'dicatat_oleh' => $akun->id]);

        // Koreksi nilai pada kombinasi materi + jenis + tanggal yang sama: diperbarui, bukan ditambah.
        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m2->id, 'nilai' => 75]], $materi->id));
        $this->assertDatabaseCount('nilai', 2);
        $this->assertDatabaseHas('nilai', ['murid_id' => $m2->id, 'nilai' => 75]);

        // Jenis penilaian berbeda = catatan baru.
        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m2->id, 'nilai' => 90]], $materi->id, 'ujian'));
        $this->assertDatabaseCount('nilai', 3);
    }

    public function test_batas_nilai_0_sampai_100(): void
    {
        [$akun, , $m1, $m2] = $this->kelasDenganDuaMurid();

        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => 0], ['murid_id' => $m2->id, 'nilai' => 100]]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('nilai', 2);

        foreach ([100.01, -1, 'abc', ''] as $buruk) {
            $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => $buruk]]))->assertSessionHasErrors('items.0.nilai');
        }
    }

    public function test_validasi_nilai_lainnya(): void
    {
        [$akun, , $m1] = $this->kelasDenganDuaMurid();

        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([]))->assertSessionHasErrors('items');
        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => 80]], 999999))->assertSessionHasErrors('materi_id');
        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => 80]], null, 'kuis'))->assertSessionHasErrors('jenis');
        $this->actingAs($akun)->post('/guru/nilai', ['materi_id' => $this->buatMateri()->id, 'jenis' => 'harian', 'tanggal' => Carbon::tomorrow()->toDateString(), 'items' => [['murid_id' => $m1->id, 'nilai' => 80]]])->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('nilai', 0);
    }

    public function test_guru_tidak_bisa_mencatat_nilai_murid_kelas_lain(): void
    {
        [$akunA, , $mA] = $this->kelasDenganDuaMurid('Guru A');
        [, , $mB] = $this->kelasDenganDuaMurid('Guru B');

        $this->actingAs($akunA)->post('/guru/nilai', $this->dataNilai([['murid_id' => $mA->id, 'nilai' => 80], ['murid_id' => $mB->id, 'nilai' => 80]]))->assertForbidden();
        $this->assertDatabaseCount('nilai', 0);
    }

    public function test_form_nilai_memuat_nilai_yang_sudah_ada_agar_bisa_diubah(): void
    {
        [$akun, , $m1] = $this->kelasDenganDuaMurid();
        $materi = $this->buatMateri();
        $this->actingAs($akun)->post('/guru/nilai', $this->dataNilai([['murid_id' => $m1->id, 'nilai' => 77]], $materi->id));

        $alamat = "/guru/nilai?materi_id={$materi->id}&jenis=harian&tanggal=" . $this->hariIni();
        $this->actingAs($akun)->get($alamat)->assertOk()->assertInertia(function (Assert $p) use ($m1) {
            $p->component('Guru/Nilai')->where('kkm', 70);
            $baris = collect($p->toArray()['props']['murid'])->firstWhere('id', $m1->id);
            $this->assertEquals(77.0, $baris['nilai']);
        });
    }

    public function test_batas_kelulusan_tepat_70(): void
    {
        $this->assertTrue((new Nilai(['nilai' => 70]))->isLulus());
        $this->assertTrue((new Nilai(['nilai' => 100]))->isLulus());
        $this->assertFalse((new Nilai(['nilai' => 69.99]))->isLulus());
        $this->assertFalse((new Nilai(['nilai' => 0]))->isLulus());
    }
}
