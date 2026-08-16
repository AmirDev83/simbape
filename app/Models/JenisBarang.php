<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisBarang extends Model
{
    protected $table = 'jenis_barang';

    protected $fillable = ['kode', 'nama', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'jenis_barang_id');
    }
}
