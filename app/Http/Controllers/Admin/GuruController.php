<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanGuruRequest;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Nilai;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GuruController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $guru = Guru::query()
            ->with(['user:id,email,is_active', 'kelas:id,nama_kelas,guru_id'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->where(fn ($w) => $w
                    ->where('nama', 'like', $like)
                    ->orWhere('no_hp', 'like', $like)
                    ->orWhereHas('user', fn ($x) => $x->where('email', 'like', $like)));
            })
            ->orderBy('nama')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($g) => [
                'id' => $g->id,
                'nama' => $g->nama,
                'no_hp' => $g->no_hp,
                'status' => $g->status,
                'email' => $g->user?->email,
                'kelas' => $g->kelas->pluck('nama_kelas')->values(),
            ]);

        return Inertia::render('Admin/Guru/Index', [
            'judul' => 'Data guru',
            'guru' => $guru,
            'filter' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Guru/Form', ['judul' => 'Tambah guru', 'guru' => null]);
    }

    public function store(SimpanGuruRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request) {
            $idUser = null;

            if ($request->boolean('buat_akun')) {
                $idUser = $this->buatAkun($data)->id;
            }

            Guru::create([
                'user_id' => $idUser,
                'nama' => $data['nama'],
                'no_hp' => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'status' => $data['status'],
            ]);
        });

        return redirect('/admin/guru')->with('sukses', "Guru {$data['nama']} berhasil ditambahkan.");
    }

    /** Detail (profil) guru: hanya baca. Pengubahan lewat tombol "Ubah data". */
    public function show(Guru $guru): Response
    {
        $guru->load(['user:id,email,is_active', 'kelas']);

        return Inertia::render('Admin/Guru/Show', [
            'judul' => 'Detail guru',
            'guru' => [
                'id' => $guru->id,
                'nama' => $guru->nama,
                'no_hp' => $guru->no_hp,
                'alamat' => $guru->alamat,
                'status' => $guru->status,
                'akun' => $guru->user ? [
                    'email' => $guru->user->email,
                    'is_active' => $guru->user->is_active,
                ] : null,
                'kelas' => $guru->kelas->map(fn ($k) => [
                    'id' => $k->id,
                    'nama_kelas' => $k->nama_kelas,
                    'tahun_ajaran' => $k->tahun_ajaran,
                    'murid_aktif' => $k->murid()->where('status', 'aktif')->count(),
                ])->values(),
            ],
        ]);
    }

    public function edit(Guru $guru): Response
    {
        $guru->load('user:id,email');

        return Inertia::render('Admin/Guru/Form', [
            'judul' => 'Ubah data guru',
            'guru' => [
                'id' => $guru->id,
                'nama' => $guru->nama,
                'no_hp' => $guru->no_hp,
                'alamat' => $guru->alamat,
                'status' => $guru->status,
                'punya_akun' => $guru->user !== null,
                'email' => $guru->user?->email,
            ],
        ]);
    }

    public function update(SimpanGuruRequest $request, Guru $guru): RedirectResponse
    {
        $data = $request->validated();

        // Guru yang masih mengampu kelas tidak boleh dinonaktifkan, agar tidak ada kelas tanpa guru aktif.
        if ($data['status'] === 'nonaktif' && ($kelas = $guru->kelas()->first())) {
            throw ValidationException::withMessages([
                'status' => "{$guru->nama} masih mengampu kelas {$kelas->nama_kelas}. Pindahkan pengampu kelas itu ke guru lain terlebih dahulu, baru guru ini bisa dinonaktifkan.",
            ]);
        }

        DB::transaction(function () use ($data, $guru, $request) {
            $guru->update([
                'nama' => $data['nama'],
                'no_hp' => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'status' => $data['status'],
            ]);

            if ($guru->user) {
                // Nama, email, dan status akun ikut guru; kata sandi hanya diganti bila diisi.
                $perubahan = [
                    'nama' => $data['nama'],
                    'email' => $data['email'],
                    'is_active' => $data['status'] === 'aktif',
                ];

                if (! empty($data['password'])) {
                    $perubahan['password'] = $data['password'];
                }

                $guru->user->update($perubahan);
            } elseif ($request->boolean('buat_akun')) {
                $guru->update(['user_id' => $this->buatAkun($data)->id]);
            }
        });

        return redirect("/admin/guru/{$guru->id}")->with('sukses', "Data guru {$data['nama']} berhasil diperbarui.");
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        if ($kelas = $guru->kelas()->first()) {
            return back()->with('galat', "{$guru->nama} masih mengampu kelas {$kelas->nama_kelas}. Pindahkan pengampu kelas itu ke guru lain terlebih dahulu.");
        }

        $user = $guru->user;

        if ($user && (Absensi::where('dicatat_oleh', $user->id)->exists() || Nilai::where('dicatat_oleh', $user->id)->exists())) {
            return back()->with('galat', "{$guru->nama} sudah punya riwayat absensi atau nilai, jadi tidak bisa dihapus. Ubah statusnya menjadi Nonaktif.");
        }

        $nama = $guru->nama;

        DB::transaction(function () use ($guru, $user) {
            $guru->delete();   // guru dihapus lebih dulu karena guru.user_id merujuk ke users
            $user?->delete();
        });

        return back()->with('sukses', "Guru {$nama} berhasil dihapus.");
    }

    private function buatAkun(array $data): User
    {
        return User::create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'guru',
            'is_active' => $data['status'] === 'aktif',
        ]);
    }
}
