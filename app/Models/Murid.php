<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Murid extends Model
{
    protected $table = 'murid';

    protected $fillable = [
        'nis', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'tanggal_masuk', 'status', 'wali_murid_id', 'kelas_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(WaliMurid::class, 'wali_murid_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'murid_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'murid_id');
    }
}
