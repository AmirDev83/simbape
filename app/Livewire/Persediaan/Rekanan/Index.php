<?php

namespace App\Livewire\Persediaan\Rekanan;

use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * Data Rekanan (CV/PT/UD) -- global, dipakai bersama semua OPD/UPT
 * (dikonfirmasi user 2026-08-08, sama pola dgn Kode Anggaran). Dedup via
 * NPWP (unique constraint). "Kode" tampilan = id, TIDAK ada input manual.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $rekanan_id;
    public $npwp;
    public $nama_perusahaan;
    public $nama_direktur;
    public $alamat;
    public $kabupaten_kota;
    public $no_telp_fax;
    public $status_aktif = true;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $items = DB::table('rekanan')
            ->where(function ($q) {
                $q->where('nama_perusahaan', 'like', '%' . $this->search . '%')
                  ->orWhere('npwp', 'like', '%' . $this->search . '%')
                  ->orWhere('nama_direktur', 'like', '%' . $this->search . '%');
            })
            ->orderBy('nama_perusahaan')
            ->paginate($this->perPage);

        return view('livewire.persediaan.rekanan.index', [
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
        $item = DB::table('rekanan')->find($id);
        if ($item) {
            $this->rekanan_id = $item->id;
            $this->npwp = $item->npwp;
            $this->nama_perusahaan = $item->nama_perusahaan;
            $this->nama_direktur = $item->nama_direktur;
            $this->alamat = $item->alamat;
            $this->kabupaten_kota = $item->kabupaten_kota;
            $this->no_telp_fax = $item->no_telp_fax;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->rekanan_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $npwpRule = 'required|string|max:30|unique:rekanan,npwp';
        if ($this->rekanan_id) {
            $npwpRule .= ',' . $this->rekanan_id;
        }

        $this->validate([
            'npwp' => $npwpRule,
            'nama_perusahaan' => 'required|string|max:255',
            'nama_direktur' => 'nullable|string|max:150',
            'alamat' => 'nullable|string',
            'kabupaten_kota' => 'nullable|string|max:100',
            'no_telp_fax' => 'nullable|string|max:50',
        ]);

        $data = [
            'npwp' => $this->npwp,
            'nama_perusahaan' => $this->nama_perusahaan,
            'nama_direktur' => $this->nama_direktur ?: null,
            'alamat' => $this->alamat ?: null,
            'kabupaten_kota' => $this->kabupaten_kota ?: null,
            'no_telp_fax' => $this->no_telp_fax ?: null,
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ];

        if ($this->rekanan_id) {
            DB::table('rekanan')->where('id', $this->rekanan_id)->update($data);
            UserActivityLogger::log('ubah', 'persediaan', 'rekanan', "Mengubah Rekanan: {$this->nama_perusahaan}", 'Rekanan', $this->rekanan_id, $this->nama_perusahaan);
            session()->flash('success', 'Data Rekanan berhasil diperbarui.');
        } else {
            $data['dibuat_oleh'] = auth()->id();
            $data['created_at'] = now();
            $id = DB::table('rekanan')->insertGetId($data);
            UserActivityLogger::log('tambah', 'persediaan', 'rekanan', "Menambah Rekanan: {$this->nama_perusahaan}", 'Rekanan', $id, $this->nama_perusahaan);
            session()->flash('success', 'Data Rekanan berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = DB::table('rekanan')->find($id);
        DB::table('rekanan')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'rekanan', "Menghapus Rekanan: " . ($item->nama_perusahaan ?? $id), 'Rekanan', $id, $item->nama_perusahaan ?? null);
        session()->flash('success', 'Data Rekanan berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->rekanan_id = null;
        $this->npwp = '';
        $this->nama_perusahaan = '';
        $this->nama_direktur = '';
        $this->alamat = '';
        $this->kabupaten_kota = '';
        $this->no_telp_fax = '';
        $this->status_aktif = true;
    }
}
