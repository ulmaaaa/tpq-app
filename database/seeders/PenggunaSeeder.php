<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    /** Kata sandi sementara untuk semua akun contoh. Wajib diganti pada pemakaian nyata. */
    private const PASSWORD = 'password123';

    public function run(): void
    {
        User::create([
            'nama' => 'Siti Aminah',
            'email' => 'admin@tpq.test',
            'password' => self::PASSWORD,
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::create([
            'nama' => 'Ustadz Ahmad Fauzi',
            'email' => 'kepala@tpq.test',
            'password' => self::PASSWORD,
            'role' => 'kepala',
            'is_active' => true,
        ]);

        // [nama, email, no_hp]
        $daftarGuru = [
            ['Ustadzah Rina Maulida', 'rina@tpq.test', '081234560001'],
            ['Ustadz Hasan Basri', 'hasan@tpq.test', '081234560002'],
            ['Ustadzah Laila Nur Azizah', 'laila@tpq.test', '081234560003'],
            ['Ustadz Mukhlis Hidayat', 'mukhlis@tpq.test', '081234560004'],
            ['Ustadzah Siti Khotimah', 'khotimah@tpq.test', '081234560005'],
            ['Ustadzah Nur Hidayati', 'nur@tpq.test', '081234560006'],
            ['Ustadz Fahmi Ramadhan', 'fahmi@tpq.test', '081234560007'],
        ];

        foreach ($daftarGuru as [$nama, $email, $noHp]) {
            $user = User::create([
                'nama' => $nama,
                'email' => $email,
                'password' => self::PASSWORD,
                'role' => 'guru',
                'is_active' => true,
            ]);

            Guru::create([
                'user_id' => $user->id,
                'nama' => $nama,
                'no_hp' => $noHp,
                'alamat' => null,
                'status' => 'aktif',
            ]);
        }
    }
}
