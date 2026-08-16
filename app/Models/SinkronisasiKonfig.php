<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SinkronisasiKonfig extends Model
{
    protected $table = 'sinkronisasi_konfig';

    protected $fillable = [
        'entitas',
        'nama',
        'endpoint_url',
        'metode_autentikasi',
        'kredensial',
        'interval_sinkron',
        'tanggal_jadwal',
        'jam_jadwal',
        'is_active',
        'terakhir_sinkron_at',
        'terakhir_sinkron_status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'kredensial' => 'encrypted',
            'is_active' => 'boolean',
            'terakhir_sinkron_at' => 'datetime',
        ];
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class, 'konfig_id');
    }
}
