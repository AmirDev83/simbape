<?php

namespace App\Livewire\Persediaan\Barang;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;

/**
 * Master Barang (Data Barang) -- 2 dari 2 tabel flat pengganti "Kode
 * Rekening Barang" (keputusan user 2026-08-08, lihat JenisBarang\Index).
 * `kode` di-auto-suggest sbg "{kode jenis_barang}.0001" dst (persis pola
 * sistem lama `ms_akun8`, dicontohkan user via screenshot "Data Unit"
 * form) TAPI tetap field teks biasa yg bisa ditimpa manual -- BUKAN
 * dikunci/readonly. Global, TIDAK terikat opd_id, TIDAK ada link ke
 * kode_anggaran (dikonfirmasi user -- itu dipilih sendiri di form RKA).
 * Dipindah dari Administrator ke Persediaan 2026-08-09 (konsolidasi menu).
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $filterJenisBarangId = '';
    public $isModalOpen = false;

    public $barang_id;
    public $jenis_barang_id;
    public $kode;
    public $nama;
    public $satuan;
    public $spesifikasi;
    public $harga;
    public $status_aktif = true;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterJenisBarangId()
    {
        $this->resetPage();
    }

    public function render()
    {
        $items = DB::table('barang')
            ->join('jenis_barang', 'barang.jenis_barang_id', '=', 'jenis_barang.id')
            ->select('barang.*', 'jenis_barang.nama as nama_jenis_barang', 'jenis_barang.kode as kode_jenis_barang')
            ->where(function ($q) {
                $q->where('barang.kode', 'like', '%' . $this->search . '%')
                  ->orWhere('barang.nama', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterJenisBarangId, fn ($q) => $q->where('barang.jenis_barang_id', $this->filterJenisBarangId))
            ->orderBy('barang.nama')
            ->paginate($this->perPage);

        return view('livewire.persediaan.barang.index', [
            'items' => $items,
            'jenisBarangList' => DB::table('jenis_barang')->where('status_aktif', true)->orderBy('nama')->get(),
        ])->layout('layouts.app');
    }

    /**
     * Auto-suggest kode "{kode jenis_barang}.0001" dst begitu Jenis Barang
     * dipilih (cuma saat TAMBAH baru, jangan timpa kode existing saat
     * edit) -- tetap boleh ditimpa manual sesudahnya, ini cuma prefill.
     */
    public function updatedJenisBarangId($value): void
    {
        if ($this->barang_id || ! $value) {
            return;
        }

        $jenisBarang = DB::table('jenis_barang')->find($value);
        if (! $jenisBarang) {
            return;
        }

        $urutan = DB::table('barang')->where('jenis_barang_id', $value)->count() + 1;
        $this->kode = $jenisBarang->kode . '.' . str_pad($urutan, 4, '0', STR_PAD_LEFT);
    }

    public function create()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = DB::table('barang')->find($id);
        if ($item) {
            $this->barang_id = $item->id;
            $this->jenis_barang_id = $item->jenis_barang_id;
            $this->kode = $item->kode;
            $this->nama = $item->nama;
            $this->satuan = $item->satuan;
            $this->spesifikasi = $item->spesifikasi;
            $this->harga = $item->harga;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->barang_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $kodeRule = 'required|string|max:50|unique:barang,kode';
        if ($this->barang_id) {
            $kodeRule .= ',' . $this->barang_id;
        }

        $this->validate([
            'jenis_barang_id' => 'required|exists:jenis_barang,id',
            'kode' => $kodeRule,
            'nama' => 'required|string|max:255',
            'satuan' => 'nullable|string|max:30',
            'spesifikasi' => 'nullable|string|max:255',
            'harga' => 'nullable|numeric|min:0',
        ]);

        $data = [
            'jenis_barang_id' => $this->jenis_barang_id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'satuan' => $this->satuan,
            'spesifikasi' => $this->spesifikasi,
            'harga' => $this->harga ?: null,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->barang_id) {
            DB::table('barang')->where('id', $this->barang_id)->update($data);
            UserActivityLogger::log('ubah', 'persediaan', 'barang', "Mengubah Barang: {$this->kode} - {$this->nama}", 'Barang', $this->barang_id, $this->nama);
            session()->flash('success', 'Barang berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('barang')->insertGetId($data);
            UserActivityLogger::log('tambah', 'persediaan', 'barang', "Menambah Barang: {$this->kode} - {$this->nama}", 'Barang', $id, $this->nama);
            session()->flash('success', 'Barang berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = DB::table('barang')->find($id);
        DB::table('barang')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'barang', "Menghapus Barang: " . ($item->nama ?? $id), 'Barang', $id, $item->nama ?? null);
        session()->flash('success', 'Barang berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->barang_id = null;
        $this->jenis_barang_id = '';
        $this->kode = '';
        $this->nama = '';
        $this->satuan = '';
        $this->spesifikasi = '';
        $this->harga = '';
        $this->status_aktif = true;
    }
}
