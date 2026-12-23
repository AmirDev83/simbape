<?php

namespace App\Livewire\Persediaan\PenerimaanHibah;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Livewire\Concerns\TambahRekananCepat;
use App\Models\Barang;
use App\Models\DataPengurusPekerjaan;
use App\Models\ItemPenerimaanBarang;
use App\Models\Opd;
use App\Models\PenerimaanBarang;
use App\Models\Rekanan;
use App\Models\StokOpname;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * Penerimaan Hibah -- jalur barang masuk stok TANPA lewat RKA/Rekanan-
 * pembelian/Order Barang sama sekali. Dikonfirmasi user 2026-08-15:
 * cakupan "Belanja" SUDAH ditangani total oleh tahap 7 Pengadaan (BAP
 * Penyerahan Barang), jadi menu ini MURNI Hibah -- supaya tidak dobel-
 * hitung stok. Desain lengkap: `docs/design.md` (prinsip UI/UX) + docblock
 * `PenerimaanBarang`.
 *
 * BEDA dari Pengadaan: transaksi 1 tahap saja (`draft` -> `terverifikasi`,
 * BUKAN 7 tahap), barang dipilih BEBAS dari master `barang` (BUKAN
 * terikat `rencana_anggaran_detail`, karena Hibah tidak ada RKA/pagu --
 * jadi TIDAK ADA guard sisa pagu/kuantitas sama sekali). Rekanan (pemberi
 * hibah) tetap WAJIB dari master `rekanan`, bukan teks bebas.
 *
 * Verifikasi (`verifikasi()`) WAJIB menambah `stok_opname` (sama pola
 * `tambahKeStokOpname()` di Pengadaan) DAN mengunci header+item total.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction, TambahRekananCepat, WithFileUploads, WithPagination, DenganPerPage;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    #[Url]
    public $statusFilter = '';

    // ── Modal Tambah/Edit (pola "tambah 1-per-1 + daftar mengalir", sama RKA/Pengadaan) ──
    public $isModalOpen = false;
    public $editId;
    public $rekananId;
    public $noDokumen;
    public $tglDokumen;
    public $noBap;
    public $tglBap;
    public $keterangan;
    public $dokumenBukti;
    public array $itemDipilih = [];
    public $barangId;
    public $kuantitasBaru;
    public $hargaBaru;

    public function mount()
    {
        $this->tahunAnggaran = $this->tahunAnggaran ?: date('Y');
        $this->tglDokumen = date('Y-m-d');
        $this->tglBap = date('Y-m-d');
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
            $q->where('no_transaksi', 'like', "%{$cari}%")
                ->orWhere('no_dokumen', 'like', "%{$cari}%")
                ->orWhereHas('rekanan', fn ($q2) => $q2->where('nama_perusahaan', 'like', "%{$cari}%"));
        });
    }

    public function exportExcel()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }
        $pengguna = auth()->user();
        if (! $pengguna->isSuperAdmin() && ! $pengguna->isAdmin()) {
            $this->opdId = $pengguna->pegawai?->opd_id;
            $this->unitKerjaId = $pengguna->unitKerjaScopeId();
        }
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $query = \App\Models\PenerimaanBarang::query()->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)
            ->whereYear('tgl_dokumen', $this->tahunAnggaran)
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter));

        $baris = [];
        foreach ($this->terapkanPencarian($query)->with(['rekanan', 'penerima', 'item.barang'])->orderBy('id')->get() as $t) {
            foreach ($t->item as $i) {
                $baris[] = [
                    $t->no_transaksi, $t->no_dokumen, $t->tgl_dokumen?->format('d/m/Y'), $t->no_bap, $t->tgl_bap?->format('d/m/Y'), $t->rekanan?->nama_perusahaan, $t->penerima?->nama,
                    $i->barang?->nama, $i->barang?->satuan, (float) $i->kuantitas, (float) $i->harga_satuan, (float) $i->subtotal,
                ];
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\DaftarExport(['No Transaksi', 'No Dokumen', 'Tanggal', 'No BAP', 'Tanggal BAP', 'Pemberi', 'Penerima', 'Barang', 'Satuan', 'Jumlah', 'Harga', 'Subtotal'], $baris),
            "Penerimaan_Hibah_{$this->tahunAnggaran}_" . now()->format('Ymd_His') . '.xlsx',
        );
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
        $jumlahDraft = 0;
        $jumlahTerverifikasi = 0;

        if ($this->opdId) {
            $queryDasar = fn () => PenerimaanBarang::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereYear('tgl_dokumen', $this->tahunAnggaran);

            $jumlahTotal = $queryDasar()->count();
            $jumlahTerverifikasi = $queryDasar()->where('status', 'terverifikasi')->count();
            $jumlahDraft = $jumlahTotal - $jumlahTerverifikasi;

            $query = $queryDasar();
            if ($this->statusFilter) {
                $query->where('status', $this->statusFilter);
            }

            $daftar = $this->terapkanPencarian($query)
                ->withCount('item')
                ->with(['rekanan'])
                ->orderByDesc('id')
                ->paginate($this->perPage);
        }

        // Barang yang BELUM di-staging -- exclude yg sudah masuk $itemDipilih
        // supaya gak bisa pilih barang yg sama 2x (pola sama Pengadaan).
        $barangIdSudahDipilih = collect($this->itemDipilih)->pluck('barangId')->all();
        $barangList = Barang::where('status_aktif', true)
            ->whereNotIn('id', $barangIdSudahDipilih)
            ->orderBy('nama')->get()
            ->map(fn ($b) => tap($b, fn ($b) => $b->nama = "{$b->kode} - {$b->nama}"));

        $totalDipilih = collect($this->itemDipilih)->sum('subtotal');

        $rekananList = Rekanan::where('status_aktif', true)->orderBy('nama_perusahaan')->get()
            ->map(fn ($r) => tap($r, fn ($r) => $r->nama = $r->nama_perusahaan));

        // Penerima barang hibah = Pengurus Barang OPD/UPT ini (`data_pengurus_pekerjaan`
        // jabatan='pengurus_barang'), OTOMATIS -- BUKAN dipilih manual dari
        // seluruh pegawai OPD. Sama pola PPTK di RKA/Pengadaan (dikoreksi
        // user 2026-08-15: "sudah ada Pengurus Barang, bukannya mereka
        // penerima barang hibah juga" -- benar, jangan input ulang).
        $pengurusBarangAktif = $this->opdId
            ? DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'pengurus_barang')->with('pegawai')->first()
            : null;

        $itemEdit = $this->editId ? PenerimaanBarang::with(['rekanan', 'penerima'])->find($this->editId) : null;

        return view('livewire.persediaan.penerimaan-hibah.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'jumlahTotal' => $jumlahTotal,
            'jumlahDraft' => $jumlahDraft,
            'jumlahTerverifikasi' => $jumlahTerverifikasi,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'barangList' => $barangList,
            'rekananList' => $rekananList,
            'pengurusBarangAktif' => $pengurusBarangAktif,
            'bolehTetapkanPengurus' => $this->izinkanRute('persediaan.data-pengurus-pekerjaan.index', 'boleh_ubah'),
            'bolehTambahPegawai' => $this->izinkanRute('persediaan.data-pegawai.index', 'boleh_tambah'),
            'pegawaiPengurusList' => $this->isiPengurus && $this->opdId
                ? \App\Models\Pegawai::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('status_aktif', true)->orderBy('nama')->get()
                : collect(),
            'totalDipilih' => $totalDipilih,
            'itemEdit' => $itemEdit,
        ])->layout('layouts.app');
    }

    // ─── Tambah/Edit ────────────────────────────────────────────────────

    // ── Tetapkan Pengurus Barang langsung dari form hibah ──
    public bool $isiPengurus = false;
    public $pengurusPegawaiId;
    public int $pegawaiKeySeq = 0;

    public function bukaPegawaiBaru(): void
    {
        $this->pegawaiKeySeq++;
    }

    #[\Livewire\Attributes\On('pegawai-dipilih')]
    public function pegawaiDipilih($pegawaiId): void
    {
        $this->pengurusPegawaiId = $pegawaiId;
        $this->pegawaiKeySeq = 0;
    }

    public function tetapkanPengurus(): void
    {
        if (! $this->izinkanRute('persediaan.data-pengurus-pekerjaan.index', 'boleh_ubah')) {
            session()->flash('error', 'Anda tidak memiliki izin menetapkan Pengurus Barang.');
            return;
        }
        $pengguna = auth()->user();
        if (! $pengguna->isSuperAdmin() && ! $pengguna->isAdmin()) {
            $this->opdId = $pengguna->pegawai?->opd_id;
            $this->unitKerjaId = $pengguna->unitKerjaScopeId();
        }
        $pegawai = $this->opdId
            ? \App\Models\Pegawai::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('status_aktif', true)->find($this->pengurusPegawaiId)
            : null;
        if (! $pegawai) {
            $this->addError('pengurusPegawaiId', 'Pilih pegawai dari OPD/UPT ini.');
            return;
        }

        DataPengurusPekerjaan::updateOrCreate(
            ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId, 'jabatan' => 'pengurus_barang'],
            ['pegawai_id' => $pegawai->id, 'nama_jabatan' => null, 'no_sk' => null, 'tgl_sk' => null, 'dibuat_oleh' => auth()->id()],
        );
        UserActivityLogger::log('ubah', 'persediaan', 'data-pengurus-pekerjaan', "Menetapkan Pengurus Barang {$pegawai->nama}", 'DataPengurusPekerjaan', $this->opdId, null);
        $this->reset('isiPengurus', 'pengurusPegawaiId', 'pegawaiKeySeq');
        $this->resetValidation();
        session()->flash('success', "Pengurus Barang ditetapkan: {$pegawai->nama}.");
    }

    public function bukaTambah()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->resetForm();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = PenerimaanBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->with('item.barang')->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        // Sengaja TIDAK diblok di sini kalau status != draft -- modal yang
        // sama dipakai utk MELIHAT transaksi yang sudah terverifikasi juga
        // (read-only, blade yang kunci input berdasarkan $itemEdit->status).
        // Guard SUNGGUHAN (larang ubah data) tetap di store().

        $this->resetForm();
        $this->editId = $item->id;
        $this->rekananId = $item->rekanan_id;
        $this->noDokumen = $item->no_dokumen;
        $this->tglDokumen = $item->tgl_dokumen?->format('Y-m-d');
        $this->noBap = $item->no_bap;
        $this->tglBap = $item->tgl_bap?->format('Y-m-d');
        $this->keterangan = $item->keterangan;

        $this->itemDipilih = $item->item->map(fn ($it) => [
            'barangId' => $it->barang_id,
            'nama' => $it->barang?->nama,
            'satuan' => $it->barang?->satuan,
            'kuantitas' => (float) $it->kuantitas,
            'harga' => (float) $it->harga_satuan,
            'subtotal' => (float) $it->subtotal,
        ])->all();

        $this->isModalOpen = true;
    }

    /** Pesan "wajib diisi" hilang begitu isiannya diperbaiki. */
    public function updated(string $properti): void
    {
        $this->resetValidation($properti);
    }

    public function updatedBarangId($value)
    {
        $barang = $value ? Barang::find($value) : null;
        $this->kuantitasBaru = null;
        $this->hargaBaru = $barang?->harga;
    }

    public function tambahItemKeStaging()
    {
        $this->validate([
            'barangId' => 'required|exists:barang,id',
            'kuantitasBaru' => 'required|numeric|min:0.01',
            'hargaBaru' => 'required|numeric|min:0',
        ]);

        if (collect($this->itemDipilih)->pluck('barangId')->contains((int) $this->barangId)) {
            $this->addError('barangId', 'Barang ini sudah ditambahkan. Hapus dulu barisnya kalau mau ubah kuantitas/harga.');
            return;
        }

        $barang = Barang::find($this->barangId);
        $kuantitas = (float) $this->kuantitasBaru;
        $harga = (float) $this->hargaBaru;

        $this->itemDipilih[] = [
            'barangId' => $barang->id,
            'nama' => $barang->nama,
            'satuan' => $barang->satuan,
            'kuantitas' => $kuantitas,
            'harga' => $harga,
            'subtotal' => $kuantitas * $harga,
        ];

        $this->resetSubFormBarang();
    }

    public function hapusItemDariStaging($index)
    {
        unset($this->itemDipilih[$index]);
        $this->itemDipilih = array_values($this->itemDipilih);
    }

    private function resetSubFormBarang(): void
    {
        $this->barangId = null;
        $this->kuantitasBaru = null;
        $this->hargaBaru = null;
        $this->resetValidation(['barangId', 'kuantitasBaru', 'hargaBaru']);
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'rekananId' => 'required|exists:rekanan,id',
            'noDokumen' => 'required|string|max:100',
            'tglDokumen' => 'required|date',
            'noBap' => 'required|string|max:100',
            'tglBap' => 'required|date',
            'dokumenBukti' => ($this->editId ? 'nullable' : 'required') . '|file|mimes:pdf|max:10240',
        ]);

        if (empty($this->itemDipilih)) {
            $this->addError('rekananId', 'Tambahkan minimal 1 barang.');
            return;
        }

        // Penerima OTOMATIS dari Pengurus Barang OPD/UPT ini -- BUKAN pilihan
        // manual (dikoreksi user 2026-08-15, sama pola PPTK di RKA/Pengadaan).
        $pengurusBarang = DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'pengurus_barang')->first();
        if (! $pengurusBarang) {
            $this->addError('rekananId', 'Pengurus Barang belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        $data = [
            'opd_id' => $this->opdId,
            'unit_kerja_id' => $this->unitKerjaId,
            'rekanan_id' => $this->rekananId,
            'no_dokumen' => $this->noDokumen,
            'tgl_dokumen' => $this->tglDokumen,
            'no_bap' => $this->noBap,
            'tgl_bap' => $this->tglBap,
            'penerima_id' => $pengurusBarang->pegawai_id,
            'keterangan' => $this->keterangan,
            'total_nilai' => collect($this->itemDipilih)->sum('subtotal'),
        ];

        if ($this->dokumenBukti) {
            $path = $this->dokumenBukti->store("penerimaan-hibah/{$this->tahunAnggaran}/{$this->opdId}", 'dokumen_internal');
            $data['path_dokumen'] = $path;
            $data['hash_dokumen'] = hash_file('sha256', $this->dokumenBukti->getRealPath());
        }

        $item = null;

        DB::transaction(function () use ($data, &$item) {
            if ($this->editId) {
                $item = PenerimaanBarang::where('opd_id', $this->opdId)->find($this->editId);
                if (! $item || $item->status !== 'draft') {
                    throw new \RuntimeException('Data tidak ditemukan atau sudah terverifikasi.');
                }
                if (isset($data['path_dokumen']) && $item->path_dokumen) {
                    Storage::disk('dokumen_internal')->delete($item->path_dokumen);
                }
                $item->update($data);
                ItemPenerimaanBarang::where('penerimaan_id', $item->id)->delete();
            } else {
                $data['status'] = 'draft';
                $data['dibuat_oleh'] = auth()->id();
                $item = $this->simpanBaruDenganRetryNoTransaksi($data);
            }

            foreach ($this->itemDipilih as $b) {
                ItemPenerimaanBarang::create([
                    'penerimaan_id' => $item->id,
                    'barang_id' => $b['barangId'],
                    'kuantitas' => $b['kuantitas'],
                    'harga_satuan' => $b['harga'],
                    'subtotal' => $b['subtotal'],
                ]);
            }
        });

        $namaRekanan = $item->rekanan?->nama_perusahaan ?? Rekanan::find($this->rekananId)?->nama_perusahaan;
        UserActivityLogger::log(
            $this->editId ? 'ubah' : 'tambah', 'persediaan', 'penerimaan-hibah',
            ($this->editId ? 'Mengubah' : 'Membuat') . " Penerimaan Hibah {$item->no_transaksi} dari {$namaRekanan}, nilai Rp " . number_format($data['total_nilai'], 0, ',', '.'),
            'PenerimaanBarang', $item->id, $item->no_transaksi,
            null, ['No Transaksi' => $item->no_transaksi, 'Nilai' => 'Rp ' . number_format($data['total_nilai'], 0, ',', '.')],
        );

        session()->flash('success', "Penerimaan Hibah {$item->no_transaksi} berhasil disimpan.");
        $this->closeModal();
    }

    private function simpanBaruDenganRetryNoTransaksi(array $data, int $percobaan = 0): PenerimaanBarang
    {
        $data['no_transaksi'] = $this->generateNoTransaksi();

        try {
            return PenerimaanBarang::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'no_transaksi') && $percobaan < 5) {
                return $this->simpanBaruDenganRetryNoTransaksi($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    private function generateNoTransaksi(): string
    {
        $kodeOpd = Opd::find($this->opdId)?->kode ?? 'OPD';
        $urutan = PenerimaanBarang::where('opd_id', $this->opdId)->whereYear('tgl_dokumen', $this->tahunAnggaran)->count() + 1;

        return "{$this->tahunAnggaran}.{$kodeOpd}.HB." . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm(): void
    {
        $this->editId = null;
        $this->rekananId = null;
        $this->noDokumen = null;
        $this->tglDokumen = date('Y-m-d');
        $this->noBap = null;
        $this->tglBap = date('Y-m-d');
        $this->keterangan = null;
        $this->dokumenBukti = null;
        $this->itemDipilih = [];
        $this->resetSubFormBarang();
    }

    // ─── Hapus (hanya draft) ──────────────────────────────────────────────

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = PenerimaanBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($item->status !== 'draft') {
            session()->flash('error', 'Penerimaan yang sudah terverifikasi tidak dapat dihapus.');
            return;
        }

        if ($item->path_dokumen) {
            Storage::disk('dokumen_internal')->delete($item->path_dokumen);
        }

        $noTransaksi = $item->no_transaksi;
        $item->delete(); // item ikut kehapus (cascadeOnDelete)

        UserActivityLogger::log(
            'hapus', 'persediaan', 'penerimaan-hibah',
            "Menghapus Penerimaan Hibah {$noTransaksi}",
            'PenerimaanBarang', $id, $noTransaksi,
            ['No Transaksi' => $noTransaksi], null,
        );

        session()->flash('success', "Penerimaan Hibah {$noTransaksi} berhasil dihapus.");
    }

    // ─── Verifikasi (WAJIB menambah stok_opname, mengunci total) ─────────

    public function verifikasi($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_verifikasi')) {
            return;
        }

        $item = PenerimaanBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($item->status !== 'draft') {
            session()->flash('error', 'Penerimaan ini sudah terverifikasi.');
            return;
        }
        if ($item->item()->count() === 0) {
            session()->flash('error', 'Belum ada barang -- tidak bisa diverifikasi.');
            return;
        }

        DB::transaction(function () use ($item) {
            $item->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
            ]);
            $this->tambahKeStokOpname($item);
        });

        UserActivityLogger::log(
            'verifikasi', 'persediaan', 'penerimaan-hibah',
            "Memverifikasi Penerimaan Hibah {$item->no_transaksi} -- stok gudang bertambah",
            'PenerimaanBarang', $item->id, $item->no_transaksi,
            ['Status' => 'draft'], ['Status' => 'terverifikasi'],
        );

        session()->flash('success', "Penerimaan Hibah {$item->no_transaksi} berhasil diverifikasi. Stok gudang bertambah.");
    }

    /**
     * Upsert `stok_opname` per (tahun, bulan berjalan, OPD/UPT, barang) --
     * pola SAMA PERSIS `Pengadaan\Index::tambahKeStokOpname()`. Kedua jalur
     * (Pengadaan tahap 7 & Penerimaan Hibah) sama-sama nulis ke tabel yg
     * sama, TIDAK saling tumpang tindih krn cakupannya sudah dipisah total
     * (Belanja lewat Pengadaan, Hibah lewat sini).
     */
    /** Delegasi ke `StokOpname::upsertMutasi()` (carry-forward antar bulan), lihat docblock di sana. */
    private function tambahKeStokOpname(PenerimaanBarang $item): void
    {
        $tahun = (int) now()->format('Y');
        $bulan = (int) now()->format('n');

        foreach ($item->item()->with('barang.jenisBarang')->get() as $it) {
            StokOpname::upsertMutasi(
                $tahun, $bulan, $item->opd_id, $item->unit_kerja_id, $it->barang_id,
                'masuk', (float) $it->kuantitas, (float) $it->subtotal,
                $it->barang?->nama, $it->barang?->satuan, $it->barang?->jenisBarang?->nama,
                (float) $it->harga_satuan, auth()->id(),
            );
        }
    }
}
