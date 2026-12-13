<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nama_pembeli' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.produk_id' => ['required', 'integer', 'distinct', 'exists:produk,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal wajib diisi. Pilih tanggal penjualan.',
            'tanggal.date_format' => 'Format tanggal belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan. Pilih hari ini atau tanggal sebelumnya.',
            'nama_pembeli.max' => 'Nama pembeli terlalu panjang. Persingkat hingga 100 huruf.',
            'items.required' => 'Belum ada barang. Tambahkan minimal satu barang yang dijual.',
            'items.min' => 'Belum ada barang. Tambahkan minimal satu barang yang dijual.',
            'items.max' => 'Terlalu banyak baris barang dalam satu penjualan. Pecah menjadi dua penjualan.',
            'items.*.produk_id.required' => 'Pilih barang untuk baris ini.',
            'items.*.produk_id.distinct' => 'Barang ini terpilih dua kali. Gabungkan jumlahnya dalam satu baris.',
            'items.*.produk_id.exists' => 'Barang tidak ditemukan. Muat ulang halaman, lalu pilih lagi.',
            'items.*.jumlah.required' => 'Jumlah wajib diisi. Ketik angka, contoh: 2.',
            'items.*.jumlah.integer' => 'Jumlah harus berupa angka bulat, contoh: 2.',
            'items.*.jumlah.min' => 'Jumlah minimal 1. Hapus baris ini bila barangnya tidak jadi dijual.',
            'items.*.jumlah.max' => 'Jumlah terlalu besar. Periksa kembali angkanya.',
        ];
    }
}
