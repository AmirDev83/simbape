<?php

namespace App\Livewire\Persediaan\Pengadaan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\DataPengurusPekerjaan;
use App\Models\ItemPesananBarang;
use App\Models\Opd;
use App\Models\PanitiaPph;
use App\Models\PesananBarang;
use App\Models\Rekanan;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pengadaan (Order Barang) -- 1 menu tunggal utk rantai 7 tahap (Order
 * Barang, Surat Rekanan/SPMK, Surat Pembelian, Surat Tugas, BAP Hasil
 * Penerimaan Pekerjaan, BAP Serah Terima Barang, BAP Penyerahan Barang),
 * BUKAN 7 komponen/route terpisah -- dikonfirmasi dari referensi UI user
 * (grid "Data Surat Pesanan" + panel rekap + tombol "Proses Selanjutnya"
 * kontekstual). Desain lengkap: lihat memory session
 * "pengadaan-order-barang-design" (19 poin keputusan, 2026-08-14).
 *
 * Alur singkat: (1) pilih RKA berstatus `draft`/`diproses` yang sisa
 * pagunya masih ada, pilih Rekanan, checklist barang dari
 * `rencana_anggaran_detail` RKA itu (kuantitas & harga ORDER bisa beda
 * dari RKA) -> simpan, RKA otomatis terkunci (keluar `draft`). (2)-(7)
 * tombol "Proses Selanjutnya" kontekstual (`bukaTahapForm()`) baca
 * `PesananBarang::tahapBerikutnya()`, buka form tahap itu SAJA -- field
 * tahap sebelumnya sudah terkunci begitu status maju (guard di
 * `simpanTahap()`, re-cek `tahapBerikutnya()` fresh dari DB).
 *
 * Guard 2 lapis WAJIB di `store()` (blocking, ikut pola app lama):
 * per-barang (kuantitas <= sisa_kuantitas baris RKA) & per-RKA (total
 * nilai ORDER <= sisa pagu RKA, dihitung dari harga ORDER aktual bukan
 * harga RKA).
 *
 * Tahap 7 (BAP Penyerahan Barang) WAJIB menambah `stok_opname` (titik
 * resmi barang masuk stok gudang lewat jalur Pengadaan) DAN
 * mensinkronkan ulang status RKA (`sinkronStatusRka()` -- otomatis
 * `selesai` kalau sisa pagu RKA sudah 0).
 */
class Index extends Component
{
    use ChecksMenuAction, HitungSisaRka, WithPagination;

    /** Order baru disimpan lewat FormOrder -> tampilkan panel detailnya. */
    #[On('order-dibuat')]
    public function orderDibuat(int $id): void
    {
        $this->selectedId = $id;
        $this->detailModalOpen = true;
    }

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    #[Url]
    public $statusFilter = '';

    // ── Panel detail (rekap 6 tahap) ──
    public $selectedId;
    public $detailModalOpen = false;

    // ── Modal tahap lanjutan (kontekstual, 1 modal utk tahap 2-7) ──
    public $tahapModalOpen = false;
    public $editMode = false; // true = koreksi tahap yg SUDAH lewat, false = lanjut ke tahap berikutnya
    public $tahapAktif;
    public $noSpmk;
    public $tglSpmk;
    public $noPembelian;
    public $tglPembelian;
    public $noSuratTugas;
    public $tglSuratTugas;
    public $noBaphp;
    public $tglBaphp;
    public $noBastb;
    public $tglBastb;
    public $penerimaPegawaiId;
    public $noBapeb;
    public $tglBapeb;

    // ── Kwitansi (paralel, TIDAK menggerbang status 7 tahap) ──
    public $kwitansiModalOpen = false;
    public $noBku;
    public $tglBku;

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

