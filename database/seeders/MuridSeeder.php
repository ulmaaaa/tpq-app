<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\WaliMurid;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MuridSeeder extends Seeder
{
    private array $depanLaki = [
        'Muhammad', 'Ahmad', 'Abdullah', 'Rizky', 'Fajar', 'Dimas', 'Bagas', 'Ilham',
        'Naufal', 'Zidan', 'Farhan', 'Yusuf', 'Hafidz', 'Arkan', 'Raka', 'Fikri',
        'Alif', 'Daffa', 'Hilmi', 'Irfan', 'Kholid', 'Luthfi', 'Maulana', 'Nashir', 'Salman',
    ];

    private array $depanPerempuan = [
        'Aisyah', 'Zahra', 'Nabila', 'Fatimah', 'Salsabila', 'Khansa', 'Alya', 'Najwa',
        'Syifa', 'Amira', 'Aulia', 'Hanifah', 'Inayah', 'Kamila', 'Latifah', 'Maryam',
        'Naila', 'Qonita', 'Rahma', 'Safira', 'Tsabita', 'Umaira', 'Wafa', 'Zulfa', 'Dinda',
    ];

    private array $belakang = [
        'Saputra', 'Wijaya', 'Pratama', 'Hidayat', 'Nugroho', 'Ramadhan', 'Santoso', 'Kurniawan',
        'Setiawan', 'Firmansyah', 'Hakim', 'Maulana', 'Putri', 'Lestari', 'Wulandari', 'Anggraini',
        'Rahmawati', 'Safitri', 'Azzahra', 'Fadhilah', 'Utami', 'Permata', 'Cahyani', 'Nurhaliza', 'Sari',
    ];

    private array $pekerjaan = [
        'Wiraswasta', 'Pedagang', 'Karyawan Swasta', 'Petani', 'Guru', 'Buruh', 'Ibu Rumah Tangga',
    ];

    private array $dipakaiMurid = [];
    private array $dipakaiWali = [];

    public function run(): void
    {
        // Angka acak dibuat tetap (seed) agar data contoh selalu sama setiap kali dijalankan.
        mt_srand(2026);

        $contohMurid = [
            ['Aisyah Putri', 'P'],
            ['Muhammad Rafi', 'L'],
            ['Ahmad Fauzan', 'L'],
            ['Zahra Aulia', 'P'],
            ['Abdullah Hasan', 'L'],
            ['Nabila Safitri', 'P'],
            ['Fatimah Azzahra', 'P'],
            ['Rizky Pratama', 'L'],
        ];

        $contohWali = [
            ['Hendra Saputra', 'ayah'],
            ['Lestari Wulandari', 'ibu'],
            ['Fauzi Rahman', 'ayah'],
            ['Dewi Anggraini', 'ibu'],
            ['Ismail Hakim', 'ayah'],
            ['Yuliana Sari', 'ibu'],
            ['Siti Nurjanah', 'ibu'],
            ['Agus Prasetyo', 'ayah'],
        ];

        // Jumlah murid per kelas (total 104). Jilid 2 Kelas A berisi 24 murid sesuai prototipe.
        $kapasitas = [
            'Jilid 2 Kelas A' => 24,
            'Iqro 1' => 14,
            'Iqro 2' => 14,
            'Jilid 1' => 13,
            'Jilid 3' => 13,
            "Al-Qur'an 1" => 13,
            "Al-Qur'an 2" => 13,
        ];

        $kelas = Kelas::all()->keyBy('nama_kelas');

        $urut = 0;          // nomor urut murid (untuk NIS)
        $acak = 0;          // hitungan murid yang namanya dibuat acak
        $waliTerakhir = null;

        foreach ($kapasitas as $namaKelas => $jumlah) {
            for ($n = 0; $n < $jumlah; $n++) {
                $urut++;

                if ($namaKelas === 'Jilid 2 Kelas A' && $n < count($contohMurid)) {
                    [$nama, $jk] = $contohMurid[$n];
                    [$namaWali, $hubungan] = $contohWali[$n];
                    $this->dipakaiMurid[$nama] = true;
                    $wali = $this->buatWali($namaWali, $hubungan);
                } else {
                    $acak++;
                    $jk = mt_rand(0, 1) === 1 ? 'L' : 'P';
                    $nama = $this->namaUnik($jk === 'L' ? $this->depanLaki : $this->depanPerempuan, $this->dipakaiMurid);

                    if ($acak % 13 === 0 && $waliTerakhir !== null) {
                        // Setiap murid acak ke-13 dijadikan adik dari murid sebelumnya (wali yang sama),
                        // supaya ada contoh satu wali dengan dua anak.
                        $wali = $waliTerakhir;
                    } else {
                        $hubungan = $this->hubunganAcak();
                        $depan = $hubungan === 'ibu' ? $this->depanPerempuan : $this->depanLaki;
                        $namaWali = $this->namaUnik($depan, $this->dipakaiWali);
                        $wali = $this->buatWali($namaWali, $hubungan);
                    }
                    $waliTerakhir = $wali;
                }

                $tahunMasuk = mt_rand(2023, 2026);
                $tahunLahir = mt_rand(2013, min(2020, $tahunMasuk - 5));

                Murid::create([
                    'nis' => $tahunMasuk . str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
                    'nama' => $nama,
                    'jenis_kelamin' => $jk,
                    'tempat_lahir' => null,
                    'tanggal_lahir' => Carbon::create($tahunLahir, mt_rand(1, 12), mt_rand(1, 28))->toDateString(),
                    'alamat' => $wali->alamat,
                    'tanggal_masuk' => Carbon::create($tahunMasuk, 7, 1)->toDateString(),
                    'status' => 'aktif',
                    'wali_murid_id' => $wali->id,
                    'kelas_id' => $kelas[$namaKelas]->id,
                ]);
            }
        }
    }

    private function buatWali(string $nama, string $hubungan): WaliMurid
    {
        $this->dipakaiWali[$nama] = true;

        return WaliMurid::create([
            'nama' => $nama,
            'hubungan' => $hubungan,
            'no_wa' => '08' . mt_rand(11, 99) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
            'alamat' => 'Jl. Melati No. ' . mt_rand(1, 60),
            'pekerjaan' => $this->pekerjaan[mt_rand(0, count($this->pekerjaan) - 1)],
        ]);
    }

    private function hubunganAcak(): string
    {
        $angka = mt_rand(1, 100);

        if ($angka <= 55) {
            return 'ayah';
        }

        return $angka <= 95 ? 'ibu' : 'wali';
    }

    private function namaUnik(array $depan, array &$dipakai): string
    {
        do {
            $nama = $depan[mt_rand(0, count($depan) - 1)] . ' ' . $this->belakang[mt_rand(0, count($this->belakang) - 1)];
        } while (isset($dipakai[$nama]));

        $dipakai[$nama] = true;

        return $nama;
    }
}
