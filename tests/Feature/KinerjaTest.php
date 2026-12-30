<?php

namespace Tests\Feature;

use App\Models\Murid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * NF-04 (sisi server): halaman utama dengan data sebanyak data uji (104 murid) harus cepat.
 * Yang diukur di sini HANYA waktu pemrosesan server (tanpa jaringan 4G dan tanpa peramban);
 * pengukuran utuh NF-04 dilakukan terpisah dengan Lighthouse pada versi produksi.
 *
 * Jalankan sendiri dan lihat waktunya:   php artisan test --filter=KinerjaTest
 */
#[Group('kinerja')]
class KinerjaTest extends TestCase
{
    use RefreshDatabase;

    /** Batas wajar pemrosesan server per halaman. Anggaran 3 detik (NF-04) masih harus memuat jaringan dan tampilan. */
    private const BATAS_MS = 1000;

    public function test_halaman_utama_diproses_server_dalam_batas_waktu_dengan_data_seeder(): void
    {
        $this->seed();
        $this->assertSame(104, Murid::count(), 'Data uji harus berisi 104 murid (DatabaseSeeder).');

        $admin = User::where('role', 'admin')->firstOrFail();
        $kepala = User::where('role', 'kepala')->firstOrFail();
        $guru = User::where('email', 'rina@tpq.test')->firstOrFail();

        $halaman = [
            [$admin, '/admin/dashboard'], [$admin, '/admin/murid'], [$admin, '/admin/wali-murid'], [$admin, '/admin/guru'], [$admin, '/admin/guru/kelas'],
            [$admin, '/admin/keuangan'], [$admin, '/admin/penjualan'], [$admin, '/admin/broadcast'], [$admin, '/admin/kalender'],
            [$guru, '/guru/kelas-saya'], [$guru, '/guru/absensi'], [$guru, '/guru/nilai'],
            [$kepala, '/kepala/dashboard'], [$kepala, '/kepala/laporan'], [$kepala, '/kepala/laporan/penjualan'], [$kepala, '/kepala/laporan/absensi'], [$kepala, '/kepala/laporan/nilai'],
        ];

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk(); // pemanasan: pemuatan kelas pertama kali tidak diukur

        fwrite(STDERR, "\n  Waktu pemrosesan server (104 murid), batas " . self::BATAS_MS . " ms\n");

        foreach ($halaman as [$user, $url]) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $mulai = hrtime(true);
            $respons = $this->actingAs($user)->get($url);
            $ms = (hrtime(true) - $mulai) / 1e6;

            $jumlahQuery = count(DB::getQueryLog());
            DB::disableQueryLog();

            fwrite(STDERR, sprintf("  %-34s %7.1f ms  %3d query\n", $url, $ms, $jumlahQuery));

            $respons->assertOk();
            $this->assertLessThan(self::BATAS_MS, $ms, "{$url} diproses {$ms} ms, melebihi batas " . self::BATAS_MS . ' ms');
        }
    }
}
