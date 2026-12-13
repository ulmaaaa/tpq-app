<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:1000'],
            'sasaran' => ['required', Rule::in(['semua', 'kelas'])],
            'kelas_id' => ['required_if:sasaran,kelas', 'nullable', 'integer', 'exists:kelas,id'],
            'lanjut' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi. Tulis judul singkat, contoh: Jadwal Ujian Kenaikan Jilid.',
            'judul.max' => 'Judul terlalu panjang. Persingkat hingga 150 huruf.',
            'isi.required' => 'Isi pesan wajib diisi. Tulis pengumuman yang ingin disampaikan kepada wali.',
            'isi.max' => 'Isi pesan terlalu panjang. Persingkat hingga 1000 huruf agar mudah dibuka di WhatsApp.',
            'sasaran.required' => 'Pilih sasaran pesan: semua wali atau wali kelas tertentu.',
            'sasaran.in' => 'Sasaran harus "Semua wali" atau "Kelas tertentu". Pilih salah satu.',
            'kelas_id.required_if' => 'Pilih kelas tujuan pesan ini.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan. Pilih kelas dari daftar.',
        ];
    }
}
