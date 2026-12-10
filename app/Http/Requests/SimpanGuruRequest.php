<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('no_hp'))) {
            $this->merge(['no_hp' => NomorWa::normalisasi($this->input('no_hp'))]);
        }
    }

    public function rules(): array
    {
        $guru = $this->route('guru');
        $punyaAkun = $guru && $guru->user_id !== null;
        $buatAkun = ! $punyaAkun && $this->boolean('buat_akun');

        $rules = [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', function ($atribut, $nilai, $gagal) {
                if (! NomorWa::valid($nilai)) {
                    $gagal('Nomor HP belum benar. Tulis nomor seluler Indonesia, contoh: 081234567890.');
                }
            }],
            'alamat' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'buat_akun' => ['nullable', 'boolean'],
        ];

        if ($punyaAkun || $buatAkun) {
            $rules['email'] = ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($guru?->user_id)];
            $rules['password'] = $punyaAkun
                ? ['nullable', 'string', 'min:8', 'max:72']              // kosong = tidak diganti
                : ['required', 'string', 'min:8', 'max:72'];             // akun baru wajib punya kata sandi
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama guru wajib diisi. Ketik nama lengkap guru.',
            'nama.max' => 'Nama terlalu panjang. Persingkat hingga 100 huruf.',
            'alamat.max' => 'Alamat terlalu panjang. Persingkat hingga 500 huruf.',
            'status.required' => 'Pilih status guru: Aktif atau Nonaktif.',
            'status.in' => 'Status harus Aktif atau Nonaktif. Pilih dari daftar.',
            'email.required' => 'Email akun wajib diisi. Guru memakai email ini untuk masuk, contoh: nama@tpq.test.',
            'email.email' => 'Format email belum benar. Pastikan ada tanda @ dan nama domain, contoh: nama@tpq.test.',
            'email.unique' => 'Email ini sudah dipakai akun lain. Gunakan email yang berbeda.',
            'email.max' => 'Email terlalu panjang. Gunakan paling banyak 100 karakter.',
            'password.required' => 'Kata sandi awal wajib diisi. Ketik minimal 8 karakter, atau tekan "Buat otomatis".',
            'password.min' => 'Kata sandi terlalu pendek. Gunakan minimal 8 karakter, atau tekan "Buat otomatis".',
            'password.max' => 'Kata sandi terlalu panjang. Gunakan paling banyak 72 karakter.',
        ];
    }
}
