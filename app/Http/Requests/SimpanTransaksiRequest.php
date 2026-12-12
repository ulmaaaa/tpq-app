<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'integer', 'exists:kategori_transaksi,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih. Pilih jenis transaksi dulu, lalu pilih kategorinya.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan. Pilih kategori dari daftar.',
            'tanggal.required' => 'Tanggal wajib diisi. Pilih tanggal transaksi.',
            'tanggal.date_format' => 'Format tanggal belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan. Pilih hari ini atau tanggal sebelumnya.',
            'nominal.required' => 'Nominal wajib diisi. Ketik jumlah uang dalam angka, contoh: 150000.',
            'nominal.integer' => 'Nominal harus berupa angka bulat tanpa koma, contoh: 150000.',
            'nominal.min' => 'Nominal harus lebih dari 0. Ketik jumlah uang yang benar.',
            'nominal.max' => 'Nominal terlalu besar. Periksa kembali jumlah nolnya.',
            'keterangan.max' => 'Keterangan terlalu panjang. Persingkat hingga 255 huruf.',
        ];
    }
}
