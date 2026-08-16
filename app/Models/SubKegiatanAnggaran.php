<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubKegiatanAnggaran extends Model
{
    protected $table = 'sub_kegiatan_anggaran';

    protected $fillable = ['kegiatan_id', 'opd_id', 'kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanAnggaran::class, 'kegiatan_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }
}
