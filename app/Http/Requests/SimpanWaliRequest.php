<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanWaliRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('no_wa'))) {
            $this->merge(['no_wa' => NomorWa::normalisasi($this->input('no_wa'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'hubungan' => ['required', Rule::in(['ayah', 'ibu', 'wali'])],
            'no_wa' => ['required', 'string', function ($atribut, $nilai, $gagal) {
                if (! NomorWa::valid($nilai)) {
                    $gagal('Nomor WhatsApp belum benar. Tulis nomor seluler Indonesia, contoh: 081234567890.');
                }
            }],
            'alamat' => ['nullable', 'string', 'max:500'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wali wajib diisi. Ketik nama lengkap wali.',
            'nama.max' => 'Nama terlalu panjang. Persingkat hingga 100 huruf.',
            'hubungan.required' => 'Pilih hubungan wali dengan murid: Ayah, Ibu, atau Wali.',
            'hubungan.in' => 'Hubungan harus Ayah, Ibu, atau Wali. Pilih dari daftar.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi karena dipakai untuk mengirim pengumuman. Contoh: 081234567890.',
            'alamat.max' => 'Alamat terlalu panjang. Persingkat hingga 500 huruf.',
            'pekerjaan.max' => 'Pekerjaan terlalu panjang. Persingkat hingga 100 huruf.',
        ];
    }
}
