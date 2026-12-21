<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPejabat extends Model
{
    protected $table = 'data_pejabat';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'pimpinan_pegawai_id', 'bendahara_pegawai_id', 'pimpinan_jabatan', 'bendahara_jabatan', 'dibuat_oleh',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pimpinan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pimpinan_pegawai_id')->withTrashed();
    }

    public function bendahara(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'bendahara_pegawai_id')->withTrashed();
    }
}
