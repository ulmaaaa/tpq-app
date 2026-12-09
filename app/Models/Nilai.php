<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    /** Batas kelulusan: nilai >= 70 berstatus Lulus, di bawahnya Perlu ulang. */
    public const KKM = 70;

    protected $table = 'nilai';

    protected $fillable = [
        'murid_id', 'materi_id', 'jenis_penilaian', 'nilai',
        'tanggal', 'catatan', 'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function isLulus(): bool
    {
        return (float) $this->nilai >= self::KKM;
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'materi_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
