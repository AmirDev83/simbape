<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = ['jenis_barang_id', 'kode', 'nama', 'satuan', 'spesifikasi', 'harga', 'status_aktif'];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'harga' => 'decimal:2',
        ];
    }

    public function jenisBarang(): BelongsTo
    {
        return $this->belongsTo(JenisBarang::class, 'jenis_barang_id');
    }
}
