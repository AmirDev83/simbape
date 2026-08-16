<?php

namespace App\Livewire\Persediaan\BukuPenerimaan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Models\PenerimaanBarang;
use App\Models\PesananBarang;
use App\Models\UnitKerja;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Buku Penerimaan -- format identik `docs/BUKU PENERIMAAN  .xlsx`. Sumber:
 * UNION item Pengadaan (status `selesai`, tahap 7 kelar) + Penerimaan
 * Hibah (status `terverifikasi`) -- keduanya sama-sama jalur resmi barang
 * MASUK gudang, laporan ini gabungkan jadi 1 ledger. Lihat memory session
 * "laporan-persediaan-design" utk pemetaan kolom lengkap & gap `keterangan`
 * yg baru ditambah ke `pesanan_barang`.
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
        $totalNilai = 0;

        if ($this->opdId) {
            $dariPengadaan = PesananBarang::with(['rekanan', 'item.barang'])
                ->where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('status', 'selesai')
                ->whereYear('tgl_pembelian', $this->tahun)
                ->get()
                ->flatMap(fn ($p) => $p->item->map(fn ($it) => (object) [
                    'tanggal' => $p->tgl_pembelian,
                    'dari' => $p->rekanan?->nama_perusahaan,
                    'no_dokumen' => $p->no_pembelian,
                    'tgl_dokumen' => $p->tgl_pembelian,
                    'nama_barang' => $it->barang?->nama,
                    'kuantitas' => $it->kuantitas,
                    'satuan' => $it->barang?->satuan,
                    'harga_satuan' => $it->harga_satuan,
                    'subtotal' => $it->subtotal,
                    'no_bap' => $p->no_baphp,
                    'tgl_bap' => $p->tgl_baphp,
                    'keterangan' => $p->keterangan,
                ]));

            $dariHibah = PenerimaanBarang::with(['rekanan', 'item.barang'])
                ->where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('status', 'terverifikasi')
                ->whereYear('tgl_dokumen', $this->tahun)
                ->get()
                ->flatMap(fn ($p) => $p->item->map(fn ($it) => (object) [
                    'tanggal' => $p->tgl_dokumen,
                    'dari' => $p->rekanan?->nama_perusahaan,
                    'no_dokumen' => $p->no_dokumen,
                    'tgl_dokumen' => $p->tgl_dokumen,
                    'nama_barang' => $it->barang?->nama,
                    'kuantitas' => $it->kuantitas,
                    'satuan' => $it->barang?->satuan,
                    'harga_satuan' => $it->harga_satuan,
                    'subtotal' => $it->subtotal,
                    'no_bap' => $p->no_bap,
                    'tgl_bap' => $p->tgl_bap,
                    'keterangan' => $p->keterangan,
                ]));

            $daftar = $dariPengadaan->concat($dariHibah)
                ->when($this->cari, fn ($c) => $c->filter(fn ($r) => str_contains(strtolower($r->nama_barang ?? ''), strtolower($this->cari))))
                ->sortBy('tanggal')
                ->values();

            $totalNilai = $daftar->sum('subtotal');
        }

        return view('livewire.persediaan.buku-penerimaan.index', [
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
