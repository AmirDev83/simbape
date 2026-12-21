<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Akun level PPTK hanya boleh melihat data miliknya, menu apa pun yang dibuka
 * Super Admin. Dipasang di kueri BACA saja: penomoran dan hitungan sisa RKA
 * tetap harus melihat semua pesanan OPD.
 */
trait SesuaiPptk
{
    public function scopeSesuaiPptk(Builder $query): Builder
    {
        $pengguna = auth()->user();

        return $pengguna?->isPptk()
            ? $query->where($query->getModel()->getTable() . '.pptk_id', (int) $pengguna->pegawai_id)
            : $query;
    }
}
