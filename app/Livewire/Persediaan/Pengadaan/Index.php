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
use App\Models\StokOpname;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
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
    use ChecksMenuAction, WithPagination;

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

    // ── Tahap 1: Tambah Order Barang ──
    // Pola "tambah satu-satu + daftar mengalir" -- SAMA PERSIS dgn "Kelola
    // Detail Barang" RKA, BUKAN grid checklist banyak baris sekaligus
    // (dikoreksi user 2026-08-15: grid rusak begitu nama barang panjang).
    public $isModalOpen = false;
    public $pilihBarangModalOpen = false; // modal kedua: pilih & isi barang (saudara modal Order, bukan nested)
    public $editDetailId = null; // != null = modal Pilih Barang sedang MENGUBAH baris staging ini
    public $rencanaAnggaranId;
    public $rekananId;
    public $noPesanan;
    public $tglPesanan;
    public $jenis = 'barang';
    public array $itemDipilih = []; // staging: [['rencanaAnggaranDetailId'=>, 'barangId'=>, 'nama'=>, 'satuan'=>, 'kuantitas'=>, 'harga'=>, 'subtotal'=>], ...]
    public $barangDetailId; // rencana_anggaran_detail_id yg lagi dipilih di sub-form "tambah"
    public $kuantitasBaru;
    public $hargaBaru;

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
        $this->tglPesanan = date('Y-m-d');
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
        $rkaTersedia = collect();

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

            $rkaAktif = RencanaAnggaran::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereIn('status', ['draft', 'diproses'])
                ->with('subKegiatan')
                ->orderByDesc('id')
                ->get();

            // Satu query agregat utk semua RKA (sebelumnya 1 query per RKA = N+1
            // di setiap render Livewire). Hasil sama dgn nilaiSudahDipesan().
            $dipesanPerRka = DB::table('item_pesanan_barang as i')
                ->join('pesanan_barang as p', 'p.id', '=', 'i.pesanan_barang_id')
                ->whereIn('p.rencana_anggaran_id', $rkaAktif->pluck('id'))
                ->where('p.status', '!=', 'dibatalkan')
                ->groupBy('p.rencana_anggaran_id')
                // selectRaw TIDAK ikut diprefix `tbl_` (alias p/i jadi tbl_p/tbl_i) -- tulis eksplisit.
                ->select('p.rencana_anggaran_id')
                ->selectRaw('SUM(`tbl_i`.`subtotal`) as total')
                ->pluck('total', 'rencana_anggaran_id');

            $rkaTersedia = $rkaAktif
                ->filter(fn ($r) => (float) $r->pagu_anggaran - (float) ($dipesanPerRka[$r->id] ?? 0) > 0)
                ->map(fn ($r) => tap($r, fn ($r) => $r->nama = "{$r->no_rka} - {$r->subKegiatan?->nama}"));
        }

        // Barang yang BELUM di-staging (masih boleh dipilih di sub-form
        // "Tambah Barang") -- exclude yg sudah masuk $itemDipilih supaya
        // gak bisa pilih barang yg sama 2x.
        $detailIdSudahDipilih = collect($this->itemDipilih)->pluck('rencanaAnggaranDetailId')
            ->reject(fn ($id) => $this->editDetailId !== null && (int) $id === (int) $this->editDetailId) // yg sedang diubah tetap muncul di pilihan
            ->all();
        $itemTersedia = $this->rencanaAnggaranId
            ? RencanaAnggaranDetail::where('rencana_anggaran_id', $this->rencanaAnggaranId)->with('barang')->orderBy('id')->get()
                ->filter(fn ($d) => $d->sisa_kuantitas > 0 && ! in_array($d->id, $detailIdSudahDipilih))
                ->map(fn ($d) => tap($d, fn ($d) => $d->nama = "{$d->barang?->nama} (sisa " . rtrim(rtrim(number_format($d->sisa_kuantitas, 2, ',', '.'), '0'), ',') . " {$d->barang?->satuan})"))
            : collect();

        // Konteks RKA terpilih (kegiatan/PPTK/sisa pagu) -- ditampilkan di
        // modal Tambah begitu RKA dipilih, biar operator langsung yakin
        // sudah pilih RKA yang benar SEBELUM masuk ke pemilihan barang.
        $rkaTerpilih = $this->rencanaAnggaranId
            ? RencanaAnggaran::with(['subKegiatan', 'pptk'])->find($this->rencanaAnggaranId)
            : null;
        $sisaPaguTerpilih = $rkaTerpilih ? $this->sisaPagu($rkaTerpilih) : 0;

        // Total nilai barang yang SUDAH di-staging di modal Tambah -- dihitung
        // ulang server-side dari $itemDipilih (guard sungguhan tetap jalan
        // ulang di store(), ini cuma preview).
        $totalDipilih = collect($this->itemDipilih)->sum('subtotal');

        $rekananList = Rekanan::where('status_aktif', true)->orderBy('nama_perusahaan')->get()
            ->map(fn ($r) => tap($r, fn ($r) => $r->nama = $r->nama_perusahaan));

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
            'rkaTersedia' => $rkaTersedia,
            'itemTersedia' => $itemTersedia,
            'rkaTerpilih' => $rkaTerpilih,
            'sisaPaguTerpilih' => $sisaPaguTerpilih,
            'totalDipilih' => $totalDipilih,
            'rekananList' => $rekananList,
            'selected' => $selected,
            'panitiaAktif' => $panitiaAktif,
            'pengurusBarangAktif' => $pengurusBarangAktif,
            'statusLabel' => PesananBarang::STATUS_LABEL,
        ])->layout('layouts.app');
    }

    // ─── Helper nilai/guard (dipakai lintas tahap) ───────────────────────

    /** Total nilai (harga ORDER) yang sudah "dijatah" ke Order AKTIF dari RKA ini. */
    private function nilaiSudahDipesan(RencanaAnggaran $rka): float
    {
        return (float) ItemPesananBarang::whereHas(
            'pesananBarang',
            fn ($q) => $q->where('rencana_anggaran_id', $rka->id)->where('status', '!=', 'dibatalkan')
        )->sum('subtotal');
    }

    private function sisaPagu(RencanaAnggaran $rka): float
    {
        return (float) $rka->pagu_anggaran - $this->nilaiSudahDipesan($rka);
    }

    /** Recompute (bukan increment manual) -- pola sama `hitungUlangRincian()` di RKA. */
    private function hitungUlangKuantitasDipesan(RencanaAnggaranDetail $detail): void
    {
        $terpakai = ItemPesananBarang::where('rencana_anggaran_detail_id', $detail->id)
            ->whereHas('pesananBarang', fn ($q) => $q->where('status', '!=', 'dibatalkan'))
            ->sum('kuantitas');
        $detail->update(['kuantitas_dipesan' => $terpakai]);
    }

    /**
     * RKA HANYA tau draft (blm ada Order aktif) / diproses (ada Order
     * aktif, sisa pagu masih ada) / selesai (sisa pagu 0) -- transisi
     * MURNI efek samping akumulasi Order, RKA sendiri tidak punya tombol
     * ubah status manual (lihat docblock `RencanaAnggaran`).
     */
    private function sinkronStatusRka(RencanaAnggaran $rka): void
    {
        $rka->refresh();
        $adaOrderAktif = PesananBarang::where('rencana_anggaran_id', $rka->id)->where('status', '!=', 'dibatalkan')->exists();
        $sisa = $this->sisaPagu($rka);

        $statusBaru = match (true) {
            $adaOrderAktif && $sisa <= 0 => 'selesai',
            $adaOrderAktif => 'diproses',
            default => 'draft',
        };

        if ($rka->status !== $statusBaru) {
            $rka->update(['status' => $statusBaru]);
        }
    }

    // ─── Tahap 1: Order Barang ────────────────────────────────────────────

    public function bukaTambah()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->resetTambahFields();
        $this->isModalOpen = true;
    }

    public function updatedRencanaAnggaranId($value)
    {
        $this->itemDipilih = [];
        $this->resetSubFormBarang();
    }

    /** Ganti RKA = barang yg sudah dipilih dibuang (konfirmasi dilakukan di sisi browser). */
    public function gantiRka()
    {
        $this->rencanaAnggaranId = null;
        $this->itemDipilih = [];
        $this->pilihBarangModalOpen = false;
        $this->editDetailId = null;
        $this->resetSubFormBarang();
    }

    /** Batal/tutup form Order (setelah konfirmasi browser kalau ada barang belum disimpan). */
    public function batalForm()
    {
        $this->isModalOpen = false;
        $this->pilihBarangModalOpen = false;
        $this->resetTambahFields();
    }

    // ─── Modal "Pilih Barang" (modal kedua, saudara modal Order) ──────────

    public function bukaPilihBarang()
    {
        if (! $this->rencanaAnggaranId) {
            session()->flash('error', 'Pilih RKA dulu.');
            return;
        }

        $this->resetSubFormBarang();
        $this->editDetailId = null;
        $this->pilihBarangModalOpen = true;
    }

    public function tutupPilihBarang()
    {
        $this->pilihBarangModalOpen = false;
        $this->editDetailId = null;
        $this->resetSubFormBarang();
    }

    /** Edit baris yg sudah masuk daftar: muat ke modal Pilih Barang, simpan = timpa baris itu. */
    public function editItem($index)
    {
        $it = $this->itemDipilih[$index] ?? null;
        if (! $it) {
            return;
        }

        $this->resetSubFormBarang();
        $this->editDetailId = $it['rencanaAnggaranDetailId'];
        $this->barangDetailId = $it['rencanaAnggaranDetailId'];
        $this->kuantitasBaru = $it['kuantitas'];
        $this->hargaBaru = $it['harga'];
        $this->pilihBarangModalOpen = true;
    }

    /** Prefill kuantitas (default = sisa) & harga (default = harga RKA) begitu barang dipilih di sub-form. */
    public function updatedBarangDetailId($value)
    {
        $detail = $value ? RencanaAnggaranDetail::find($value) : null;
        $this->kuantitasBaru = $detail?->sisa_kuantitas;
        $this->hargaBaru = $detail?->harga_satuan;
    }

    public function tambahItemKeStaging()
    {
        $this->validate([
            'barangDetailId' => 'required|exists:rencana_anggaran_detail,id',
            'kuantitasBaru' => 'required|numeric|min:0.01',
            'hargaBaru' => 'required|numeric|min:0',
        ]);

        $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $this->rencanaAnggaranId)->with('barang')->find($this->barangDetailId);
        if (! $detail) {
            $this->addError('barangDetailId', 'Barang tidak ditemukan di RKA ini.');
            return;
        }

        $sedangEdit = $this->editDetailId !== null && (int) $this->editDetailId === (int) $detail->id;
        if (! $sedangEdit && collect($this->itemDipilih)->pluck('rencanaAnggaranDetailId')->contains($detail->id)) {
            $this->addError('barangDetailId', 'Barang ini sudah ditambahkan. Gunakan tombol ubah di daftar untuk mengubah kuantitas/harga.');
            return;
        }

        $kuantitas = (float) $this->kuantitasBaru;
        if ($kuantitas > $detail->sisa_kuantitas) {
            $this->addError('kuantitasBaru', "Melebihi sisa kuantitas RKA ({$detail->sisa_kuantitas} {$detail->barang?->satuan}).");
            return;
        }

        $harga = (float) $this->hargaBaru;
        $baris = [
            'rencanaAnggaranDetailId' => $detail->id,
            'barangId' => $detail->barang_id,
            'nama' => $detail->barang?->nama,
            'satuan' => $detail->barang?->satuan,
            'kuantitas' => $kuantitas,
            'harga' => $harga,
            'subtotal' => $kuantitas * $harga,
        ];

        if ($sedangEdit) {
            // Mode ubah: timpa baris yg sama (urutan tetap), lalu kembali ke form utama.
            foreach ($this->itemDipilih as $i => $it) {
                if ((int) $it['rencanaAnggaranDetailId'] === (int) $detail->id) {
                    $this->itemDipilih[$i] = $baris;
                    break;
                }
            }
            $this->tutupPilihBarang();

            return;
        }

        // Mode tambah: modal TETAP terbuka utk barang berikutnya (tutup lewat "Selesai").
        $this->itemDipilih[] = $baris;
        $this->resetSubFormBarang();
    }

    public function hapusItemDariStaging($index)
    {
        unset($this->itemDipilih[$index]);
        $this->itemDipilih = array_values($this->itemDipilih);
    }

    private function resetSubFormBarang(): void
    {
        $this->barangDetailId = null;
        $this->kuantitasBaru = null;
        $this->hargaBaru = null;
        $this->resetValidation(['barangDetailId', 'kuantitasBaru', 'hargaBaru']);
    }

    /**
     * Simpan Order. Gagal APA PUN alasannya (data header belum lengkap, tanpa barang, melebihi
     * pagu, PPK kosong, dst) selalu memunculkan toast merah "Gagal menyimpan: ..." selain pesan
     * di bawah kolom, supaya user tahu data BELUM tersimpan walau pesan kolom tak terlihat.
     */
    public function store()
    {
        $this->resetValidation();

        try {
            $this->prosesSimpan();
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', 'Gagal menyimpan: data belum lengkap -- periksa kolom bertanda merah.');
            throw $e;
        }

        if ($this->isModalOpen && $this->getErrorBag()->isNotEmpty()) {
            session()->flash('error', 'Gagal menyimpan: ' . $this->getErrorBag()->first());
        }
    }

    private function prosesSimpan()
    {
        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'rencanaAnggaranId' => 'required|exists:rencana_anggaran,id',
            'rekananId' => 'required|exists:rekanan,id',
            'noPesanan' => 'required|string|max:150',
            'tglPesanan' => 'required|date',
            'jenis' => 'required|in:barang,jasa',
        ], [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang (maks :max karakter).',
            'date' => ':attribute bukan tanggal yang valid.',
            'in' => ':attribute tidak valid.',
        ], [
            'rencanaAnggaranId' => 'RKA',
            'rekananId' => 'Rekanan',
            'noPesanan' => 'No Pesanan',
            'tglPesanan' => 'Tanggal',
            'jenis' => 'Jenis',
        ]);

        $rka = RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($this->rencanaAnggaranId);
        if (! $rka || ! in_array($rka->status, ['draft', 'diproses'], true)) {
            $this->addError('rencanaAnggaranId', 'RKA tidak valid atau sudah tidak bisa dipakai.');
            return;
        }

        // RKA hasil import belum punya PPTK (PPK saat itu belum ditetapkan). Order butuh PPTK, jadi
        // diisi dari PPK OPD/UPT yg berlaku SEKARANG (pola snapshot sama dgn RKA: dicatat sekali, tak
        // ikut berubah bila PPK diganti kemudian). PPK belum ditetapkan = tolak dgn pesan jelas.
        if (! $rka->pptk_id) {
            $ppk = \App\Models\DataPengurusPekerjaan::where('opd_id', $rka->opd_id)
                ->where('unit_kerja_id', $rka->unit_kerja_id)
                ->where('jabatan', 'ppk')
                ->first();

            if (! $ppk) {
                $this->addError('rencanaAnggaranId', 'PPK belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
                return;
            }

            $rka->update(['pptk_id' => $ppk->pegawai_id]);
        }

        if (empty($this->itemDipilih)) {
            $this->addError('rencanaAnggaranId', 'Tambahkan minimal 1 barang.');
            return;
        }

        // Guard 2 lapis, RE-CEK FRESH dari DB (jangan percaya staging client
        // begitu saja -- bisa aja sisa kuantitas berubah sejak barang
        // ditambahkan ke staging): per-barang (sisa kuantitas) & per-RKA
        // (sisa pagu, pakai harga ORDER aktual bukan harga RKA).
        $totalNilaiBaru = 0;
        $baris = [];
        foreach ($this->itemDipilih as $i => $staged) {
            $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->find($staged['rencanaAnggaranDetailId']);
            if (! $detail) {
                continue;
            }

            $kuantitas = (float) $staged['kuantitas'];
            $harga = (float) $staged['harga'];

            if ($kuantitas > $detail->sisa_kuantitas) {
                $this->addError('rencanaAnggaranId', "{$staged['nama']}: melebihi sisa kuantitas RKA ({$detail->sisa_kuantitas} {$detail->barang?->satuan}). Hapus/ubah baris ini.");
                return;
            }

            $subtotal = $kuantitas * $harga;
            $totalNilaiBaru += $subtotal;
            $baris[] = ['detail' => $detail, 'kuantitas' => $kuantitas, 'harga' => $harga, 'subtotal' => $subtotal];
        }

        $sisaPagu = $this->sisaPagu($rka);
        if ($totalNilaiBaru > $sisaPagu) {
            $this->addError('rencanaAnggaranId', 'Total nilai pesanan melebihi sisa pagu RKA. Sisa pagu: Rp ' . number_format(max($sisaPagu, 0), 0, ',', '.'));
            return;
        }

        $pesanan = null;

        DB::transaction(function () use ($rka, $baris, &$pesanan) {
            $data = [
                'opd_id' => $this->opdId,
                'unit_kerja_id' => $this->unitKerjaId,
                'rencana_anggaran_id' => $rka->id,
                'pptk_id' => $rka->pptk_id,
                'rekanan_id' => $this->rekananId,
                'no_pesanan' => $this->noPesanan,
                'tgl_pesanan' => $this->tglPesanan,
                'jenis' => $this->jenis,
                'status' => 'dipesan',
                'dibuat_oleh' => auth()->id(),
            ];
            $pesanan = $this->simpanBaruDenganRetryNoOrder($rka, $data);

            foreach ($baris as $b) {
                ItemPesananBarang::create([
                    'pesanan_barang_id' => $pesanan->id,
                    'rencana_anggaran_detail_id' => $b['detail']->id,
                    'barang_id' => $b['detail']->barang_id,
                    'kuantitas' => $b['kuantitas'],
                    'harga_satuan' => $b['harga'],
                    'subtotal' => $b['subtotal'],
                ]);
                $this->hitungUlangKuantitasDipesan($b['detail']);
            }

            $this->sinkronStatusRka($rka);
        });

        UserActivityLogger::log(
            'tambah', 'persediaan', 'pengadaan',
            "Membuat Order Barang {$pesanan->no_order} (No Pesanan {$pesanan->no_pesanan}) dari RKA {$rka->no_rka}, nilai Rp " . number_format($totalNilaiBaru, 0, ',', '.'),
            'PesananBarang', $pesanan->id, $pesanan->no_order,
            null,
            ['No Order' => $pesanan->no_order, 'No Pesanan' => $pesanan->no_pesanan, 'RKA' => $rka->no_rka, 'Rekanan' => Rekanan::find($this->rekananId)?->nama_perusahaan, 'Nilai' => 'Rp ' . number_format($totalNilaiBaru, 0, ',', '.')],
        );

        session()->flash('success', "Order Barang {$pesanan->no_order} berhasil dibuat.");
        $this->closeModal();
        $this->selectedId = $pesanan->id;
        $this->detailModalOpen = true;
    }

    /**
     * `no_order` digenerate dari hitungan baris per OPD+tahun RKA --
     * UNIQUE constraint DB jadi wasit akhir kalau tabrakan, retry diam2
     * (nomor sistem, bukan diketik manual) -- pola SAMA PERSIS
     * `simpanBaruDenganRetryNoRka()` di RKA.
     */
    private function simpanBaruDenganRetryNoOrder(RencanaAnggaran $rka, array $data, int $percobaan = 0): PesananBarang
    {
        $data['no_order'] = $this->generateNoOrder($rka);

        try {
            return PesananBarang::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'no_order') && $percobaan < 5) {
                return $this->simpanBaruDenganRetryNoOrder($rka, $data, $percobaan + 1);
            }
            throw $e;
        }
    }

    private function generateNoOrder(RencanaAnggaran $rka): string
    {
        $kodeOpd = $rka->opd?->kode ?? Opd::find($this->opdId)?->kode ?? 'OPD';
        $urutan = PesananBarang::where('opd_id', $this->opdId)
            ->whereHas('rencanaAnggaran', fn ($q) => $q->where('tahun_anggaran', $rka->tahun_anggaran))
            ->count() + 1;

        return "{$rka->tahun_anggaran}.{$kodeOpd}." . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetTambahFields();
        $this->resetValidation();
    }

    private function resetTambahFields()
    {
        $this->rencanaAnggaranId = null;
        $this->rekananId = null;
        $this->noPesanan = null;
        $this->tglPesanan = date('Y-m-d');
        $this->jenis = 'barang';
        $this->itemDipilih = [];
        $this->resetSubFormBarang();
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
            $this->tambahKeStokOpname($pesanan);
            $this->sinkronStatusRka($pesanan->rencanaAnggaran);
        });

        $this->catatLogTahap($pesanan, 'BAP Penyerahan Barang (Selesai) — stok gudang bertambah', $this->noBapeb);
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
    /** Delegasi ke `StokOpname::upsertMutasi()` (carry-forward antar bulan), lihat docblock di sana. */
    private function tambahKeStokOpname(PesananBarang $pesanan): void
    {
        $tahun = (int) now()->format('Y');
        $bulan = (int) now()->format('n');

        foreach ($pesanan->item()->with('barang.jenisBarang')->get() as $item) {
            StokOpname::upsertMutasi(
                $tahun, $bulan, $pesanan->opd_id, $pesanan->unit_kerja_id, $item->barang_id,
                'masuk', (float) $item->kuantitas, (float) $item->subtotal,
                $item->barang?->nama, $item->barang?->satuan, $item->barang?->jenisBarang?->nama,
                (float) $item->harga_satuan, auth()->id(),
            );
        }
    }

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

        $statusSebelum = $pesanan->status;

        DB::transaction(function () use ($pesanan) {
            $rka = $pesanan->rencanaAnggaran;
            $items = $pesanan->item()->with('rencanaAnggaranDetail')->get();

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
