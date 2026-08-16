<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FungsiAnggaran extends Model
{
    protected $table = 'fungsi_anggaran';

    protected $fillable = ['kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function urusan(): HasMany
    {
        return $this->hasMany(UrusanAnggaran::class, 'fungsi_id');
    }
}
