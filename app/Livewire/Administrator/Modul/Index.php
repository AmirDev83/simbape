<?php

namespace App\Livewire\Administrator\Modul;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;

class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;
    
    // Form fields
    public $modul_id;
    public $kode;
    public $nama;
    public $deskripsi;
    public $ikon;
    public $warna = '#64748b';
    public $no_urut;
    public $status_aktif = true;

    protected $rules = [
        'nama' => 'required|string|max:100',
        'ikon' => 'nullable|string|max:50',
        'warna' => 'nullable|string|max:7|regex:/^#[0-9a-fA-F]{6}$/',
        'no_urut' => 'required|integer|min:0',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        // Use query builder for simplicity, or we could use the Modul model if it exists.
        // Let's use the DB facade for direct access matching our seeder approach.
        $moduls = DB::table('modul')
            ->where(function($query) {
                $query->where('nama', 'like', '%' . $this->search . '%')
                      ->orWhere('kode', 'like', '%' . $this->search . '%');
            })
            ->orderBy('no_urut')
            ->paginate($this->perPage);

        return view('livewire.administrator.modul.index', [
            'moduls' => $moduls
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $modul = DB::table('modul')->find($id);
        if ($modul) {
            $this->modul_id = $modul->id;
            $this->kode = $modul->kode;
            $this->nama = $modul->nama;
            $this->deskripsi = $modul->deskripsi;
            $this->ikon = $modul->ikon;
            $this->warna = $modul->warna ?: '#64748b';
            $this->no_urut = $modul->no_urut;
            $this->status_aktif = (bool) $modul->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->modul_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        if (!$this->modul_id) {
            $this->kode = \Illuminate\Support\Str::slug($this->nama, '_');
        }

        // Validate unique kode excluding current if editing
        $kodeRule = 'required|string|max:50|unique:modul,kode';
        if ($this->modul_id) {
            $kodeRule .= ',' . $this->modul_id;
        }

        $this->validate([
            'kode' => $kodeRule,
            'nama' => 'required|string|max:100',
            'ikon' => 'nullable|string|max:50',
            'warna' => 'nullable|string|max:7|regex:/^#[0-9a-fA-F]{6}$/',
            'no_urut' => 'required|integer|min:0',
        ]);

        $data = [
            'kode' => $this->kode,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'ikon' => $this->ikon,
            'warna' => $this->warna ?: null,
            'no_urut' => $this->no_urut,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->modul_id) {
            DB::table('modul')->where('id', $this->modul_id)->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'modul', "Mengubah modul: {$this->nama}", 'Modul', $this->modul_id, $this->nama);
            session()->flash('success', 'Modul berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('modul')->insertGetId($data);
            UserActivityLogger::log('tambah', 'administrator', 'modul', "Menambah modul baru: {$this->nama}", 'Modul', $id, $this->nama);
            session()->flash('success', 'Modul berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $modul = DB::table('modul')->find($id);

        // Modul Administrator gak boleh dihapus siapa pun (FSD §8 backlog
        // #4) -- Manajemen Pengguna/Hak Akses/Menu Sistem semua hidup di
        // situ, aplikasi bakal rusak total kalau ini kehapus. Guard di
        // backend, bukan cuma sembunyikan tombol di UI (yg gampang dilewati
        // lewat manipulasi request Livewire).
        if ($modul && $modul->kode === 'administrator') {
            session()->flash('error', 'Modul Administrator tidak dapat dihapus.');
            return;
        }

        // Check if modul is in use before deleting (e.g., has menus)
        $hasMenus = DB::table('menu')->where('modul_id', $id)->exists();

        if ($hasMenus) {
            session()->flash('error', 'Modul tidak dapat dihapus karena masih memiliki menu.');
            return;
        }

        DB::table('modul')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'modul', "Menghapus modul: ".($modul->nama ?? $id), 'Modul', $id, $modul->nama ?? null);
        session()->flash('success', 'Modul berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->modul_id = null;
        $this->kode = '';
        $this->nama = '';
        $this->deskripsi = '';
        $this->ikon = '';
        $this->warna = '#64748b';
        $this->no_urut = 0;
        $this->status_aktif = true;
    }
}
