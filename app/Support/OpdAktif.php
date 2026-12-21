<?php

namespace App\Support;

use App\Models\Opd;
use App\Models\UnitKerja;

/**
 * OPD/UPT yang sedang dikerjakan Super Admin/Admin, dipilih sekali di bar atas.
 * UPT kosong = data OPD langsung (tidak pernah gabungan dengan UPT).
 */
class OpdAktif
{
    /** @return array{0: ?int, 1: ?int} */
    public static function ambil(): array
    {
        $opdId = Opd::whereKey(session('opd_aktif'))->where('status_aktif', true)->value('id');
        $unitId = $opdId ? UnitKerja::where('opd_id', $opdId)->whereKey(session('unit_aktif'))->value('id') : null;

        return [$opdId, $unitId];
    }

    public static function simpan($opdId, $unitKerjaId = null): void
    {
        session(['opd_aktif' => $opdId ?: null, 'unit_aktif' => $opdId ? ($unitKerjaId ?: null) : null]);
    }
}
