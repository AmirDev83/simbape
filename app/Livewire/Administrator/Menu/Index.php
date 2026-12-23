<?php

namespace App\Livewire\Administrator\Menu;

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
    public $filterModul = '';
    public $isModalOpen = false;

    public function mount()
    {
        $firstModul = DB::table('modul')->orderBy('no_urut')->first();
        if ($firstModul) {
            $this->filterModul = $firstModul->id;
        }
    }
    
    // Form fields
    public $menu_id;
    public $modul_id;
    public $induk_id;
    public $kode;
    public $nama;
    public $nama_rute;
    public $ikon;
    public $no_urut;
    public $status_aktif = true;

    protected $rules = [
        'modul_id' => 'required|exists:modul,id',
        'induk_id' => 'nullable|exists:menu,id',
        'kode' => 'required|string|max:50',
        'nama' => 'required|string|max:100',
        'nama_rute' => 'nullable|string|max:150',
        'ikon' => 'nullable|string|max:100',
        'no_urut' => 'required|integer|min:0',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }
    
    public function updatingFilterModul()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = DB::table('menu')
            ->leftJoin('modul', 'menu.modul_id', '=', 'modul.id')
            ->leftJoin('menu as parent', 'menu.induk_id', '=', 'parent.id')
            ->select('menu.*', 'modul.nama as nama_modul', 'parent.nama as nama_induk');

        if ($this->search) {
            $query->where(function($q) {
                $q->where('menu.nama', 'like', '%' . $this->search . '%')
                  ->orWhere('menu.kode', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterModul) {
            $query->where('menu.modul_id', $this->filterModul);
        }

        $menus = $query->orderBy('menu.modul_id')
                      ->orderBy('menu.induk_id')
                      ->orderBy('menu.no_urut')
                      ->paginate($this->perPage);

        $moduls = DB::table('modul')->orderBy('no_urut')->get();
        
        // For parent dropdown in the form
        $parentMenus = collect();
        if ($this->modul_id) {
            $parentMenus = DB::table('menu')
                ->where('modul_id', $this->modul_id)
                ->whereNull('induk_id')
                ->where('id', '!=', $this->menu_id ?? 0)
                ->orderBy('no_urut')
                ->get();
        }

        return view('livewire.administrator.menu.index', [
            'menus' => $menus,
            'moduls' => $moduls,
            'parentMenus' => $parentMenus,
        ])->layout('layouts.app');
    }

    // When module changes in form, reset parent
    public function updatedModulId()
    {
        $this->induk_id = null;
        $this->generateKode();
    }
    
    public function updatedIndukId()
    {
        $this->generateKode();
    }

    public function updatedNama()
    {
        $this->generateKode();
    }

    private function generateKode()
    {
        // Hanya auto-generate saat membuat menu baru (belum tersimpan di database)
        if (!$this->menu_id && $this->modul_id && $this->nama) {
            $modul = DB::table('modul')->find($this->modul_id);
            if ($modul) {
                $shortModul = substr($modul->kode, 0, 3); // misal: administrator -> adm
                $slugNama = \Illuminate\Support\Str::slug($this->nama, '_');
                
                if ($this->induk_id) {
                    $parent = DB::table('menu')->find($this->induk_id);
                    if ($parent) {
                        $this->kode = $parent->kode . '.' . $slugNama;
                    }
                } else {
                    $this->kode = $shortModul . '.' . $slugNama;
                }
            }
        }
    }

    public function create()
    {
        $this->resetFields();
        
        // Auto-select modul_id jika filterModul sedang aktif
        if ($this->filterModul) {
            $this->modul_id = $this->filterModul;
        }
        
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $menu = DB::table('menu')->find($id);
        if ($menu) {
            $this->menu_id = $menu->id;
            $this->modul_id = $menu->modul_id;
            $this->induk_id = $menu->induk_id;
            $this->kode = $menu->kode;
            $this->nama = $menu->nama;
            $this->nama_rute = $menu->nama_rute;
            $this->ikon = $menu->ikon;
            $this->no_urut = $menu->no_urut;
            $this->status_aktif = (bool) $menu->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->menu_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        if (empty($this->kode)) {
            $this->generateKode();
        }

        $kodeRule = 'required|string|max:50|unique:menu,kode';
        if ($this->menu_id) {
            $kodeRule .= ',' . $this->menu_id;
        }

        $this->validate([
            'modul_id' => 'required|exists:modul,id',
            'induk_id' => 'nullable|exists:menu,id',
            'kode' => $kodeRule,
            'nama' => 'required|string|max:100',
            'nama_rute' => 'nullable|string|max:150',
            'ikon' => 'nullable|string|max:100',
            'no_urut' => 'required|integer|min:0',
        ]);

        $data = [
            'modul_id' => $this->modul_id,
            'induk_id' => $this->induk_id ?: null,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'nama_rute' => $this->nama_rute,
            'ikon' => $this->ikon,
            'no_urut' => $this->no_urut,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->menu_id) {
            DB::table('menu')->where('id', $this->menu_id)->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'menu', "Mengubah menu: {$this->nama}", 'Menu', $this->menu_id, $this->nama);
            session()->flash('success', 'Menu berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('menu')->insertGetId($data);
            UserActivityLogger::log('tambah', 'administrator', 'menu', "Menambah menu baru: {$this->nama}", 'Menu', $id, $this->nama);
            session()->flash('success', 'Menu berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        // Check if menu has children
        $hasChildren = DB::table('menu')->where('induk_id', $id)->exists();

        if ($hasChildren) {
            session()->flash('error', 'Menu tidak dapat dihapus karena masih memiliki sub-menu.');
            return;
        }

        $menu = DB::table('menu')->find($id);
        DB::table('menu')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'menu', "Menghapus menu: ".($menu->nama ?? $id), 'Menu', $id, $menu->nama ?? null);
        session()->flash('success', 'Menu berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->menu_id = null;
        $this->modul_id = '';
        $this->induk_id = '';
        $this->kode = '';
        $this->nama = '';
        $this->nama_rute = '';
        $this->ikon = '';
        $this->no_urut = 0;
        $this->status_aktif = true;
    }
}
