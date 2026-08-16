<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramAnggaran extends Model
{
    protected $table = 'program_anggaran';

    protected $fillable = ['opd_id', 'urusan_id', 'kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function urusan(): BelongsTo
    {
        return $this->belongsTo(UrusanAnggaran::class, 'urusan_id');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(KegiatanAnggaran::class, 'program_id');
    }
}
