<?php

namespace App\Http\Controllers\Guru;

use App\Models\Absensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiController extends GuruController
{
    private const STATUS = ['hadir', 'izin', 'sakit', 'alpa'];

    /** Form absensi satu kelas untuk satu tanggal (bawaan: hari ini). */
    public function index(Request $request): Response
    {
        $kelas = $this->kelasSaya($request);

        if (! $kelas) {
            return Inertia::render('Guru/Absensi', ['judul' => 'Absensi', 'kelas' => null]);
        }

        $tanggal = $this->tanggalDipilih($request);
        $murid = $this->muridAktif($kelas);

        $tercatat = Absensi::where('kelas_id', $kelas->id)
            ->where('tanggal', $tanggal->toDateString())
            ->get()
            ->keyBy('murid_id');

        return Inertia::render('Guru/Absensi', [
            'judul' => 'Absensi',
            'kelas' => ['id' => $kelas->id, 'nama_kelas' => $kelas->nama_kelas],
            'tanggal' => $tanggal->format('Y-m-d'),
            'hariIni' => now()->format('Y-m-d'),
            'sudahDiisi' => $tercatat->isNotEmpty(),
            'murid' => $murid->map(fn ($m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'nis' => $m->nis,
                'status' => $tercatat->get($m->id)?->status,
                'keterangan' => $tercatat->get($m->id)?->keterangan,
            ])->values(),
        ]);
    }

    /** Simpan absensi. Disimpan ulang pada tanggal yang sama = memperbarui, bukan dobel. */
    public function store(Request $request): RedirectResponse
    {
        $kelas = $this->kelasWajib($request);

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.murid_id' => ['required', 'integer', 'distinct'],
            'items.*.status' => ['required', Rule::in(self::STATUS)],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal absensi wajib dipilih.',
            'tanggal.date_format' => 'Format tanggal belum benar. Pilih tanggal lewat kotak tanggal.',
            'tanggal.before_or_equal' => 'Tanggal absensi tidak boleh di masa depan. Pilih hari ini atau tanggal sebelumnya.',
            'items.required' => 'Tidak ada data murid yang dikirim. Muat ulang halaman, lalu coba lagi.',
            'items.*.status.required' => 'Ada murid yang belum dipilih statusnya. Pilih Hadir, Izin, Sakit, atau Alpa untuk setiap murid.',
            'items.*.status.in' => 'Status absensi harus salah satu dari Hadir, Izin, Sakit, atau Alpa.',
            'items.*.keterangan.max' => 'Keterangan terlalu panjang. Persingkat hingga 255 huruf.',
            'items.*.murid_id.distinct' => 'Ada murid yang terkirim dua kali. Muat ulang halaman, lalu coba lagi.',
        ]);

        // Pastikan semua murid yang dikirim benar-benar murid aktif di kelas guru ini.
        $idSah = $this->muridAktif($kelas)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($data['items'] as $item) {
            if (! in_array((int) $item['murid_id'], $idSah, true)) {
                abort(403, 'Anda hanya boleh mencatat absensi murid di kelas Anda.');
            }
        }

        DB::transaction(function () use ($data, $kelas, $request) {
            foreach ($data['items'] as $item) {
                Absensi::updateOrCreate(
                    ['murid_id' => $item['murid_id'], 'tanggal' => $data['tanggal']],
                    [
                        'kelas_id' => $kelas->id,
                        'status' => $item['status'],
                        'keterangan' => $item['status'] === 'hadir' ? null : ($item['keterangan'] ?? null),
                        'dicatat_oleh' => $request->user()->id,
                    ],
                );
            }
        });

        return redirect('/guru/absensi/tersimpan?' . http_build_query(['tanggal' => $data['tanggal']]));
    }

    /** Layar konfirmasi "Absensi tersimpan" beserta ringkasannya. */
    public function tersimpan(Request $request): Response|RedirectResponse
    {
        $kelas = $this->kelasWajib($request);
        $tanggal = $this->tanggalDipilih($request);

        $tercatat = Absensi::where('kelas_id', $kelas->id)
            ->where('tanggal', $tanggal->toDateString())
            ->with('murid:id,nama')
            ->get();

        if ($tercatat->isEmpty()) {
            return redirect('/guru/absensi?' . http_build_query(['tanggal' => $tanggal->format('Y-m-d')]));
        }

        $ringkasan = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        foreach ($tercatat as $a) {
            $ringkasan[$a->status]++;
        }

        return Inertia::render('Guru/AbsensiTersimpan', [
            'judul' => 'Absensi tersimpan',
            'kelas' => ['id' => $kelas->id, 'nama_kelas' => $kelas->nama_kelas],
            'tanggal' => $tanggal->format('Y-m-d'),
            'ringkasan' => $ringkasan + ['total' => $tercatat->count()],
            'tidakHadir' => $tercatat
                ->where('status', '!=', 'hadir')
                ->sortBy(fn ($a) => $a->murid->nama)
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'nama' => $a->murid->nama,
                    'status' => $a->status,
                    'keterangan' => $a->keterangan,
                ])
                ->values(),
        ]);
    }
}
