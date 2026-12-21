<?php

namespace App\Livewire\Concerns;

use App\Support\OpdAktif;

/**
 * Halaman mengambil OPD/UPT dari bar atas saat dibuka. Sesudah itu nilainya
 * milik halaman tersebut, jadi tab lain yang mengganti OPD tidak membelokkan
 * penyimpanan di tab ini. Operator/UPT tetap dikunci di render() tiap halaman.
 */
trait PakaiOpdAktif
{
    public function mountPakaiOpdAktif(): void
    {
        $this->pakaiOpdAktif();
    }

    protected function pakaiOpdAktif(): void
    {
        $pengguna = auth()->user();
        if (! $pengguna->isSuperAdmin() && ! $pengguna->isAdmin()) {
            return;
        }

        // Tautan yang membawa ?opdId= (mis. "Lihat Order") ikut mengganti pilihan di bar atas.
        if (request()->query('opdId')) {
            OpdAktif::simpan(request()->query('opdId'), request()->query('unitKerjaId'));
        }

        [$opdId, $unitKerjaId] = OpdAktif::ambil();
        $this->opdId = $opdId;
        if (property_exists($this, 'unitKerjaId')) {
            $this->unitKerjaId = $unitKerjaId;
        }
    }
}
