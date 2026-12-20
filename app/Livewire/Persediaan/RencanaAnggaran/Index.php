<?php

namespace App\Livewire\Persediaan\RencanaAnggaran;

use App\Exports\RencanaAnggaranExport;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Barang;
use App\Models\Opd;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * RKA (Rencana Kebutuhan Anggaran) -- header (`rencana_anggaran`) + detail
 * per barang (`rencana_anggaran_detail`, pola invoice), lihat FSD §9
 * v3.31-v3.37.
 *
 * `total_rincian` header SELALU dihitung ulang dari SUM(subtotal) baris
 * detail setiap kali detail berubah -- TIDAK PERNAH diketik manual, dan
 * TIDAK BOLEH melebihi `pagu_anggaran` (diisi manual, batas resmi dari
 * DPA/SIPD) -- ditolak di `tambahDetail()` kalau bakal melebihi.
 *
 * `status` HANYA "draft" (bisa diedit/tambah-hapus detail) vs "bukan
 * draft" (terkunci) -- RKA SENGAJA TIDAK PUNYA aksi ubah status manual,
 * tahap lanjutan (proses/serah terima/selesai) itu nanti diubah OLEH
 * modul Pengadaan (belum dibangun), bukan dari sini.
 *
 * RKA hanya masuk lewat menu Import RKA; halaman ini untuk melihat. Rincian
 * barang hanya bisa dikoreksi Super Admin (`bolehKoreksi()`).
 */
class Index extends Component
{
    use ChecksMenuAction, WithPagination;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    public $detailModalOpen = false;
    public $detailRkaId;
    public $editDetailId;
    public $barangId;
    public $kuantitas;
    public $hargaSatuan;

    public function mount()
    {
        $this->tahunAnggaran = $this->tahunAnggaran ?: date('Y');
    }

    public function updatingOpdId(): void
    {
        $this->resetPage();
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
    }

    // ─── Pagination/pencarian (2026-08-10, susulan) -- reset ke halaman 1
    // tiap kali filter yg mempengaruhi hasil tabel berubah, biar gak
    // "nyangkut" di halaman 3 sementara hasil filter baru cuma py 1 halaman.
    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function updatingTahunAnggaran(): void
    {
        $this->resetPage();
    }

    public function updatingUnitKerjaId(): void
    {
        $this->resetPage();
    }

    /**
     * Filter pencarian `$cari` -- dipakai BERSAMA oleh `render()` (tabel
     * berpaginasi) & `exportExcel()` (semua baris cocok, tanpa paginasi),
     * biar hasil export SELALU sama persis dgn apa yg lagi ditampilkan di
     * tabel (2026-08-10, v3.55).
     */
    private function terapkanPencarian(Builder $query): Builder
    {
        if (! $this->cari) {
            return $query;
        }

        $cari = $this->cari;

        return $query->where(function ($q) use ($cari) {
            $q->where('no_rka', 'like', "%{$cari}%")
                ->orWhere('no_dokumen', 'like', "%{$cari}%")
                ->orWhereHas('subKegiatan', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"))
                ->orWhereHas('kodeAnggaran', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"))
                ->orWhereHas('sumberDana', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%"));
        });
    }

    /** Order dibuat dari halaman ini -> muat ulang daftar (status RKA berubah). */
    #[\Livewire\Attributes\On('order-dibuat')]
    public function segarkanSetelahOrder(): void
    {
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        if (! $istimewa) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }

        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $unitKerjaList = $opd ? UnitKerja::where('opd_id', $opd->id)->where('status_aktif', true)->orderBy('nama')->get() : collect();
        $unitKerjaTerpilih = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : null;

        $daftar = collect();
        $totalPaguAnggaran = 0;
        $totalRincianSemua = 0;
        $jumlahBarisRka = 0;
        $jumlahKegiatan = 0;

        if ($this->opdId) {
            // Query dasar (OPD/UPT/Tahun) dipakai 2 kali TERPISAH: (1) agregat
            // total/kartu statistik HARUS dari SELURUH baris tahun itu (bukan
            // cuma halaman yg lagi ditampilkan), (2) query tabel yg kena
            // filter pencarian + pagination. Dipisah biar kartu statistik gak
            // ikut menyusut pas user cuma nyari 1 baris spesifik.
            $queryDasar = fn () => RencanaAnggaran::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun_anggaran', $this->tahunAnggaran);

            $totalPaguAnggaran = $queryDasar()->sum('pagu_anggaran');
            $totalRincianSemua = $queryDasar()->sum('total_rincian');
            $jumlahBarisRka = $queryDasar()->count();
            $jumlahKegiatan = $queryDasar()->distinct('sub_kegiatan_id')->count('sub_kegiatan_id');

            $daftar = $this->terapkanPencarian($queryDasar())
                ->withCount('detail')
                ->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk'])
                ->orderByDesc('id')
                ->paginate(10);

        }

        $detailRka = $this->detailRkaId ? RencanaAnggaran::with(['subKegiatan', 'sumberDana'])->find($this->detailRkaId) : null;
        $detailList = $detailRka
            ? RencanaAnggaranDetail::where('rencana_anggaran_id', $detailRka->id)->with('barang')->orderBy('id')->get()
            : collect();

        // Ribuan barang: dimuat hanya saat form koreksi benar-benar tampil, supaya
        // halaman daftar tidak ikut membawa semuanya.
        $barangList = $detailRka && $this->bolehKoreksi()
            ? Barang::where('status_aktif', true)->orderBy('nama')->get()
                ->map(fn ($b) => tap($b, fn ($b) => $b->nama = "{$b->kode} - {$b->nama}"))
            : collect();

        return view('livewire.persediaan.rencana-anggaran.index', [
            'ppkAda' => $this->opdId && \App\Models\DataPengurusPekerjaan::ppk($this->opdId, $this->unitKerjaId) !== null,
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'totalPaguAnggaran' => $totalPaguAnggaran,
            'totalRincianSemua' => $totalRincianSemua,
            'jumlahBarisRka' => $jumlahBarisRka,
            'jumlahKegiatan' => $jumlahKegiatan,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'detailRka' => $detailRka,
            'detailList' => $detailList,
            'barangList' => $barangList,
            'bolehOrder' => $this->izinkanRute('persediaan.pengadaan.index', 'boleh_tambah'),
        ])->layout('layouts.app');
    }

    // ─── Header (RKA) ───────────────────────────────────────────────────

    /**
     * Export RKA ke Excel (2026-08-10, v3.55) -- SAMA cakupan data dgn yg
     * lagi ditampilkan di tabel (OPD/UPT/Tahun aktif + filter `$cari` kalau
     * diisi), TANPA paginasi (semua baris cocok, bukan cuma 1 halaman).
     * Livewire 3 native support: return response download dari action
     * method langsung trigger unduhan browser, gak perlu event/dispatch.
     */
    public function exportExcel()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $query = $this->terapkanPencarian(
            RencanaAnggaran::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun_anggaran', $this->tahunAnggaran)
        )->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk'])->orderByDesc('id');

        $namaFile = "RKA_{$this->tahunAnggaran}_" . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new RencanaAnggaranExport($query), $namaFile);
    }

