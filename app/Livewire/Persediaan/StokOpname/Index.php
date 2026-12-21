<?php

namespace App\Livewire\Persediaan\StokOpname;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Models\StokOpname as StokOpnameModel;
use App\Models\UnitKerja;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan Stok Opname -- snapshot stok TERKINI per barang di 1 OPD/UPT,
 * murni baca `StokOpname::stokTerkini()` (baris (tahun,bulan) TERAKHIR per
 * barang, sudah saldo berjalan berkat carry-forward `upsertMutasi()`).
 * BUKAN proses hitung fisik/Berita Acara -- itu "BAP Stok Opname", fase
 * terpisah nanti (lihat memory session "operasional-penyaluran-design").
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $cari = '';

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
        $totalNilai = 0;
        $jumlahJenisBarang = 0;

        if ($this->opdId) {
            $daftar = StokOpnameModel::stokTerkini($this->opdId, $this->unitKerjaId)
                ->filter(fn ($s) => $s->qty_akhir != 0 || $s->nilai_akhir != 0)
                ->when($this->cari, fn ($c) => $c->filter(fn ($s) => str_contains(strtolower($s->nama_barang ?? ''), strtolower($this->cari))))
                ->sortBy('nama_barang')
                ->values();

            $totalNilai = $daftar->sum('nilai_akhir');
            $jumlahJenisBarang = $daftar->count();
        }

        return view('livewire.persediaan.stok-opname.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'totalNilai' => $totalNilai,
            'jumlahJenisBarang' => $jumlahJenisBarang,
        ])->layout('layouts.app');
    }
}
