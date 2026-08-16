<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $fillable = [
        'simpeg_id',
        'opd_id',
        'unit_kerja_id',
        'nip',
        'nama',
        'jenis_kelamin',
        'jabatan',
        'pangkat',
        'golongan',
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

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pengguna(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Pengguna::class, 'pegawai_id');
    }

    /**
     * "Golongan (Pangkat)" -- mis. "Pembina (IV/a)", format konvensi
     * kepegawaian yg lazim. Sumbernya `golongan`/`pangkat` dari apisimak
     * (2026-08-16, lihat memory session "laporan-persediaan-design") --
     * kosong kalau pegawai belum tersinkron/belum dipilih via apisimak.
     */
    public function getPangkatGolonganAttribute(): ?string
    {
        if ($this->golongan && $this->pangkat) {
            return "{$this->golongan} ({$this->pangkat})";
        }

        return $this->golongan ?: $this->pangkat;
    }
}