    // RKA hanya masuk lewat menu Import RKA -- di halaman ini tidak ada tambah/edit/hapus.

    /** Koreksi rincian hasil import (mis. barang tanpa harga) hanya Super Admin. */
    public function bolehKoreksi(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    // ─── Detail (barang per RKA) ────────────────────────────────────────

    public function bukaDetail($rkaId)
    {
        $item = RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($rkaId);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->detailRkaId = $item->id;
        $this->resetDetailFields();
        $this->detailModalOpen = true;
    }

    public function updatedBarangId($value)
    {
        $barang = $value ? Barang::find($value) : null;
        $this->hargaSatuan = $barang?->harga;
    }

    /**
     * Edit baris detail yg SUDAH ada -- sebelumnya cuma tambah+hapus
     * (ubah kuantitas/harga = hapus baris lalu tambah ulang), dikonfirmasi
     * user 2026-08-16 "belum jadi masalah nyata" tapi minta dilengkapi.
     * Populate form yg SAMA dgn tambahDetail(), `tambahDetail()` sendiri
     * BRANCH create/update berdasar `$editDetailId` -- BUKAN method
     * terpisah, biar 1 form modal tetap dipakai ulang persis sama utk
     * tambah maupun ubah (pola sama spt modal Tambah/Edit RKA header).
     */
    public function editDetail($id)
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        if ($rka->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat mengubah detail.');
            return;
        }

        if (! $this->bolehKoreksi()) {
            return;
        }

        $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->find($id);
        if (! $detail) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->editDetailId = $detail->id;
        $this->barangId = $detail->barang_id;
        $this->kuantitas = $detail->kuantitas;
        $this->hargaSatuan = $detail->harga_satuan;
        $this->resetValidation();
    }

    public function batalEditDetail()
    {
        $this->resetDetailFields();
        $this->resetValidation();
    }

