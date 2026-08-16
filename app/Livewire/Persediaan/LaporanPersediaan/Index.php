<?php

namespace App\Livewire\Persediaan\LaporanPersediaan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Models\StokOpname;
use App\Models\UnitKerja;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan Persediaan (Laporan Mutasi Persediaan Barang, TAHUNAN) -- format
 * identik `docs/LAPORAN PERSEDIAAN .xlsx`, murni baca
 * `StokOpname::laporanMutasiTahunan()`. Lihat memory session
 * "laporan-persediaan-design" utk pemetaan kolom lengkap.
 */
class Index extends Component
{
    use ChecksMenuAction;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $tahun;

    #[Url]
    public $cari = '';

    public function mount()
    {
        $this->tahun = $this->tahun ?: date('Y');
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        if (! $istimewa) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }

        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $unitKerjaList = $opd ? UnitKerja::where('opd_id', $opd->id)->where('status_aktif', true)->orderBy('nama')->get() : collect();
        $unitKerjaTerpilih = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : null;

        $daftar = collect();

        if ($this->opdId) {
            $daftar = StokOpname::laporanMutasiTahunan($this->opdId, $this->unitKerjaId, (int) $this->tahun)
                ->when($this->cari, fn ($c) => $c->filter(fn ($s) => str_contains(strtolower($s->nama_barang ?? ''), strtolower($this->cari))));
        }

        return view('livewire.persediaan.laporan-persediaan.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'daftar' => $daftar,
        ])->layout('layouts.app');
    }
}
