<?php

namespace App\Livewire\Persediaan\Home;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Models\Opd;
use App\Models\PemakaianBarang;
use App\Models\PenerimaanBarang;
use App\Models\PesananBarang;
use App\Models\RencanaAnggaran;
use App\Models\StokOpname;
use App\Models\UnitKerja;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Beranda Persediaan -- dashboard ringkasan RKA/Pengadaan/Penerimaan Hibah/
 * Pemakaian/Stok, per OPD/UPT+tahun. BEDA dari `/dashboard` generik
 * (placeholder kosong dipakai semua modul) -- ini nyata, dibangun 2026-08-15
 * (dikonfirmasi user: "ya dan harus ada menu Home nya").
 */
class Index extends Component
{
    use PakaiOpdAktif;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $tahun;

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

        $rka = null;
        $pengadaan = null;
        $hibah = null;
        $pemakaian = null;
        $stok = null;

        if ($this->opdId) {
            $rkaQuery = fn () => RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('tahun_anggaran', $this->tahun);
            $rka = [
                'jumlah' => $rkaQuery()->count(),
                'pagu' => $rkaQuery()->sum('pagu_anggaran'),
                'rincian' => $rkaQuery()->sum('total_rincian'),
            ];

            $pengadaanQuery = fn () => PesananBarang::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereHas('rencanaAnggaran', fn ($q) => $q->where('tahun_anggaran', $this->tahun));
            $pengadaan = [
                'total' => $pengadaanQuery()->count(),
                'berjalan' => $pengadaanQuery()->whereNotIn('status', ['selesai', 'dibatalkan'])->count(),
                'selesai' => $pengadaanQuery()->where('status', 'selesai')->count(),
            ];

            $hibahQuery = fn () => PenerimaanBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->whereYear('tgl_dokumen', $this->tahun);
            $hibah = [
                'total' => $hibahQuery()->count(),
                'draft' => $hibahQuery()->where('status', 'draft')->count(),
                'terverifikasi' => $hibahQuery()->where('status', 'terverifikasi')->count(),
            ];

            $pemakaianQuery = fn () => PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->whereYear('created_at', $this->tahun);
            $pemakaian = [
                'total' => $pemakaianQuery()->count(),
                'draft' => $pemakaianQuery()->where('status', 'draft')->count(),
                'terverifikasi' => $pemakaianQuery()->where('status', 'terverifikasi')->count(),
            ];

            $stokTerkini = StokOpname::stokTerkini($this->opdId, $this->unitKerjaId)->filter(fn ($s) => $s->qty_akhir != 0 || $s->nilai_akhir != 0);
            $stok = [
                'jenisBarang' => $stokTerkini->count(),
                'nilai' => $stokTerkini->sum('nilai_akhir'),
            ];
        }

        return view('livewire.persediaan.home.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'rka' => $rka,
            'pengadaan' => $pengadaan,
            'hibah' => $hibah,
            'pemakaian' => $pemakaian,
            'stok' => $stok,
        ])->layout('layouts.app');
    }
}
