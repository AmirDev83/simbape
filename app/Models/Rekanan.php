<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rekanan extends Model
{
    protected $table = 'rekanan';

    protected $fillable = [
        'npwp', 'nama_perusahaan', 'nama_direktur', 'alamat', 'kabupaten_kota', 'no_telp_fax', 'status_aktif', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }
}
