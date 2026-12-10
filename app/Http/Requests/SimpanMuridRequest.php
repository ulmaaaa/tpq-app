<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanMuridRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $wali = $this->input('wali');

        if (is_array($wali) && isset($wali['no_wa']) && is_string($wali['no_wa'])) {
            $wali['no_wa'] = NomorWa::normalisasi($wali['no_wa']);
            $this->merge(['wali' => $wali]);
        }
    }

    public function rules(): array
    {
        $murid = $this->route('murid');

        return [
            'nis' => ['required', 'string', 'max:20', Rule::unique('murid', 'nis')->ignore($murid?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif', 'lulus'])],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],

            // Wali: pilih yang sudah ada, atau buat baru sekaligus.
            // 'ubah' (mengubah data wali yang sekarang) hanya berlaku saat mengubah murid yang sudah ada.
            'wali_mode' => ['required', Rule::in($murid ? ['pilih', 'baru', 'ubah'] : ['pilih', 'baru'])],
            'wali_murid_id' => ['required_if:wali_mode,pilih', 'nullable', 'integer', 'exists:wali_murid,id'],
            'wali.nama' => ['required_if:wali_mode,baru,ubah', 'nullable', 'string', 'max:100'],
            'wali.hubungan' => ['required_if:wali_mode,baru,ubah', 'nullable', Rule::in(['ayah', 'ibu', 'wali'])],
            'wali.no_wa' => ['required_if:wali_mode,baru,ubah', 'nullable', 'string', function ($atribut, $nilai, $gagal) {
                if ($nilai !== null && ! NomorWa::valid($nilai)) {
                    $gagal('Nomor WhatsApp belum benar. Tulis nomor seluler Indonesia, contoh: 081234567890.');
                }
            }],
            'wali.alamat' => ['nullable', 'string', 'max:500'],
            'wali.pekerjaan' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi. Gunakan nomor yang disarankan atau ketik nomor lain.',
            'nis.unique' => 'NIS ini sudah dipakai murid lain. Ganti dengan NIS yang belum dipakai.',
            'nis.max' => 'NIS terlalu panjang. Gunakan paling banyak 20 karakter.',
            'nama.required' => 'Nama murid wajib diisi. Ketik nama lengkap murid.',
            'nama.max' => 'Nama terlalu panjang. Persingkat hingga 100 huruf.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin: Laki-laki atau Perempuan.',
            'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki atau Perempuan. Pilih dari daftar.',
            'tanggal_lahir.date_format' => 'Format tanggal lahir belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini. Periksa kembali tanggalnya.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi. Pilih tanggal murid mulai belajar.',
            'tanggal_masuk.date_format' => 'Format tanggal masuk belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal_masuk.before_or_equal' => 'Tanggal masuk tidak boleh di masa depan. Pilih hari ini atau sebelumnya.',
            'status.required' => 'Pilih status murid: Aktif, Nonaktif, atau Lulus.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan. Pilih kelas dari daftar.',
            'wali_mode.required' => 'Pilih cara mengisi wali: ubah wali saat ini, pilih wali lain, atau tambah wali baru.',
            'wali_mode.in' => 'Pilihan wali tidak dikenal. Pilih salah satu dari pilihan yang tersedia.',
            'wali_murid_id.required_if' => 'Wali murid wajib dipilih. Pilih dari daftar, atau pilih "Tambah wali baru".',
            'wali_murid_id.exists' => 'Wali yang dipilih tidak ditemukan. Pilih wali dari daftar.',
            'alamat.max' => 'Alamat terlalu panjang. Persingkat hingga 500 huruf.',
            'wali.nama.required_if' => 'Nama wali wajib diisi. Ketik nama lengkap wali.',
            'wali.hubungan.required_if' => 'Pilih hubungan wali: Ayah, Ibu, atau Wali.',
            'wali.no_wa.required_if' => 'Nomor WhatsApp wali wajib diisi. Contoh: 081234567890.',
        ];
    }
}
