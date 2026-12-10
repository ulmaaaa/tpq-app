<?php

namespace App\Support;

/**
 * Nomor WhatsApp disimpan dalam format lokal 08xxxxxxxxxx.
 * Untuk tautan wa.me (M6), nomor diubah ke format internasional tanpa plus: 628xxxxxxxxxx.
 */
class NomorWa
{
    /** "+62 812-3456-7890", "6281234567890", "0812 3456 7890" -> "081234567890" */
    public static function normalisasi(string $nomor): string
    {
        $bersih = preg_replace('/[^0-9+]/', '', $nomor);

        if (str_starts_with($bersih, '+62')) {
            $bersih = '0' . substr($bersih, 3);
        } elseif (str_starts_with($bersih, '62')) {
            $bersih = '0' . substr($bersih, 2);
        }

        return str_replace('+', '', $bersih);
    }

    /** Nomor seluler Indonesia: diawali 08, total 10 sampai 13 digit. */
    public static function valid(string $nomor): bool
    {
        return (bool) preg_match('/^08[0-9]{8,11}$/', $nomor);
    }

    /** Untuk bagian nomor pada tautan wa.me. */
    public static function untukTautan(string $nomor): string
    {
        $lokal = self::normalisasi($nomor);

        return str_starts_with($lokal, '0') ? '62' . substr($lokal, 1) : $lokal;
    }

    public static function tautan(string $nomor, string $pesan = ''): string
    {
        $url = 'https://wa.me/' . self::untukTautan($nomor);

        return $pesan === '' ? $url : $url . '?text=' . rawurlencode($pesan);
    }
}
