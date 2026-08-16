<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Periode Stok Opname -- 1 baris per TAHUN (bukan 1 pasang tanggal global
 * yg gampang ketimpa), dikelola Admin di menu "Pengaturan Aplikasi"
 * (route/menu TETAP `admin.pengaturan.index`, cuma isinya digantikan total,
 * lihat memory session "laporan-persediaan-design"). `status` (Buka/Tutup)
 * override manual TERPISAH dari rentang tanggal -- Operator baru boleh
 * "Buka" Stok Opname kalau DUA-DUANYA benar: `status='buka'` DAN hari ini
 * di dalam `tanggal_mulai`..`tanggal_selesai`.
 */
class PeriodeStokOpname extends Model
{
    protected $table = 'periode_stok_opname';

    protected $fillable = [
        'tahun', 'tanggal_mulai', 'tanggal_selesai', 'status', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
