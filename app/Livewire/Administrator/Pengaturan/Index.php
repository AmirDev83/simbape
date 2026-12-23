<?php

namespace App\Livewire\Administrator\Pengaturan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\PeriodeStokOpname;
use App\Services\UserActivityLogger;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * "Pengaturan Aplikasi" -- dulu form key-value generik (nama aplikasi,
 * kontak, dst), dikoreksi user 2026-08-16: TIDAK PERNAH dibaca kode
 * manapun (dicek langsung, 0 pemakaian lain di seluruh app), tabel
 * `pengaturan_aplikasi` DIHAPUS TOTAL. Halaman ini SEKARANG murni CRUD
 * Periode Stok Opname (1 baris per tahun) -- route/menu SENGAJA TETAP
 * `admin.pengaturan.index` (reuse, bukan menu baru). Lihat memory session
 * "laporan-persediaan-design".
 */
class Index extends Component
{
    use ChecksMenuAction, WithPagination, DenganPerPage;

    public $isModalOpen = false;
    public $periodeId;
    public $tahun;
    public $tanggalMulai;
    public $tanggalSelesai;
    public $status = 'buka';

    public function render()
    {
        $daftar = PeriodeStokOpname::orderByDesc('tahun')->paginate($this->perPage);

        return view('livewire.administrator.pengaturan.index', [
            'daftar' => $daftar,
        ])->layout('layouts.app');
    }

    public function bukaTambah()
    {
        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            return;
        }

        $this->resetForm();
        $this->tahun = date('Y');
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = PeriodeStokOpname::find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->periodeId = $item->id;
        $this->tahun = $item->tahun;
        $this->tanggalMulai = $item->tanggal_mulai->format('Y-m-d');
        $this->tanggalSelesai = $item->tanggal_selesai->format('Y-m-d');
        $this->status = $item->status;
        $this->isModalOpen = true;
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->periodeId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $tahunRule = 'required|digits:4|unique:periode_stok_opname,tahun' . ($this->periodeId ? ',' . $this->periodeId : '');

        $this->validate([
            'tahun' => $tahunRule,
            'tanggalMulai' => 'required|date',
            'tanggalSelesai' => 'required|date|after_or_equal:tanggalMulai',
            'status' => 'required|in:buka,tutup',
        ]);

        $data = [
            'tahun' => $this->tahun,
            'tanggal_mulai' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'status' => $this->status,
        ];

        if ($this->periodeId) {
            $item = PeriodeStokOpname::find($this->periodeId);
            $item->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'pengaturan', "Mengubah Periode Stok Opname tahun {$this->tahun}", 'PeriodeStokOpname', $item->id, $this->tahun);
        } else {
            $data['dibuat_oleh'] = auth()->id();
            $item = PeriodeStokOpname::create($data);
            UserActivityLogger::log('tambah', 'administrator', 'pengaturan', "Menambah Periode Stok Opname tahun {$this->tahun}", 'PeriodeStokOpname', $item->id, $this->tahun);
        }

        session()->flash('success', 'Periode Stok Opname berhasil disimpan.');
        $this->closeModal();
    }

    public function toggleStatus($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $item = PeriodeStokOpname::find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $statusBaru = $item->status === 'buka' ? 'tutup' : 'buka';
        $item->update(['status' => $statusBaru]);

        UserActivityLogger::log(
            'ubah', 'administrator', 'pengaturan',
            "Mengubah status Periode Stok Opname tahun {$item->tahun} jadi " . ucfirst($statusBaru),
            'PeriodeStokOpname', $item->id, $item->tahun,
            ['Status' => $item->status], ['Status' => $statusBaru],
        );

        session()->flash('success', "Status Periode Stok Opname tahun {$item->tahun} diubah jadi " . ucfirst($statusBaru) . '.');
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = PeriodeStokOpname::find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $tahun = $item->tahun;
        $item->delete();
        UserActivityLogger::log('hapus', 'administrator', 'pengaturan', "Menghapus Periode Stok Opname tahun {$tahun}", 'PeriodeStokOpname', $id, $tahun);
        session()->flash('success', 'Periode Stok Opname berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm()
    {
        $this->periodeId = null;
        $this->tahun = null;
        $this->tanggalMulai = null;
        $this->tanggalSelesai = null;
        $this->status = 'buka';
    }
}
