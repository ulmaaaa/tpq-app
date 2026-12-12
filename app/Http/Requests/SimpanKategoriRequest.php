<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $kategori = $this->route('kategori');

        return [
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('kategori_transaksi', 'nama_kategori')
                    ->where('jenis', $this->input('jenis'))
                    ->ignore($kategori?->id),
            ],
            'jenis' => ['required', Rule::in(['pemasukan', 'pengeluaran']), function ($atribut, $nilai, $gagal) use ($kategori) {
                // Mengubah jenis kategori yang sudah dipakai akan mengacaukan laporan lama.
                if ($kategori && $kategori->jenis !== $nilai && $kategori->transaksi()->exists()) {
                    $gagal('Jenis kategori tidak bisa diubah karena sudah dipakai transaksi. Buat kategori baru dengan jenis yang diinginkan.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi. Contoh: Infaq Bulanan.',
            'nama_kategori.max' => 'Nama kategori terlalu panjang. Persingkat hingga 100 huruf.',
            'nama_kategori.unique' => 'Nama kategori ini sudah ada pada jenis yang sama. Gunakan nama lain.',
            'jenis.required' => 'Pilih jenis kategori: Pemasukan atau Pengeluaran.',
            'jenis.in' => 'Jenis harus Pemasukan atau Pengeluaran. Pilih dari daftar.',
        ];
    }
}