    public function updatingUnitKerjaId(): void
    {
        $this->resetPage();
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function updatingTahunAnggaran(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    private function terapkanPencarian(Builder $query): Builder
    {
        if (! $this->cari) {
            return $query;
        }

        $cari = $this->cari;

        return $query->where(function ($q) use ($cari) {
            $q->where('no_order', 'like', "%{$cari}%")
                ->orWhere('no_pesanan', 'like', "%{$cari}%")
                ->orWhereHas('rekanan', fn ($q2) => $q2->where('nama_perusahaan', 'like', "%{$cari}%"))
                ->orWhereHas('rencanaAnggaran.subKegiatan', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%"));
        });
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
        $jumlahTotal = 0;
        $jumlahBerjalan = 0;
        $jumlahSelesai = 0;
        $jumlahDibatalkan = 0;

        if ($this->opdId) {
            $queryDasar = fn () => PesananBarang::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereYear('tgl_pesanan', $this->tahunAnggaran);

            $jumlahTotal = $queryDasar()->count();
            $jumlahSelesai = $queryDasar()->where('status', 'selesai')->count();
            $jumlahDibatalkan = $queryDasar()->where('status', 'dibatalkan')->count();
            $jumlahBerjalan = $jumlahTotal - $jumlahSelesai - $jumlahDibatalkan;

            $query = $queryDasar();
            if ($this->statusFilter) {
                $query->where('status', $this->statusFilter);
            }

            $daftar = $this->terapkanPencarian($query)
                ->withCount('item')
                ->with(['rekanan', 'pptk', 'rencanaAnggaran.subKegiatan'])
                ->orderByDesc('id')
                ->paginate(10);

        }

        $selected = $this->selectedId ? PesananBarang::with([
            'rencanaAnggaran.subKegiatan', 'rencanaAnggaran.kodeAnggaran', 'rencanaAnggaran.sumberDana',
            'rekanan', 'pptk', 'panitiaPph.anggota.pegawai', 'penerima', 'dibuatOleh.pegawai',
            'item.barang', 'item.rencanaAnggaranDetail',
        ])->find($this->selectedId) : null;

        $panitiaAktif = $selected
            ? PanitiaPph::where('opd_id', $selected->opd_id)->where('unit_kerja_id', $selected->unit_kerja_id)->where('status_aktif', true)->with('anggota.pegawai')->first()
            : null;

        // Penerima BAP Penyerahan Barang (tahap 7) diambil OTOMATIS dari
        // Pengurus Barang OPD/UPT ini -- pola SAMA PERSIS Penerimaan Hibah,
        // BUKAN dipilih manual lagi (dikoreksi user 2026-08-15: "kan sudah
        // ada pengurus barang, harusnya sesuai pegawai penerima barang").
        $pengurusBarangAktif = $selected
            ? DataPengurusPekerjaan::where('opd_id', $selected->opd_id)->where('unit_kerja_id', $selected->unit_kerja_id)->where('jabatan', 'pengurus_barang')->with('pegawai')->first()
            : null;

        return view('livewire.persediaan.pengadaan.index', [
            'ppkAda' => $this->opdId && \App\Models\DataPengurusPekerjaan::ppk($this->opdId, $this->unitKerjaId) !== null,
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'jumlahTotal' => $jumlahTotal,
            'jumlahBerjalan' => $jumlahBerjalan,
            'jumlahSelesai' => $jumlahSelesai,
            'jumlahDibatalkan' => $jumlahDibatalkan,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'selected' => $selected,
            'panitiaAktif' => $panitiaAktif,
            'pengurusBarangAktif' => $pengurusBarangAktif,
            'statusLabel' => PesananBarang::STATUS_LABEL,
        ])->layout('layouts.app');
    }

    // ─── Panel Detail (rekap 6 tahap) ─────────────────────────────────────

    public function lihatDetail($id)
    {
        $item = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->selectedId = $item->id;
        $this->detailModalOpen = true;
    }

    public function closeDetailModal()
    {
        $this->detailModalOpen = false;
        $this->selectedId = null;
    }

    /**
     * Stub -- picker dokumen (Surat Pesanan/SPMMK/Surat Pembelian/dst +
     * Kwitansi) sesuai referensi user, slot arsitekturnya sudah disiapkan
     * (tombol ini) tapi detail teknis cetak (PDF DomPDF vs template Word)
     * SENGAJA belum diputuskan -- dibahas terpisah nanti, sama pola stub
     * `exportExcel()` RKA sebelum benar2 dibangun.
     */
    public function bukaCetak($id)
    {
        // 'info' TIDAK didukung FlashToastHook (cuma success/error/warning,
        // lihat CLAUDE.md) -- pakai 'warning' supaya toast beneran muncul.
        session()->flash('warning', 'Fitur cetak dokumen segera hadir.');
    }

    // ─── Proses Selanjutnya (kontekstual, 1 modal utk tahap 2-7) ─────────

    public function bukaTahapForm($id)
    {
        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $pesanan) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $tahap = $pesanan->tahapBerikutnya();
        if (! $tahap) {
            session()->flash('error', 'Order ini sudah selesai atau dibatalkan.');
            return;
        }

        if ($tahap === 'surat_tugas') {
            $panitia = PanitiaPph::where('opd_id', $pesanan->opd_id)->where('unit_kerja_id', $pesanan->unit_kerja_id)->where('status_aktif', true)->first();
            if (! $panitia) {
                session()->flash('error', 'Panitia Penerima Barang belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Panitia Penerima Barang.');
                return;
            }
        }

        $this->selectedId = $pesanan->id;
        $this->tahapAktif = $tahap;
        $this->editMode = false;
        $this->resetTahapFields();

        $today = date('Y-m-d');
        match ($tahap) {
            'rekanan' => $this->tglSpmk = $today,
            'pembelian' => $this->tglPembelian = $today,
            'surat_tugas' => $this->tglSuratTugas = $today,
            'bap_hasil' => $this->tglBaphp = $today,
            'bap_serah_terima' => $this->tglBastb = $today,
            'selesai' => $this->tglBapeb = $today,
            default => null,
        };

        $this->tahapModalOpen = true;
    }

    /**
     * Koreksi tahap yg SUDAH lewat -- HANYA utk tahap 2-6 (field administratif
     * murni: nomor surat + tanggal, TIDAK memengaruhi guard pagu/kuantitas).
     * Tahap 1 (RKA/Rekanan/barang, sudah menggerakkan kuantitas_dipesan &
     * guard pagu) dan tahap 7 (sudah menambah stok_opname) TETAP terkunci
     * total -- dikonfirmasi user 2026-08-15.
     */
    const TAHAP_BOLEH_DIEDIT = ['rekanan', 'pembelian', 'surat_tugas', 'bap_hasil', 'bap_serah_terima'];

    public function bukaEditTahap($id, $tahapKey)
    {
        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $pesanan || ! $this->tahapBolehDikoreksi($pesanan, $tahapKey)) {
            session()->flash('error', 'Tahap ini belum selesai atau tidak bisa diubah.');
            return;
        }

        $this->selectedId = $pesanan->id;
        $this->tahapAktif = $tahapKey;
        $this->editMode = true;
        $this->resetTahapFields();

        switch ($tahapKey) {
            case 'rekanan':
                $this->noSpmk = $pesanan->no_spmk;
                $this->tglSpmk = $pesanan->tgl_spmk?->format('Y-m-d');
                break;
            case 'pembelian':
                $this->noPembelian = $pesanan->no_pembelian;
                $this->tglPembelian = $pesanan->tgl_pembelian?->format('Y-m-d');
                break;
            case 'surat_tugas':
                $this->noSuratTugas = $pesanan->no_surat_tugas;
                $this->tglSuratTugas = $pesanan->tgl_surat_tugas?->format('Y-m-d');
                break;
            case 'bap_hasil':
                $this->noBaphp = $pesanan->no_baphp;
                $this->tglBaphp = $pesanan->tgl_baphp?->format('Y-m-d');
                break;
            case 'bap_serah_terima':
                $this->noBastb = $pesanan->no_bastb;
                $this->tglBastb = $pesanan->tgl_bastb?->format('Y-m-d');
                break;
        }

        $this->tahapModalOpen = true;
    }

    private function tahapBolehDikoreksi(PesananBarang $pesanan, string $tahapKey): bool
    {
        if (! in_array($tahapKey, self::TAHAP_BOLEH_DIEDIT, true)) {
            return false;
        }

        $urutan = PesananBarang::STATUS_URUTAN;
        $indeksTahap = array_search($tahapKey, $urutan, true);
        $indeksSekarang = array_search($pesanan->status, $urutan, true);

        return $indeksTahap !== false && $indeksSekarang !== false && $indeksTahap <= $indeksSekarang;
    }

    public function simpanTahap()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeTahapModal();
            return;
        }

        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($this->selectedId);
        if (! $pesanan) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->closeTahapModal();
            return;
        }

        if ($this->editMode) {
            if (! $this->tahapBolehDikoreksi($pesanan, $this->tahapAktif)) {
                session()->flash('error', 'Tahap ini tidak bisa diubah.');
                $this->closeTahapModal();
                return;
            }
        } elseif ($pesanan->tahapBerikutnya() !== $this->tahapAktif) {
            session()->flash('error', 'Tahap ini sudah tidak berlaku (data mungkin sudah diproses lebih dulu). Muat ulang halaman.');
            $this->closeTahapModal();
            return;
        }

        match ($this->tahapAktif) {
            'rekanan' => $this->simpanTahapRekanan($pesanan),
            'pembelian' => $this->simpanTahapPembelian($pesanan),
            'surat_tugas' => $this->simpanTahapSuratTugas($pesanan),
            'bap_hasil' => $this->simpanTahapBapHasil($pesanan),
            'bap_serah_terima' => $this->simpanTahapBapSerahTerima($pesanan),
            'selesai' => $this->simpanTahapBapPenyerahan($pesanan),
            default => null,
        };
    }

    private function simpanTahapRekanan(PesananBarang $pesanan): void
    {
        $this->validate(['noSpmk' => 'required|string|max:150', 'tglSpmk' => 'required|date']);
        $data = ['no_spmk' => $this->noSpmk, 'tgl_spmk' => $this->tglSpmk];
        if (! $this->editMode) {
            $data['status'] = 'rekanan';
        }
        $pesanan->update($data);
        $this->catatLogTahap($pesanan, 'Surat Rekanan (SPMK)', $this->noSpmk);
    }

    private function simpanTahapPembelian(PesananBarang $pesanan): void
    {
        $this->validate(['noPembelian' => 'required|string|max:150', 'tglPembelian' => 'required|date']);
        $data = ['no_pembelian' => $this->noPembelian, 'tgl_pembelian' => $this->tglPembelian];
        if (! $this->editMode) {
            $data['status'] = 'pembelian';
        }
        $pesanan->update($data);
        $this->catatLogTahap($pesanan, 'Surat Pembelian', $this->noPembelian);
    }

    private function simpanTahapSuratTugas(PesananBarang $pesanan): void
    {
        $this->validate(['noSuratTugas' => 'required|string|max:150', 'tglSuratTugas' => 'required|date']);

        $panitia = PanitiaPph::where('opd_id', $pesanan->opd_id)->where('unit_kerja_id', $pesanan->unit_kerja_id)->where('status_aktif', true)->first();
        if (! $panitia) {
            $this->addError('noSuratTugas', 'Panitia Penerima Barang belum ditetapkan untuk OPD/UPT ini.');
            return;
        }

        $data = [
            'panitia_pph_id' => $panitia->id,
            'no_surat_tugas' => $this->noSuratTugas,
            'tgl_surat_tugas' => $this->tglSuratTugas,
        ];
        if (! $this->editMode) {
            $data['status'] = 'surat_tugas';
        }
        $pesanan->update($data);
        $this->catatLogTahap($pesanan, 'Surat Tugas', $this->noSuratTugas);
    }

    private function simpanTahapBapHasil(PesananBarang $pesanan): void
    {
        $this->validate(['noBaphp' => 'required|string|max:150', 'tglBaphp' => 'required|date']);
        $data = ['no_baphp' => $this->noBaphp, 'tgl_baphp' => $this->tglBaphp];
        if (! $this->editMode) {
            $data['status'] = 'bap_hasil';
        }
        $pesanan->update($data);
        $this->catatLogTahap($pesanan, 'BAP Hasil Penerimaan Pekerjaan', $this->noBaphp);
    }

    private function simpanTahapBapSerahTerima(PesananBarang $pesanan): void
    {
        $this->validate(['noBastb' => 'required|string|max:150', 'tglBastb' => 'required|date']);
        $data = ['no_bastb' => $this->noBastb, 'tgl_bastb' => $this->tglBastb];
        if (! $this->editMode) {
            $data['status'] = 'bap_serah_terima';
        }
        $pesanan->update($data);
        $this->catatLogTahap($pesanan, 'BAP Serah Terima Barang', $this->noBastb);
    }

    /**
     * Tahap terakhir -- WAJIB menambah stok_opname (titik resmi barang
     * masuk stok gudang lewat jalur Pengadaan) DAN mensinkronkan ulang
     * status RKA (bisa jadi `selesai` kalau sisa pagu sudah 0).
     */
    private function simpanTahapBapPenyerahan(PesananBarang $pesanan): void
    {
        $this->validate([
            'noBapeb' => 'required|string|max:150',
            'tglBapeb' => 'required|date',
        ]);

        // Penerima diambil OTOMATIS dari Pengurus Barang OPD/UPT ini -- BUKAN
        // dipilih manual lagi, pola sama Penerimaan Hibah (dikoreksi user
        // 2026-08-15).
        $pengurusBarang = DataPengurusPekerjaan::where('opd_id', $pesanan->opd_id)
            ->where('unit_kerja_id', $pesanan->unit_kerja_id)
            ->where('jabatan', 'pengurus_barang')
            ->first();

        if (! $pengurusBarang) {
            $this->addError('penerimaPegawaiId', 'Pengurus Barang belum ditetapkan utk OPD/UPT ini -- lengkapi dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        DB::transaction(function () use ($pesanan, $pengurusBarang) {
            $pesanan->update([
                'penerima_pegawai_id' => $pengurusBarang->pegawai_id,
                'no_bapeb' => $this->noBapeb,
                'tgl_bapeb' => $this->tglBapeb,
                'status' => 'selesai',
            ]);
            $pesanan->masukkanStok(auth()->id()); // no-op kalau sudah masuk saat Order disimpan
            $this->sinkronStatusRka($pesanan->rencanaAnggaran);
        });

        $this->catatLogTahap($pesanan, 'BAP Penyerahan Barang (Selesai)', $this->noBapeb);
    }

    /**
     * Setelah 1 tahap tersimpan, KEMBALI ke panel detail (bukan ke daftar)
     * -- checklist ter-update seketika & "Proses Selanjutnya" langsung bisa
     * diklik lagi utk tahap berikutnya, tanpa operator harus cari baris di
     * tabel ulang tiap kali (feedback user 2026-08-15: alur lama bikin
     * "pusing" krn harus buka-tutup dari daftar tiap 1 tahap).
     */
    private function catatLogTahap(PesananBarang $pesanan, string $label, ?string $nomor): void
    {
        $aksi = $this->editMode ? 'mengoreksi' : 'menyelesaikan';
        UserActivityLogger::log(
            'ubah', 'persediaan', 'pengadaan',
            "Order {$pesanan->no_order}: {$aksi} tahap {$label}" . ($nomor ? " (No {$nomor})" : ''),
            'PesananBarang', $pesanan->id, $pesanan->no_order,
            null, ['Tahap' => $label, 'Nomor' => $nomor, 'Status' => $pesanan->status],
        );
        session()->flash('success', $this->editMode ? "Tahap \"{$label}\" berhasil dikoreksi." : "Tahap \"{$label}\" berhasil disimpan.");
        $this->tahapModalOpen = false;
        $this->tahapAktif = null;
        $this->editMode = false;
        $this->resetTahapFields();
        $this->resetValidation();
        $this->detailModalOpen = true;
    }

    /**
     * Upsert `stok_opname` per (tahun, bulan berjalan, OPD/UPT, barang) --
     * SATU-SATUNYA penulis tabel ini sampai modul Operasional dibangun.
     * `qty_masuk`/`nilai_masuk` DITAMBAH (bukan ditimpa), `qty_akhir`/
     * `nilai_akhir` dihitung ulang manual dari qty_awal+masuk-keluar
     * (kolom fisik, bukan accessor -- konsisten desain awal tabel ini).
     */
    public function closeTahapModal()
    {
        $this->tahapModalOpen = false;
        $this->tahapAktif = null;
        $this->editMode = false;
        $this->resetTahapFields();
        $this->resetValidation();
    }

    private function resetTahapFields()
    {
        $this->noSpmk = null;
        $this->tglSpmk = null;
        $this->noPembelian = null;
        $this->tglPembelian = null;
        $this->noSuratTugas = null;
        $this->tglSuratTugas = null;
        $this->noBaphp = null;
        $this->tglBaphp = null;
        $this->noBastb = null;
        $this->tglBastb = null;
        $this->penerimaPegawaiId = null;
        $this->noBapeb = null;
        $this->tglBapeb = null;
    }

    // ─── Pembatalan ────────────────────────────────────────────────────────

    /**
     * Boleh dibatalkan selama status belum `selesai` (dikonfirmasi user).
     * Soft (baris TIDAK dihapus, tetap ada utk audit) -- kuantitas
     * dikembalikan ke pool sisa (`hitungUlangKuantitasDipesan()` otomatis
     * exclude Order berstatus `dibatalkan`), RKA kembali `draft` HANYA
     * kalau tidak ada Order aktif lain yg masih menahan sisa pagunya
     * (`sinkronStatusRka()`).
     */
    public function batalkan($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $pesanan) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        if (in_array($pesanan->status, ['selesai', 'dibatalkan'], true)) {
            session()->flash('error', 'Order yang sudah selesai/dibatalkan tidak bisa dibatalkan lagi.');
            return;
        }

        if ($pesanan->stok_masuk_pada && ($dipakai = $pesanan->barangSudahDipakai())) {
            session()->flash('error', "Tidak bisa dibatalkan: {$dipakai} sudah dipakai dari stok.");
            return;
        }

        $statusSebelum = $pesanan->status;

        DB::transaction(function () use ($pesanan) {
            $rka = $pesanan->rencanaAnggaran;
            $items = $pesanan->item()->with('rencanaAnggaranDetail')->get();

            $pesanan->tarikStok(auth()->id());
            $pesanan->update([
                'status' => 'dibatalkan',
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => auth()->id(),
            ]);

            foreach ($items as $item) {
                if ($item->rencanaAnggaranDetail) {
                    $this->hitungUlangKuantitasDipesan($item->rencanaAnggaranDetail);
                }
            }

            $this->sinkronStatusRka($rka);
        });

        UserActivityLogger::log(
            'ubah', 'persediaan', 'pengadaan',
            "Membatalkan Order Barang {$pesanan->no_order} (tahap terakhir sebelum batal: " . PesananBarang::STATUS_LABEL[$statusSebelum] . ')',
            'PesananBarang', $pesanan->id, $pesanan->no_order,
            ['Status' => $statusSebelum], ['Status' => 'dibatalkan'],
        );

        session()->flash('success', "Order {$pesanan->no_order} berhasil dibatalkan.");
        $this->closeDetailModal();
    }

    // ─── Kwitansi (paralel, TIDAK menggerbang status 7 tahap) ────────────

    public function bukaKwitansi($id)
    {
        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $pesanan) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->selectedId = $pesanan->id;
        $this->noBku = $pesanan->no_bku;
        $this->tglBku = $pesanan->tgl_bku?->format('Y-m-d') ?? date('Y-m-d');
        $this->kwitansiModalOpen = true;
    }

    public function simpanKwitansi()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeKwitansiModal();
            return;
        }

        $this->validate(['noBku' => 'required|string|max:100', 'tglBku' => 'required|date']);

        $pesanan = PesananBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($this->selectedId);
        if (! $pesanan) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->closeKwitansiModal();
            return;
        }

        $pesanan->update(['no_bku' => $this->noBku, 'tgl_bku' => $this->tglBku]);

        UserActivityLogger::log(
            'ubah', 'persediaan', 'pengadaan',
            "Order {$pesanan->no_order}: mencatat Kwitansi No BKU {$this->noBku}",
            'PesananBarang', $pesanan->id, $pesanan->no_order,
            null, ['No BKU' => $this->noBku, 'Tgl BKU' => $this->tglBku],
        );

        session()->flash('success', 'Kwitansi berhasil disimpan.');
        $this->closeKwitansiModal();
    }

    public function closeKwitansiModal()
    {
        $this->kwitansiModalOpen = false;
        $this->noBku = null;
        $this->tglBku = null;
        $this->resetValidation();
    }
}
