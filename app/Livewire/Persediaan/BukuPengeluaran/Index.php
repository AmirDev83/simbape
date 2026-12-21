<?php

namespace App\Livewire\Persediaan\BukuPengeluaran;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Exports\BukuPengeluaranExport;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\ItemPemakaianBarang;
use App\Models\Opd;
use App\Models\UnitKerja;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Buku Pengeluaran -- format identik `docs/BUKU PENGELUARAN .xlsx`. Sumber:
 * `item_pemakaian_barang` milik `pemakaian_barang` berstatus `terverifikasi`
 * (baru resmi mengurangi stok gudang). "Tanggal" = `diverifikasi_pada`
 * (tanggal kejadian transaksi keluar gudang, BUKAN `created_at`/tanggal draft
 * dibuat). "Untuk" = `ruangan.nama`. Lihat memory session
 * "laporan-persediaan-design" utk pemetaan kolom lengkap.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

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

    private function muatDaftar(): \Illuminate\Support\Collection
    {
        $query = ItemPemakaianBarang::with(['barang', 'pemakaian.ruangan'])
            ->whereHas('pemakaian', function ($q) {
                $q->where('opd_id', $this->opdId)
                    ->where('unit_kerja_id', $this->unitKerjaId)
                    ->where('status', 'terverifikasi')
                    ->whereYear('diverifikasi_pada', $this->tahun);
            });

        if ($this->cari) {
            $query->where(function ($q) {
                $q->whereHas('barang', fn ($q2) => $q2->where('nama', 'like', "%{$this->cari}%"))
                    ->orWhereHas('pemakaian.ruangan', fn ($q2) => $q2->where('nama', 'like', "%{$this->cari}%"));
            });
        }

        return $query->get()->sortBy(fn ($it) => $it->pemakaian?->diverifikasi_pada)->values();
    }

    public function exportExcel()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');

            return;
        }

        $opd = Opd::find($this->opdId);
        $unitKerja = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : null;
        $namaOpd = $opd->nama . ($unitKerja ? ' -- UPT ' . $unitKerja->nama : '');

        $daftar = $this->muatDaftar();
        $namaFile = "Buku_Pengeluaran_{$this->tahun}_" . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new BukuPengeluaranExport($daftar, $namaOpd, (string) $this->tahun, (float) $daftar->sum('subtotal')), $namaFile);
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

        if ($this->opdId) {
            $daftar = $this->muatDaftar();
            $totalNilai = $daftar->sum('subtotal');
        }

        return view('livewire.persediaan.buku-pengeluaran.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'daftar' => $daftar,
            'totalNilai' => $totalNilai,
        ])->layout('layouts.app');
    }
}
