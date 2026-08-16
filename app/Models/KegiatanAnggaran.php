<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KegiatanAnggaran extends Model
{
    protected $table = 'kegiatan_anggaran';

    protected $fillable = ['opd_id', 'program_id', 'kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(ProgramAnggaran::class, 'program_id');
    }

    public function subKegiatan(): HasMany
    {
        return $this->hasMany(SubKegiatanAnggaran::class, 'kegiatan_id');
    }
}
