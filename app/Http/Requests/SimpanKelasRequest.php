<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $kelas = $this->route('kelas');

        return [
            'nama_kelas' => [
                'required', 'string', 'max:50',
                // Nama kelas tidak boleh kembar pada tahun ajaran yang sama.
                Rule::unique('kelas', 'nama_kelas')
                    ->where('tahun_ajaran', $this->input('tahun_ajaran'))
                    ->ignore($kelas?->id),
            ],
            'tahun_ajaran' => ['required', 'string', function ($atribut, $nilai, $gagal) {
                if (! preg_match('#^(\d{4})/(\d{4})$#', $nilai, $m) || (int) $m[2] !== (int) $m[1] + 1) {
                    $gagal('Format tahun ajaran belum benar. Tulis dua tahun berurutan, contoh: 2026/2027.');
                }
            }],
            'guru_id' => [
                'nullable', 'integer',
                Rule::exists('guru', 'id')->where('status', 'aktif'),
                // Satu guru mengampu satu kelas (aturan M3: "Kelas saya").
                Rule::unique('kelas', 'guru_id')->ignore($kelas?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.required' => 'Nama kelas wajib diisi. Contoh: Iqro 1 atau Jilid 2 Kelas A.',
            'nama_kelas.max' => 'Nama kelas terlalu panjang. Persingkat hingga 50 huruf.',
            'nama_kelas.unique' => 'Nama kelas ini sudah dipakai pada tahun ajaran yang sama. Gunakan nama lain, misalnya tambahkan "Kelas B".',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi. Contoh: 2026/2027.',
            'guru_id.exists' => 'Guru yang dipilih tidak ditemukan atau sudah nonaktif. Pilih guru lain dari daftar.',
            'guru_id.unique' => 'Guru ini sudah mengampu kelas lain. Satu guru mengampu satu kelas: pilih guru lain, atau lepaskan dulu guru itu dari kelas yang lain.',
        ];
    }
}
