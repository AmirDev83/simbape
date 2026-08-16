<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UrusanAnggaran extends Model
{
    protected $table = 'urusan_anggaran';

    protected $fillable = ['fungsi_id', 'kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function fungsi(): BelongsTo
    {
        return $this->belongsTo(FungsiAnggaran::class, 'fungsi_id');
    }

    public function program(): HasMany
    {
        return $this->hasMany(ProgramAnggaran::class, 'urusan_id');
    }
}
