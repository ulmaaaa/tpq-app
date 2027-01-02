<?php

namespace App\Http\Controllers\Guru;

use App\Models\Materi;
use App\Models\Nilai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends GuruController
{
    private const JENIS = ['harian', 'ujian', 'hafalan'];

    /**
     * Form nilai satu kelas untuk kombinasi materi + jenis + tanggal.
     * Nilai yang sudah pernah dicatat untuk kombinasi itu terisi otomatis, sehingga bisa diubah (F-07).
     */
    public function index(Request $request): Response
    {
        $kelas = $this->kelasSaya($request);

        if (! $kelas) {
            return Inertia::render('Guru/Nilai', ['judul' => 'Nilai', 'kelas' => null]);
        }

        $daftarMateri = Materi::orderBy('id')->get(['id', 'nama_materi']);

        $materiId = (int) $request->query('materi_id', 0);
        if (! $daftarMateri->contains('id', $materiId)) {
            $materiId = (int) ($daftarMateri->first()->id ?? 0);
        }

        $jenis = $request->query('jenis');
        if (! in_array($jenis, self::JENIS, true)) {
            $jenis = 'harian';
        }

        $tanggal = $this->tanggalDipilih($request);
        $murid = $this->muridAktif($kelas);

        $sudahAda = Nilai::where('materi_id', $materiId)
            ->where('jenis_penilaian', $jenis)
            ->where('tanggal', $tanggal->toDateString())
            ->whereIn('murid_id', $murid->pluck('id'))
            ->get()
            ->keyBy('murid_id');

        return Inertia::render('Guru/Nilai', [
            'judul' => 'Nilai',
            'kelas' => ['id' => $kelas->id, 'nama_kelas' => $kelas->nama_kelas],
            'materi' => $daftarMateri,
            'jenisList' => self::JENIS,
            'filter' => [
                'materi_id' => $materiId,
                'jenis' => $jenis,
                'tanggal' => $tanggal->format('Y-m-d'),
            ],
            'hariIni' => now()->format('Y-m-d'),
            'kkm' => Nilai::KKM,
            'murid' => $murid->map(fn ($m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'nis' => $m->nis,
                'nilai' => $sudahAda->has($m->id) ? (float) $sudahAda->get($m->id)->nilai : null,
                'catatan' => $sudahAda->get($m->id)?->catatan,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kelas = $this->kelasWajib($request);

        $data = $request->validate([
            'materi_id' => ['required', 'integer', 'exists:materi,id'],
            'jenis' => ['required', Rule::in(self::JENIS)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.murid_id' => ['required', 'integer', 'distinct'],
            'items.*.nilai' => ['required', 'numeric', 'between:0,100'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'materi_id.required' => 'Pilih materi terlebih dahulu.',
            'materi_id.exists' => 'Materi yang dipilih tidak ditemukan. Muat ulang halaman, lalu pilih lagi.',
            'jenis.required' => 'Pilih jenis penilaian terlebih dahulu.',
            'jenis.in' => 'Jenis penilaian harus Harian, Ujian, atau Hafalan.',
            'tanggal.before_or_equal' => 'Tanggal nilai tidak boleh di masa depan. Pilih hari ini atau tanggal sebelumnya.',
            'items.required' => 'Belum ada nilai yang diisi. Isi nilai minimal satu murid.',
            'items.min' => 'Belum ada nilai yang diisi. Isi nilai minimal satu murid.',
            'items.*.nilai.required' => 'Ada nilai yang kosong. Isi angka 0 sampai 100.',
            'items.*.nilai.numeric' => 'Nilai harus berupa angka, contoh: 85 atau 85,5.',
            'items.*.nilai.between' => 'Nilai harus antara 0 sampai 100. Perbaiki angka yang di luar rentang itu.',
            'items.*.catatan.max' => 'Catatan terlalu panjang. Persingkat hingga 255 huruf.',
        ]);

        $idSah = $this->muridAktif($kelas)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($data['items'] as $item) {
            if (! in_array((int) $item['murid_id'], $idSah, true)) {
                abort(403, 'Anda hanya boleh mencatat nilai murid di kelas Anda.');
            }
        }

        DB::transaction(function () use ($data, $request) {
            foreach ($data['items'] as $item) {
                Nilai::updateOrCreate(
                    [
                        'murid_id' => $item['murid_id'],
                        'materi_id' => $data['materi_id'],
                        'jenis_penilaian' => $data['jenis'],
                        'tanggal' => $data['tanggal'],
                    ],
                    [
                        'nilai' => $item['nilai'],
                        'catatan' => $item['catatan'] ?? null,
                        'dicatat_oleh' => $request->user()->id,
                    ],
                );
            }
        });

        $materi = Materi::find($data['materi_id'])->nama_materi;
        $jumlah = count($data['items']);

        return redirect('/guru/nilai?' . http_build_query([
            'materi_id' => $data['materi_id'],
            'jenis' => $data['jenis'],
            'tanggal' => $data['tanggal'],
        ]))->with('sukses', "Nilai {$materi} untuk {$jumlah} murid berhasil disimpan.");
    }
}
