<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['sometimes', 'required', 'in:ujian,kegiatan,rapat'],
            'jam_mulai' => ['nullable', 'required_with:jam_selesai', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.in' => 'Jenis belum sesuai. Pilih Ujian, Kegiatan, atau Rapat.',
            'jenis.required' => 'Jenis wajib dipilih.',
            'jam_mulai.required_with' => 'Isi juga jam mulai, atau kosongkan jam selesai.',
            'jam_mulai.date_format' => 'Format jam mulai belum benar. Contoh: 15:30.',
            'jam_selesai.date_format' => 'Format jam selesai belum benar. Contoh: 17:00.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'judul.required' => 'Judul kegiatan wajib diisi. Contoh: Ujian Kenaikan Jilid.',
            'judul.max' => 'Judul terlalu panjang. Persingkat hingga 150 huruf.',
            'deskripsi.max' => 'Deskripsi terlalu panjang. Persingkat hingga 1000 huruf.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi. Pilih tanggal kegiatan.',
            'tanggal_mulai.date_format' => 'Format tanggal belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai. Ubah tanggal selesai, atau kosongkan bila kegiatan hanya satu hari.',
            'lokasi.max' => 'Lokasi terlalu panjang. Persingkat hingga 150 huruf.',
        ];
    }
}
