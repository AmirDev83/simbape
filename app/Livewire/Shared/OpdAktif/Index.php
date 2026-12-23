<?php

namespace App\Livewire\Shared\OpdAktif;

use App\Models\Opd;
use App\Models\UnitKerja;
use App\Support\OpdAktif;
use Livewire\Component;

/** Pemilih OPD/UPT di bar atas (Super Admin/Admin). */
class Index extends Component
{
    public $opdId = null;

    public $unitKerjaId = null;

    public string $kembaliKe = '';

    public function mount(): void
    {
        [$this->opdId, $this->unitKerjaId] = OpdAktif::ambil();
        $this->kembaliKe = request()->fullUrlWithoutQuery(['opdId', 'unitKerjaId', 'filterOpdId', 'order']);
    }

    public function updatedOpdId(): void
    {
        $this->terapkan($this->opdId, null);
    }

    public function updatedUnitKerjaId(): void
    {
        $this->terapkan($this->opdId, $this->unitKerjaId);
    }

    private function terapkan($opdId, $unitKerjaId): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin(), 403);
        OpdAktif::simpan($opdId, $unitKerjaId);

        // Muat ulang halaman (lewat wire:navigate supaya kartu "Memuat halaman..." tampil) agar semua isian ikut OPD yang baru.
        $this->redirect($this->kembaliKe, navigate: true);
    }

    public function render()
    {
        return view('livewire.shared.opd-aktif.index', [
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'units' => $this->opdId ? UnitKerja::where('opd_id', $this->opdId)->where('status_aktif', true)->orderBy('nama')->get() : collect(),
        ]);
    }
}
