<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'isi', 'kelas_id', 'status', 'dikirim_pada', 'user_id'];

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Wali yang sudah dibuka tautan WhatsApp-nya untuk pengumuman ini. */
    public function wali(): BelongsToMany
    {
        return $this->belongsToMany(WaliMurid::class, 'pengumuman_wali', 'pengumuman_id', 'wali_murid_id')
            ->withPivot('dikirim_pada')
            ->withTimestamps();
    }
}
