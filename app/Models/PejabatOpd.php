<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PejabatOpd extends Model
{
    protected $table = 'pejabat_opd';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'peran', 'pegawai_id', 'jabatan_tampil',
        'no_sk', 'tgl_sk', 'tanggal_mulai', 'tanggal_berakhir',
        'status_aktif', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tgl_sk' => 'date',
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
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

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id')->withTrashed();
    }
}