    public function tambahDetail()
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->detailModalOpen = false;
            return;
        }

        if ($rka->status !== 'draft') {
            $this->addError('barangId', 'RKA ini sudah tidak berstatus Draft, tidak dapat menambah detail lagi.');
            return;
        }

        if (! $this->bolehKoreksi()) {
            $this->detailModalOpen = false;
            return;
        }

        $this->validate([
            'barangId' => 'required|exists:barang,id',
            'kuantitas' => 'required|numeric|min:0.01',
            'hargaSatuan' => 'required|numeric|min:0',
        ]);

        $subtotalBaru = $this->kuantitas * $this->hargaSatuan;

        // Baris yg sedang diedit dikeluarkan dulu dari perhitungan "rincian
        // saat ini" -- kalau tidak, subtotal LAMA baris ini ikut kehitung
        // dobel bareng subtotal BARU-nya sendiri saat cek sisa pagu.
        $rincianSaatIni = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)
            ->when($this->editDetailId, fn ($q) => $q->where('id', '!=', $this->editDetailId))
            ->sum('subtotal');

        if (($rincianSaatIni + $subtotalBaru) > $rka->pagu_anggaran) {
            $sisa = $rka->pagu_anggaran - $rincianSaatIni;
            $this->addError('hargaSatuan', 'Melebihi Pagu Anggaran. Sisa pagu yang tersedia: Rp ' . number_format(max($sisa, 0), 0, ',', '.'));
            return;
        }

        $barang = Barang::find($this->barangId);

        if ($this->editDetailId) {
            $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->find($this->editDetailId);
            if (! $detail) {
                session()->flash('error', 'Data tidak ditemukan.');
                $this->resetDetailFields();
                return;
            }

            $nilaiLama = ['Barang' => $detail->barang?->nama, 'Kuantitas' => $detail->kuantitas, 'Harga Satuan' => $detail->harga_satuan, 'Subtotal' => $detail->subtotal];

            try {
                $detail->update([
                    'barang_id' => $this->barangId,
                    'kuantitas' => $this->kuantitas,
                    'harga_satuan' => $this->hargaSatuan,
                    'subtotal' => $subtotalBaru,
                ]);
            } catch (QueryException $e) {
                if ($e->getCode() === '23000') {
                    $this->addError('barangId', 'Barang ini sudah ada di baris lain RKA yang sama.');
                    return;
                }
                throw $e;
            }

            $this->hitungUlangRincian($rka);
            UserActivityLogger::log(
                'ubah', 'persediaan', 'rencana-anggaran',
                "Mengubah barang {$barang?->nama} di RKA {$rka->no_rka}",
                'RencanaAnggaranDetail', $detail->id, $rka->no_rka,
                $nilaiLama, ['Barang' => $barang?->nama, 'Kuantitas' => $this->kuantitas, 'Harga Satuan' => $this->hargaSatuan, 'Subtotal' => $subtotalBaru],
            );
            $this->resetDetailFields();
            session()->flash('success', 'Baris detail berhasil diubah.');
            return;
        }

        try {
            $detail = RencanaAnggaranDetail::create([
                'rencana_anggaran_id' => $rka->id,
                'barang_id' => $this->barangId,
                'kuantitas' => $this->kuantitas,
                'harga_satuan' => $this->hargaSatuan,
                'subtotal' => $subtotalBaru,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                $this->addError('barangId', 'Barang ini sudah ada di RKA yang sama. Hapus baris lama dulu kalau mau ubah kuantitas/harga.');
                return;
            }
            throw $e;
        }

        $this->hitungUlangRincian($rka);
        UserActivityLogger::log(
            'tambah', 'persediaan', 'rencana-anggaran',
            "Menambah barang {$barang?->nama} ({$this->kuantitas} {$barang?->satuan} x Rp " . number_format($this->hargaSatuan, 0, ',', '.') . " = Rp " . number_format($subtotalBaru, 0, ',', '.') . ") ke RKA {$rka->no_rka}",
            'RencanaAnggaranDetail', $detail->id, $rka->no_rka,
            null, ['Barang' => $barang?->nama, 'Kuantitas' => $this->kuantitas, 'Satuan' => $barang?->satuan, 'Harga Satuan' => $this->hargaSatuan, 'Subtotal' => $subtotalBaru, 'RKA' => $rka->no_rka],
        );
        $this->resetDetailFields();
        session()->flash('success', 'Baris detail berhasil ditambahkan.');
    }

    public function hapusDetail($id)
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            return;
        }

        if ($rka->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat menghapus detail.');
            return;
        }

        if (! $this->bolehKoreksi()) {
            return;
        }

        $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->with('barang')->find($id);
        if (! $detail) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $nilaiLama = ['Barang' => $detail->barang?->nama, 'Kuantitas' => $detail->kuantitas, 'Harga Satuan' => $detail->harga_satuan, 'Subtotal' => $detail->subtotal, 'RKA' => $rka->no_rka];
        $detail->delete();
        $this->hitungUlangRincian($rka);
        UserActivityLogger::log(
            'hapus', 'persediaan', 'rencana-anggaran',
            "Menghapus barang {$nilaiLama['Barang']} (Rp " . number_format($nilaiLama['Subtotal'], 0, ',', '.') . ") dari RKA {$rka->no_rka}",
            'RencanaAnggaranDetail', $id, $rka->no_rka,
            $nilaiLama, null,
        );
        session()->flash('success', 'Baris detail berhasil dihapus.');
    }

    private function hitungUlangRincian(RencanaAnggaran $rka): void
    {
        $total = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->sum('subtotal');
        $rka->update(['total_rincian' => $total]);
    }

    public function closeDetailModal()
    {
        $this->detailModalOpen = false;
        $this->detailRkaId = null;
        $this->resetDetailFields();
        $this->resetValidation();
    }

    private function resetDetailFields()
    {
        $this->editDetailId = null;
        $this->barangId = null;
        $this->kuantitas = null;
        $this->hargaSatuan = null;
    }
}
