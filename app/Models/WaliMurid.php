<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaliMurid extends Model
{
    protected $table = 'wali_murid';

    protected $fillable = ['nama', 'hubungan', 'no_wa', 'alamat', 'pekerjaan'];

    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'wali_murid_id');
    }

    public function pengumuman(): BelongsToMany
    {
        return $this->belongsToMany(Pengumuman::class, 'pengumuman_wali', 'wali_murid_id', 'pengumuman_id')
            ->withPivot('dikirim_pada')
            ->withTimestamps();
    }
}
