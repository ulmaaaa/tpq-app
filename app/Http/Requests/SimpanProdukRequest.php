<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $produk = $this->route('produk');

        return [
            'nama_produk' => ['required', 'string', 'max:100', Rule::unique('produk', 'nama_produk')->ignore($produk?->id)],
            'harga' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi. Contoh: Buku Iqro 1.',
            'nama_produk.max' => 'Nama produk terlalu panjang. Persingkat hingga 100 huruf.',
            'nama_produk.unique' => 'Produk dengan nama ini sudah ada. Gunakan nama lain, atau ubah produk yang sudah ada.',
            'harga.required' => 'Harga wajib diisi. Ketik harga satuan dalam rupiah, contoh: 10000.',
            'harga.integer' => 'Harga harus berupa angka bulat tanpa koma, contoh: 10000.',
            'harga.min' => 'Harga harus lebih dari 0. Ketik harga satuan yang benar.',
            'harga.max' => 'Harga terlalu besar. Periksa kembali jumlah nolnya.',
            'stok.required' => 'Stok wajib diisi. Ketik jumlah barang yang ada, boleh 0.',
            'stok.integer' => 'Stok harus berupa angka bulat, contoh: 25.',
            'stok.min' => 'Stok tidak boleh kurang dari 0.',
            'stok.max' => 'Stok terlalu besar. Periksa kembali angkanya.',
        ];
    }
}
