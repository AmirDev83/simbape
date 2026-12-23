<?php

namespace App\Livewire\Persediaan\RencanaAnggaran;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Exports\RencanaAnggaranExport;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Barang;
use App\Models\DataPengurusPekerjaan;
use App\Models\Opd;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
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
    use PakaiOpdAktif;

    use ChecksMenuAction, WithPagination, DenganPerPage;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    public $detailModalOpen = false;
    #[Locked]
    public $detailRkaId;

    // ── Daftar Order milik 1 RKA ──
    public bool $orderModalOpen = false;
    #[Locked]
    public $orderRkaId;

    // ── Tetapkan PPTK per sub kegiatan ──
    public bool $pptkModalOpen = false;
    public array $pilihanPptk = [];
    #[Locked]
    public array $pptkAwal = [];
    public $isiSemuaPptk = '';
    public $editDetailId;
    public $barangId;
    public $kuantitas;
    public $hargaSatuan;

    public function mount()
    {
        $this->tahunAnggaran = $this->tahunAnggaran ?: DataPengurusPekerjaan::tahunAktif();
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

    private function isPptk(): bool
    {
        return (bool) auth()->user()?->isPptk();
    }

    /** RKA yang boleh dilihat pada tahun terpilih: PPTK = tugasnya (lintas OPD), lainnya = OPD/UPT aktif. */
    private function kueriDasar(): Builder
    {
        $query = RencanaAnggaran::where('tahun_anggaran', $this->tahunAnggaran);

        return $this->isPptk()
            ? $query->where('pptk_id', (int) auth()->user()->pegawai_id)
            : $query->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId);
    }

    /** Operator tidak boleh menggeser OPD/UPT lewat URL. */
    private function kunciScope(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }
    }

    private function bolehTetapkanPptk(): bool
    {
        return ! $this->isPptk() && $this->izinkanRute('persediaan.data-pengurus-pekerjaan.index', 'boleh_ubah');
    }

    public function bukaPptk(): void
    {
        $this->kunciScope();
        if (! $this->opdId || ! $this->bolehTetapkanPptk()) {
            session()->flash('error', 'Anda tidak memiliki izin menetapkan PPTK.');
            return;
        }
        if (DataPengurusPekerjaan::daftarPptk($this->opdId, $this->unitKerjaId)->isEmpty()) {
            session()->flash('error', 'Belum ada PPTK. Tambahkan dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        // Nilai seragam per sub kegiatan; campuran/kosong = ''.
        $this->pptkAwal = $this->kueriDasar()->get(['sub_kegiatan_id', 'pptk_id'])
            ->groupBy('sub_kegiatan_id')
            ->map(fn ($r) => $r->pluck('pptk_id')->unique()->count() === 1 ? (string) $r->first()->pptk_id : '')
            ->all();
        $this->pilihanPptk = $this->pptkAwal;
        // Hanya 1 PPTK: sudah terpilih di sub kegiatan yang kosong, tinggal Simpan.
        if ($tunggal = DataPengurusPekerjaan::pptkTunggal($this->opdId, $this->unitKerjaId)) {
            foreach ($this->kueriDasar()->get(['sub_kegiatan_id', 'pptk_id'])->groupBy('sub_kegiatan_id') as $sub => $baris) {
                if ($baris->whereNotNull('pptk_id')->isEmpty()) {
                    $this->pilihanPptk[$sub] = (string) $tunggal;
                }
            }
        }
        $this->isiSemuaPptk = '';
        $this->pptkModalOpen = true;
    }

    public function updatedIsiSemuaPptk($value): void
    {
        if (! $value) {
            return;
        }
        foreach ($this->pilihanPptk as $sub => $pilihan) {
            if (! $pilihan) {
                $this->pilihanPptk[$sub] = (string) $value;
            }
        }
    }

    /** Kosongkan semua pilihan di form; baru tersimpan setelah klik Simpan. */
    public function kosongkanPptk(): void
    {
        $this->kunciScope();
        // Sub kegiatan campuran nilai awalnya '' juga: tandai supaya ikut dikosongkan.
        foreach ($this->kueriDasar()->whereNotNull('pptk_id')->pluck('sub_kegiatan_id') as $sub) {
            if (($this->pptkAwal[$sub] ?? '') === '') {
                $this->pptkAwal[$sub] = '*';
            }
        }
        $this->pilihanPptk = array_map(fn () => '', $this->pilihanPptk);
        $this->isiSemuaPptk = '';
    }

    public function simpanPptk(): void
    {
        $this->kunciScope();
        if (! $this->opdId || ! $this->bolehTetapkanPptk()) {
            $this->pptkModalOpen = false;
            session()->flash('error', 'Anda tidak memiliki izin menetapkan PPTK.');
            return;
        }

        $sah = DataPengurusPekerjaan::daftarPptk($this->opdId, $this->unitKerjaId)->pluck('pegawai_id')->map(fn ($i) => (string) $i)->all();
        $diubah = 0;
        foreach ($this->pilihanPptk as $sub => $pegawaiId) {
            $pegawaiId = (string) $pegawaiId;
            if ($pegawaiId === ($this->pptkAwal[$sub] ?? '') || ($pegawaiId !== '' && ! in_array($pegawaiId, $sah, true))) {
                continue;
            }
            $this->kueriDasar()->where('sub_kegiatan_id', (int) $sub)->update(['pptk_id' => $pegawaiId ?: null]);
            $diubah++;
        }

        if ($diubah) {
            UserActivityLogger::log('ubah', 'persediaan', 'data-rka', "Menetapkan PPTK pada {$diubah} sub kegiatan tahun {$this->tahunAnggaran}", 'RencanaAnggaran', (string) $this->opdId, null);
        }
        session()->flash('success', $diubah ? "PPTK {$diubah} sub kegiatan disimpan." : 'Tidak ada perubahan PPTK.');
        $this->pptkModalOpen = false;
    }

    public function bukaOrderRka($id): void
    {
        $this->kunciScope();
        if (! $this->kueriDasar()->whereKey($id)->exists()) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        // Hanya 1 order -> langsung buka rinciannya; lebih dari 1 -> pilih dulu dari daftar.
        $order = \App\Models\PesananBarang::where('rencana_anggaran_id', $id)->pluck('id');
        if ($order->count() === 1 && $this->izinkanRute('persediaan.pengadaan.index', 'boleh_lihat')) {
            $this->dispatch('lihat-order', id: $order->first());
            return;
        }
        $this->orderRkaId = (int) $id;
        $this->orderModalOpen = true;
    }

    /** Order dibuat dari halaman ini -> muat ulang daftar (status RKA berubah). */
    #[\Livewire\Attributes\On('order-dibuat')]
    #[\Livewire\Attributes\On('order-berubah')]
    public function segarkanSetelahOrder(): void
    {
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        $isPptk = $this->isPptk();
        if ($isPptk) {
            $this->opdId = null;
            $this->unitKerjaId = null;
        } elseif (! $istimewa) {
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

        if ($this->opdId || $isPptk) {
            // Query dasar (OPD/UPT/Tahun) dipakai 2 kali TERPISAH: (1) agregat
            // total/kartu statistik HARUS dari SELURUH baris tahun itu (bukan
            // cuma halaman yg lagi ditampilkan), (2) query tabel yg kena
            // filter pencarian + pagination. Dipisah biar kartu statistik gak
            // ikut menyusut pas user cuma nyari 1 baris spesifik.
            $queryDasar = fn () => $this->kueriDasar();

            $totalPaguAnggaran = $queryDasar()->sum('pagu_anggaran');
            $totalRincianSemua = $queryDasar()->sum('total_rincian');
            $jumlahBarisRka = $queryDasar()->count();
            $jumlahKegiatan = $queryDasar()->distinct('sub_kegiatan_id')->count('sub_kegiatan_id');

            $daftar = $this->terapkanPencarian($queryDasar())
                ->withCount('detail')
                ->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk', 'opd'])
                ->orderByDesc('id')
                ->paginate($this->perPage);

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

        $jumlahOrder = $daftar->isEmpty() ? collect() : \App\Models\PesananBarang::whereIn('rencana_anggaran_id', $daftar->pluck('id'))
            ->selectRaw('rencana_anggaran_id, count(*) as n')->groupBy('rencana_anggaran_id')->pluck('n', 'rencana_anggaran_id');
        $orderRka = $this->orderModalOpen ? $this->kueriDasar()->with(['subKegiatan', 'kodeAnggaran'])->find($this->orderRkaId) : null;
        $daftarOrder = $orderRka
            ? \App\Models\PesananBarang::where('rencana_anggaran_id', $orderRka->id)->with(['rekanan', 'item.barang'])->orderByDesc('id')->get()
            : collect();

        return view('livewire.persediaan.rencana-anggaran.index', [
            'jumlahOrder' => $jumlahOrder,
            'orderRka' => $orderRka,
            'daftarOrder' => $daftarOrder,
            'bolehProses' => $this->izinkanRute('persediaan.pengadaan.index', 'boleh_lihat'),
            'isPptk' => $isPptk,
            'ppkAda' => $this->opdId && DataPengurusPekerjaan::daftarPptk($this->opdId, $this->unitKerjaId)->isNotEmpty(),
            'bolehTetapkanPptk' => $this->opdId && $this->bolehTetapkanPptk(),
            'jumlahTanpaPptk' => $this->opdId ? $this->kueriDasar()->whereNull('pptk_id')->distinct()->count('sub_kegiatan_id') : 0,
            'daftarPptk' => $this->pptkModalOpen ? DataPengurusPekerjaan::daftarPptk($this->opdId, $this->unitKerjaId) : collect(),
            // PPTK yang tercatat di RKA (mis. tahun lalu) tetapi sudah tidak di daftar.
            'pptkKeluar' => $this->pptkModalOpen
                ? \App\Models\Pegawai::whereIn('id', array_filter($this->pptkAwal))
                    ->whereNotIn('id', DataPengurusPekerjaan::daftarPptk($this->opdId, $this->unitKerjaId)->pluck('pegawai_id'))
                    ->pluck('nama', 'id')
                : collect(),
            'subKegiatanList' => $this->pptkModalOpen
                ? \App\Models\SubKegiatanAnggaran::whereIn('id', array_keys($this->pilihanPptk))->orderBy('kode')->get()
                : collect(),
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

        $this->kunciScope();
        if (! $this->opdId && ! $this->isPptk()) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $query = $this->terapkanPencarian($this->kueriDasar())->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk'])->orderByDesc('id');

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
        $this->kunciScope();
        $item = $this->kueriDasar()->find($rkaId);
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
