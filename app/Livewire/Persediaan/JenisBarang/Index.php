<?php

namespace App\Livewire\Persediaan\JenisBarang;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;

/**
 * Jenis Barang (kategori) -- 1 dari 2 tabel flat pengganti "Kode Rekening
 * Barang" (8 level self-referencing, dianggap kurang sesuai utk app
 * persediaan -- keputusan user 2026-08-08). Pola CRUD flat, bukan
 * drill-down explorer. Global, TIDAK terikat opd_id (sama spt Kode
 * Anggaran -- klasifikasi barang dipakai bersama semua OPD).
 * Dipindah dari Administrator ke Persediaan 2026-08-09 (konsolidasi menu).
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $jenis_barang_id;
    public $kode;
    public $nama;
    public $status_aktif = true;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $items = DB::table('jenis_barang')
            ->where(function ($q) {
                $q->where('kode', 'like', '%' . $this->search . '%')
                  ->orWhere('nama', 'like', '%' . $this->search . '%');
            })
            ->orderBy('nama')
            ->paginate($this->perPage);

        return view('livewire.persediaan.jenis-barang.index', [
            'items' => $items,
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = DB::table('jenis_barang')->find($id);
        if ($item) {
            $this->jenis_barang_id = $item->id;
            $this->kode = $item->kode;
            $this->nama = $item->nama;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->jenis_barang_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $kodeRule = 'required|string|max:30|unique:jenis_barang,kode';
        if ($this->jenis_barang_id) {
            $kodeRule .= ',' . $this->jenis_barang_id;
        }

        $this->validate([
            'kode' => $kodeRule,
            'nama' => 'required|string|max:255',
        ]);

        $data = [
            'kode' => $this->kode,
            'nama' => $this->nama,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->jenis_barang_id) {
            DB::table('jenis_barang')->where('id', $this->jenis_barang_id)->update($data);
            UserActivityLogger::log('ubah', 'persediaan', 'jenis-barang', "Mengubah Jenis Barang: {$this->kode} - {$this->nama}", 'JenisBarang', $this->jenis_barang_id, $this->nama);
            session()->flash('success', 'Jenis Barang berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('jenis_barang')->insertGetId($data);
            UserActivityLogger::log('tambah', 'persediaan', 'jenis-barang', "Menambah Jenis Barang: {$this->kode} - {$this->nama}", 'JenisBarang', $id, $this->nama);
            session()->flash('success', 'Jenis Barang berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        if (DB::table('barang')->where('jenis_barang_id', $id)->exists()) {
            session()->flash('error', 'Tidak dapat dihapus karena masih memiliki Data Barang di dalamnya. Hapus dulu semua barangnya.');
            return;
        }

        $item = DB::table('jenis_barang')->find($id);
        DB::table('jenis_barang')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'jenis-barang', "Menghapus Jenis Barang: " . ($item->nama ?? $id), 'JenisBarang', $id, $item->nama ?? null);
        session()->flash('success', 'Jenis Barang berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->jenis_barang_id = null;
        $this->kode = '';
        $this->nama = '';
        $this->status_aktif = true;
    }
}
