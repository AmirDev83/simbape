<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormatNomor extends Model
{
    protected $table = 'format_nomor';

    protected $fillable = ['opd_id', 'unit_kerja_id', 'format', 'urut_pesanan', 'urut_tugas', 'tahun_urut'];

    protected $casts = ['format' => 'array'];

    public static function untuk(int $opdId, ?int $unitKerjaId): ?self
    {
        return static::where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->first();
    }
}
