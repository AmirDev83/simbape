<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncLog extends Model
{
    public $timestamps = false;

    protected $table = 'sync_log';

    protected $fillable = [
        'konfig_id',
        'entitas',
        'status',
        'jumlah_diproses',
        'jumlah_baru',
        'jumlah_diperbarui',
        'jumlah_gagal',
        'pesan_error',
        'mulai_at',
        'selesai_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function konfig(): BelongsTo
    {
        return $this->belongsTo(SinkronisasiKonfig::class, 'konfig_id');
    }
}
