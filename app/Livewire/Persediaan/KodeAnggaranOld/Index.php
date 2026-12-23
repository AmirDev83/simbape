<?php

namespace App\Livewire\Persediaan\KodeAnggaranOld;

use App\Models\KodeAnggaran;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * ⚠️ ARSIP -- TIDAK AKTIF (2026-08-09, dikonfirmasi user). Rekening
 * diputuskan jadi FLAT TOTAL (1 field kode lengkap, tanpa induk_id/level
 * sama sekali) -- lihat `Persediaan\KodeAnggaran\Index` yg sekarang jadi
 * versi aktifnya. Komponen INI (berjenjang, `induk_id`+`level`+prefix
 * terkunci+picker Induk) SENGAJA DISIMPAN sbg arsip, BUKAN dihapus --
 * kalau suatu saat pendekatan berjenjang mau diaktifkan lagi, tinggal
 * pindah balik namespace-nya + sambungkan ulang route/menu, gak perlu
 * bangun ulang dari nol. TIDAK ADA route/menu yg mengarah ke sini --
 * jangan dipanggil dari mana pun kecuali sengaja diaktifkan ulang.
 *
 * CRUD Rekening (Bagan Akun Standar / Kode Anggaran) -- hierarki 6 level
 * self-referencing. GLOBAL (bukan per-OPD) -- klasifikasi belanja baku
 * nasional (Kepmendagri), dipakai BERSAMA semua OPD, beda dgn Program/
 * Kegiatan/Sub Kegiatan yg per-OPD (lihat `StrukturAnggaran`).
 *
 * Listing tabel datar + cari + pagination (bukan drill-down explorer,
 * dirombak 2026-08-09 setelah lihat screenshot layar "Data Rekening" SIPD
 * asli -- SIPD sendiri gak pakai drill-down, cuma tabel datar diurutkan by
 * kode). Skema DB (`induk_id`/`level`) dipertahankan apa adanya.
 *
 * Induk dipilih EKSPLISIT lewat searchable-select di modal Tambah.
 * `induk_id` DIKUNCI saat Edit (gak bisa dipindah induk setelah dibuat).
 * Kode dipecah jadi prefix induk TERKUNCI (teks statis) + `noUrut` yg
 * diedit user, disatukan di `store()` -- guard anti-tampering pakai
 * `$item->induk_id` dari DB, bukan properti client-side.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $kode_anggaran_id;
    public $induk_id;
    public $kode;
    public $noUrut; // bagian kode SETELAH prefix induk -- ini yg diedit user kalau ada induk (kode="", noUrut="001")
    public $nama;
    public $status_aktif = true;

    const MAX_LEVEL = 6;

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

        $indukOptions = KodeAnggaran::where('level', '<', self::MAX_LEVEL)
            ->orderBy('kode')
            ->get()
            ->map(function ($k) {
                $k->nama = $k->kode . ' - ' . $k->nama;
                return $k;
            });

        return view('livewire.persediaan.kode-anggaran-old.index', [
            'items' => $items,
            'indukOptions' => $indukOptions,
            'indukTerpilih' => $this->induk_id ? KodeAnggaran::find($this->induk_id) : null,
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function updatedIndukId($value): void
    {
        if ($this->kode_anggaran_id) {
            return;
        }

        if (! $value) {
            $this->kode = '';
            $this->noUrut = null;
            return;
        }

        $induk = KodeAnggaran::find($value);
        if (! $induk) {
            return;
        }

        $urutan = KodeAnggaran::where('induk_id', $value)->count() + 1;
        $this->noUrut = str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }

    public function edit($id)
    {
        $item = KodeAnggaran::find($id);
        if ($item) {
            $this->kode_anggaran_id = $item->id;
            $this->induk_id = $item->induk_id;
            $this->nama = $item->nama;
            $this->status_aktif = (bool) $item->status_aktif;

            if ($item->induk_id) {
                $induk = KodeAnggaran::find($item->induk_id);
                $prefix = $induk ? $induk->kode . '.' : '';
                $this->noUrut = ($prefix && str_starts_with($item->kode, $prefix))
                    ? substr($item->kode, strlen($prefix))
                    : $item->kode;
                $this->kode = '';
            } else {
                $this->kode = $item->kode;
                $this->noUrut = null;
            }

            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->kode_anggaran_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $item = $this->kode_anggaran_id ? KodeAnggaran::find($this->kode_anggaran_id) : null;

        if ($this->kode_anggaran_id && ! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->closeModal();
            return;
        }

        $indukId = $item ? $item->induk_id : $this->induk_id;

        $this->validate([
            'induk_id' => 'nullable|exists:kode_anggaran,id',
            'kode' => $indukId ? 'nullable' : 'required|string|max:30',
            'noUrut' => $indukId ? 'required|string|max:20' : 'nullable',
            'nama' => 'required|string|max:255',
        ]);

        $induk = $indukId ? KodeAnggaran::find($indukId) : null;
        $kodeFinal = $induk ? $induk->kode . '.' . $this->noUrut : $this->kode;

        if ($item) {
            $item->update([
                'kode' => $kodeFinal,
                'nama' => $this->nama,
                'status_aktif' => $this->status_aktif,
            ]);
            UserActivityLogger::log('ubah', 'persediaan', 'kode-anggaran', "Mengubah Rekening: {$kodeFinal} - {$this->nama}", 'KodeAnggaran', $item->id, $this->nama);
            session()->flash('success', 'Rekening berhasil diperbarui.');
        } else {
            $level = $induk ? $induk->level + 1 : 1;

            if ($level > self::MAX_LEVEL) {
                session()->flash('error', 'Sudah mencapai level maksimal (' . self::MAX_LEVEL . ').');
                $this->closeModal();
                return;
            }

            $item = KodeAnggaran::create([
                'induk_id' => $this->induk_id ?: null,
                'level' => $level,
                'kode' => $kodeFinal,
                'nama' => $this->nama,
                'status_aktif' => $this->status_aktif,
            ]);
            UserActivityLogger::log('tambah', 'persediaan', 'kode-anggaran', "Menambah Rekening: {$kodeFinal} - {$this->nama}", 'KodeAnggaran', $item->id, $this->nama);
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

        if ($item->anak()->exists()) {
            session()->flash('error', 'Tidak dapat dihapus karena masih memiliki sub-kode di bawahnya. Hapus dulu semua sub-kode-nya.');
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
        $this->induk_id = null;
        $this->kode = '';
        $this->noUrut = null;
        $this->nama = '';
        $this->status_aktif = true;
    }
}
