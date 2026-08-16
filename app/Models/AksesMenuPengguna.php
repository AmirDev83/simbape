<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AksesMenuPengguna extends Model
{
    use HasFactory;

    protected $table = 'akses_menu_pengguna';

    protected $fillable = [
        'pengguna_id',
        'menu_id',
        'boleh_lihat',
        'boleh_tambah',
        'boleh_ubah',
        'boleh_hapus',
        'boleh_ekspor',
        'boleh_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'boleh_lihat'      => 'boolean',
            'boleh_tambah'     => 'boolean',
            'boleh_ubah'       => 'boolean',
            'boleh_hapus'      => 'boolean',
            'boleh_ekspor'     => 'boolean',
            'boleh_verifikasi' => 'boolean',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }
}
