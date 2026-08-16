<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ruangan -- master unit internal OPD/UPT (tujuan distribusi barang di
 * modul Operasional). Lihat docblock migrasi `create_ruangan_table` utk
 * alasan penamaan "Ruangan" (bukan "Bidang").
 */
class Ruangan extends Model
{
    protected $table = 'ruangan';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'kode', 'nama', 'status_aktif', 'dibuat_oleh',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
