<?php

namespace App\Livewire\Persediaan\KodeAnggaran;

use App\Models\KodeAnggaran;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * CRUD Rekening (Bagan Akun Standar) -- FLAT TOTAL (2026-08-09, keputusan
 * final user). Sebelumnya sempat dibangun versi berjenjang (induk_id +
 * level + picker Induk + prefix kode terkunci, sama pola Kode Rekening
 * lama) -- itu SEKARANG DIARSIPKAN (bukan dihapus) di
 * `Persediaan\KodeAnggaranOld\Index`, siap dipakai lagi kalau suatu saat
 * pendekatan berjenjang diaktifkan ulang.
 *
 * Kode di sini 1 field teks BEBAS diisi lengkap langsung (mis.
 * "5.1.02.01.01.0026"), gak ada validasi/parsing jenjang sama sekali --
 * persis pola CRUD flat `Barang`/`SumberDana`. Kolom DB `induk_id`/`level`
 * TETAP ada di tabel `kode_anggaran` (gak ada migrasi drop, disengaja utk
 * kompatibilitas kalau versi berjenjang diaktifkan lagi) tapi TIDAK
 * DIPAKAI di sini -- `induk_id` selalu null, `level` selalu diisi 1
 * (kolom NOT NULL tanpa default, jadi wajib diisi sesuatu, nilainya gak
 * lagi bermakna apa2 di alur flat ini).
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $kode_anggaran_id;
    public $kode;
    public $nama;
    public $status_aktif = true;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = KodeAnggaran::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('kode', 'like', '%' . $this->search . '%')
                  ->orWhere('nama', 'like', '%' . $this->search . '%');
            });
        }

        $items = $query->orderBy('kode')->paginate($this->perPage);

        return view('livewire.persediaan.kode-anggaran.index', [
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
        $item = KodeAnggaran::find($id);
        if ($item) {
            $this->kode_anggaran_id = $item->id;
            $this->kode = $item->kode;
            $this->nama = $item->nama;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->kode_anggaran_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $kodeRule = 'required|string|max:30|unique:kode_anggaran,kode';
        if ($this->kode_anggaran_id) {
            $kodeRule .= ',' . $this->kode_anggaran_id;
        }

        $this->validate([
            'kode' => $kodeRule,
            'nama' => 'required|string|max:255',
        ]);

        if ($this->kode_anggaran_id) {
            $item = KodeAnggaran::find($this->kode_anggaran_id);
            if (! $item) {
                session()->flash('error', 'Data tidak ditemukan.');
                $this->closeModal();
                return;
            }

            $item->update([
                'kode' => $this->kode,
                'nama' => $this->nama,
                'status_aktif' => $this->status_aktif,
            ]);
            UserActivityLogger::log('ubah', 'persediaan', 'kode-anggaran', "Mengubah Rekening: {$this->kode} - {$this->nama}", 'KodeAnggaran', $item->id, $this->nama);
            session()->flash('success', 'Rekening berhasil diperbarui.');
        } else {
            $item = KodeAnggaran::create([
                'induk_id' => null,
                'level' => 1,
                'kode' => $this->kode,
                'nama' => $this->nama,
                'status_aktif' => $this->status_aktif,
            ]);
            UserActivityLogger::log('tambah', 'persediaan', 'kode-anggaran', "Menambah Rekening: {$this->kode} - {$this->nama}", 'KodeAnggaran', $item->id, $this->nama);
            session()->flash('success', 'Rekening berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = KodeAnggaran::find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $item->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'kode-anggaran', "Menghapus Rekening: {$item->kode} - {$item->nama}", 'KodeAnggaran', $id, $item->nama);
        session()->flash('success', 'Rekening berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->kode_anggaran_id = null;
        $this->kode = '';
        $this->nama = '';
        $this->status_aktif = true;
    }
}
