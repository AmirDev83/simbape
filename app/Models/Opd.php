<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opd extends Model
{
    use HasFactory;

    protected $table = 'opd';

    protected $fillable = [
        'apisimak_id',
        'kode',
        'nama',
        'alamat',
        'telepon',
        'status_aktif',
        'sumber_data',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function unitKerja(): HasMany
    {
        return $this->hasMany(UnitKerja::class, 'opd_id');
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'opd_id');
    }
}
