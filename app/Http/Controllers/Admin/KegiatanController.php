<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKegiatanRequest;
use App\Models\Kegiatan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KegiatanController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Kalender/Form', [
            'judul' => 'Tambah kegiatan',
            'kegiatan' => null,
            'tanggalAwal' => $this->tanggalDariAlamat($request),
        ]);
    }

    public function store(SimpanKegiatanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Kegiatan::create($this->atribut($data) + ['user_id' => $request->user()->id]);

        return redirect($this->halamanBulan($data['tanggal_mulai']))->with('sukses', "Kegiatan {$data['judul']} berhasil ditambahkan.");
    }

    public function edit(Kegiatan $kegiatan): Response
    {
        return Inertia::render('Kalender/Form', [
            'judul' => 'Ubah kegiatan',
            'kegiatan' => [
                'id' => $kegiatan->id,
                'judul' => $kegiatan->judul,
                'jenis' => $kegiatan->jenis,
                'jam_mulai' => $kegiatan->jam_mulai ? substr($kegiatan->jam_mulai, 0, 5) : null,
                'jam_selesai' => $kegiatan->jam_selesai ? substr($kegiatan->jam_selesai, 0, 5) : null,
                'deskripsi' => $kegiatan->deskripsi,
                'tanggal_mulai' => $kegiatan->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $kegiatan->tanggal_selesai?->format('Y-m-d'),
                'lokasi' => $kegiatan->lokasi,
            ],
            'tanggalAwal' => null,
        ]);
    }

    public function update(SimpanKegiatanRequest $request, Kegiatan $kegiatan): RedirectResponse
    {
        $data = $request->validated();

        $kegiatan->update($this->atribut($data));

        return redirect($this->halamanBulan($data['tanggal_mulai']))->with('sukses', "Kegiatan {$data['judul']} berhasil diperbarui.");
    }

    public function destroy(Kegiatan $kegiatan): RedirectResponse
    {
        $judul = $kegiatan->judul;
        $kegiatan->delete();

        return back()->with('sukses', "Kegiatan {$judul} berhasil dihapus.");
    }

    // ---------- bantu ----------

    private function atribut(array $data): array
    {
        return [
            'judul' => $data['judul'],
            'jenis' => $data['jenis'] ?? 'kegiatan',
            'jam_mulai' => $data['jam_mulai'] ?? null,
            'jam_selesai' => $data['jam_selesai'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            'lokasi' => $data['lokasi'] ?? null,
        ];
    }

    /** Setelah menyimpan, tampilkan bulan kegiatan itu agar langsung terlihat. */
    private function halamanBulan(string $tanggal): string
    {
        $tgl = Carbon::createFromFormat('!Y-m-d', $tanggal);

        return $tgl->isSameMonth(Carbon::today())
            ? '/admin/kalender'
            : '/admin/kalender?' . http_build_query(['bulan' => $tgl->format('Y-m')]);
    }

    /** ?tanggal=YYYY-MM-DD (dari klik hari pada kalender) sebagai tanggal awal formulir; tidak sah = hari ini. */
    private function tanggalDariAlamat(Request $request): string
    {
        $teks = $request->query('tanggal');

        if (is_string($teks)) {
            try {
                $tgl = Carbon::createFromFormat('!Y-m-d', $teks);

                if ($tgl->format('Y-m-d') === $teks) {
                    return $teks;
                }
            } catch (\Throwable) {
                // dilewati: pakai hari ini
            }
        }

        return Carbon::today()->format('Y-m-d');
    }
}
