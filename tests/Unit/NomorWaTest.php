<?php

namespace Tests\Unit;

use App\Support\NomorWa;
use PHPUnit\Framework\TestCase;

class NomorWaTest extends TestCase
{
    public function test_berbagai_penulisan_diseragamkan_ke_format_lokal(): void
    {
        foreach (['+62 812-3456-7890', '6281234567890', '0812 3456 7890', '081234567890', '+6281234567890'] as $masuk) {
            $this->assertSame('081234567890', NomorWa::normalisasi($masuk), $masuk);
        }
    }

    public function test_validasi_nomor_seluler_indonesia_10_sampai_13_digit(): void
    {
        $this->assertTrue(NomorWa::valid('081234567890'));
        $this->assertTrue(NomorWa::valid('0812345678'));      // 10 digit
        $this->assertTrue(NomorWa::valid('0812345678901'));   // 13 digit

        foreach (['0812', '12345', '07123456789', '08123456789012', '', 'abc'] as $buruk) {
            $this->assertFalse(NomorWa::valid(NomorWa::normalisasi($buruk)), $buruk);
        }
    }

    public function test_tautan_wa_me_memakai_format_internasional_dan_pesan_terkode(): void
    {
        $this->assertSame('6281234567890', NomorWa::untukTautan('081234567890'));
        $this->assertSame('6281234567890', NomorWa::untukTautan('+62 812-3456-7890'));
        $this->assertSame('https://wa.me/6281234567890', NomorWa::tautan('0812-3456-7890'));
        $this->assertSame('https://wa.me/6281234567890?text=Halo%2C%20ini%20pengumuman%20TPQ', NomorWa::tautan('0812-3456-7890', 'Halo, ini pengumuman TPQ'));
    }
}
