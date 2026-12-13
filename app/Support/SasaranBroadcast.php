<?php

namespace App\Support;

use App\Models\Murid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sasaran broadcast = wali dari murid AKTIF, pada satu kelas atau (kelas null) di semua kelas.
 * Satu wali yang punya dua anak hanya dihitung SATU kali, jadi hanya menerima satu pesan.
 */
class SasaranBroadcast
{
    public static function murid(?int $kelasId): Builder
    {
        return Murid::query()
            ->where('status', 'aktif')
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId));
    }

    /** @return Collection<int, int> id wali yang unik */
    public static function idWali(?int $kelasId): Collection
    {
        return self::murid($kelasId)
            ->distinct()
            ->pluck('wali_murid_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    public static function jumlah(?int $kelasId): int
    {
        return self::idWali($kelasId)->count();
    }
}
