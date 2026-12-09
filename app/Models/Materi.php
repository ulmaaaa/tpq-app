<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materi extends Model
{
    protected $table = 'materi';

    protected $fillable = ['nama_materi', 'keterangan'];

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'materi_id');
    }
}
