<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pemakaian Barang -- distribusi barang dari gudang persediaan OPD/UPT ke
 * Ruangan (unit internal) tujuan. Menu pertama modul Operasional. 1 tahap
 * (draft->terverifikasi), sama pola `PenerimaanBarang` tapi arah KELUAR
 * (verifikasi mengurangi `stok_opname`, bukan menambah). Lihat memory
 * session "operasional-penyaluran-design" utk desain lengkap.
 */
class PemakaianBarang extends Model
{
    protected $table = 'pemakaian_barang';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'ruangan_id', 'no_transaksi', 'no_dokumen', 'tgl_dokumen',
        'penerima_id', 'keterangan', 'total_nilai', 'status',
        'diverifikasi_oleh', 'diverifikasi_pada', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tgl_dokumen' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penerima_id')->withTrashed();
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPemakaianBarang::class, 'pemakaian_id');
    }
}
