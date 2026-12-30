<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // PENGAMAN: uji memakai RefreshDatabase yang MENGHAPUS seluruh tabel. Jalankan hanya bila database
        // yang dipakai berakhiran "_test". Dicek SEBELUM aplikasi dimulai, jadi data tpq_app tidak mungkin tersentuh.
        $nama = (string) ($_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? (getenv('DB_DATABASE') ?: ''));

        if (! str_ends_with($nama, '_test')) {
            throw new \RuntimeException(
                "Uji dihentikan demi keamanan: database '{$nama}' bukan database uji (namanya harus berakhiran _test). "
                . 'Pastikan berkas phpunit.xml dari paket M8a sudah dipasang, lalu buat database tpq_app_test.',
            );
        }

        parent::setUp();

        // Uji tidak membutuhkan hasil "npm run build".
        $this->withoutVite();
    }
}
