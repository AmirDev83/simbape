<?php

namespace App\Livewire\Administrator\SumberDana;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;

/**
 * Sumber Dana (DAU/DAK/PAD dst) -- daftar pendek, jarang berubah,
 * dikonfirmasi user 2026-08-09 dikelola manual Super Admin (pola CRUD flat
 * sama persis `Administrator\JenisBarang\Index`). Dipakai sbg 1 dimensi
 * wajib di header RKA format SIPD.
 *
 * ⚠️ Sempat dipindah ke Persediaan (susulan konsolidasi menu 2026-08-09),
 * TAPI user minta DIKEMBALIKAN ke Administrator hari yang sama -- beda
 * dgn Kode Anggaran/Struktur Anggaran/Jenis Barang/Barang yg TETAP di
 * Persediaan. Jangan pindahkan lagi tanpa instruksi eksplisit.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $sumber_dana_id;
    public $kode;
    public $nama;
    public $status_aktif = true;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $items = DB::table('sumber_dana')
            ->where(function ($q) {
                $q->where('kode', 'like', '%' . $this->search . '%')
                  ->orWhere('nama', 'like', '%' . $this->search . '%');
            })
            ->orderBy('nama')
            ->paginate($this->perPage);

        return view('livewire.administrator.sumber-dana.index', [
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
        $item = DB::table('sumber_dana')->find($id);
        if ($item) {
            $this->sumber_dana_id = $item->id;
            $this->kode = $item->kode;
            $this->nama = $item->nama;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->sumber_dana_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $kodeRule = 'required|string|max:30|unique:sumber_dana,kode';
        if ($this->sumber_dana_id) {
            $kodeRule .= ',' . $this->sumber_dana_id;
        }

        $this->validate([
            'kode' => $kodeRule,
            'nama' => 'required|string|max:150',
        ]);

        $data = [
            'kode' => $this->kode,
            'nama' => $this->nama,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->sumber_dana_id) {
            DB::table('sumber_dana')->where('id', $this->sumber_dana_id)->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'sumber-dana', "Mengubah Sumber Dana: {$this->kode} - {$this->nama}", 'SumberDana', $this->sumber_dana_id, $this->nama);
            session()->flash('success', 'Sumber Dana berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('sumber_dana')->insertGetId($data);
            UserActivityLogger::log('tambah', 'administrator', 'sumber-dana', "Menambah Sumber Dana: {$this->kode} - {$this->nama}", 'SumberDana', $id, $this->nama);
            session()->flash('success', 'Sumber Dana berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        if (DB::table('rencana_anggaran')->where('sumber_dana_id', $id)->exists()) {
            session()->flash('error', 'Tidak dapat dihapus karena masih dipakai di RKA.');
            return;
        }

        $item = DB::table('sumber_dana')->find($id);
        DB::table('sumber_dana')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'sumber-dana', "Menghapus Sumber Dana: " . ($item->nama ?? $id), 'SumberDana', $id, $item->nama ?? null);
        session()->flash('success', 'Sumber Dana berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->sumber_dana_id = null;
        $this->kode = '';
        $this->nama = '';
        $this->status_aktif = true;
    }
}
