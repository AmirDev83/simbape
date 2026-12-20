<?php

namespace App\Livewire\Concerns;

use App\Models\Rekanan;
use App\Services\UserActivityLogger;

/**
 * Tambah Rekanan langsung dari form transaksi (Order Barang, Penerimaan Hibah).
 * Butuh ChecksMenuAction & properti `$rekananId`; view: livewire.persediaan.partials.rekanan-cepat.
 */
trait TambahRekananCepat
{
    public $rekananModalOpen = false;
    public $rkNpwp;
    public $rkNama;
    public $rkDirektur;
    public $rkAlamat;
    public $rkKota;
    public $rkTelp;

    public function bukaRekanan()
    {
        if (! $this->izinkanRute('persediaan.rekanan.index', 'boleh_tambah')) {
            session()->flash('error', 'Anda tidak memiliki izin menambah Rekanan.');
            return;
        }

        $this->reset(['rkNpwp', 'rkNama', 'rkDirektur', 'rkAlamat', 'rkKota', 'rkTelp']);
        $this->resetValidation(['rkNpwp', 'rkNama', 'rkDirektur', 'rkAlamat', 'rkKota', 'rkTelp']);
        $this->rekananModalOpen = true;
    }

    public function simpanRekanan()
    {
        if (! $this->izinkanRute('persediaan.rekanan.index', 'boleh_tambah')) {
            $this->rekananModalOpen = false;
            session()->flash('error', 'Anda tidak memiliki izin menambah Rekanan.');
            return;
        }

        $this->validate([
            'rkNpwp' => 'required|string|max:30|unique:rekanan,npwp',
            'rkNama' => 'required|string|max:255',
            'rkDirektur' => 'nullable|string|max:150',
            'rkAlamat' => 'nullable|string',
            'rkKota' => 'nullable|string|max:100',
            'rkTelp' => 'nullable|string|max:50',
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => 'NPWP sudah terdaftar. Pilih dari daftar rekanan.',
            'max' => ':attribute terlalu panjang (maks :max karakter).',
        ], ['rkNpwp' => 'NPWP', 'rkNama' => 'Nama Perusahaan']);

        $rekanan = Rekanan::create([
            'npwp' => $this->rkNpwp,
            'nama_perusahaan' => $this->rkNama,
            'nama_direktur' => $this->rkDirektur ?: null,
            'alamat' => $this->rkAlamat ?: null,
            'kabupaten_kota' => $this->rkKota ?: null,
            'no_telp_fax' => $this->rkTelp ?: null,
            'status_aktif' => true,
            'dibuat_oleh' => auth()->id(),
        ]);
        UserActivityLogger::log('tambah', 'persediaan', 'rekanan', "Menambah Rekanan: {$rekanan->nama_perusahaan}", 'Rekanan', $rekanan->id, $rekanan->nama_perusahaan);

        $this->rekananId = $rekanan->id;
        $this->rekananModalOpen = false;
        $this->resetValidation('rekananId');
        session()->flash('success', 'Rekanan ditambahkan dan dipilih.');
    }
}
