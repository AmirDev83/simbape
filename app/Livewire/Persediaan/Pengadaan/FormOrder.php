<?php

namespace App\Livewire\Persediaan\Pengadaan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\DataPengurusPekerjaan;
use App\Models\ItemPesananBarang;
use App\Models\Opd;
use App\Models\PesananBarang;
use App\Models\Rekanan;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;
use App\Services\UserActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Form Order Barang (tahap 1) -- dipakai halaman Pengadaan DAN Data RKA, supaya
 * tombol "Order" di Data RKA membuka form di halaman itu sendiri. Hak akses
 * selalu mengikuti menu Pengadaan, di halaman mana pun form ini dipasang.
 */
class FormOrder extends Component
{
    use ChecksMenuAction, HitungSisaRka;

    #[Locked]
    public $opdId = null;

    #[Locked]
    public $unitKerjaId = null;

    // ── Tahap 1: Tambah Order Barang ──
    // Pola "tambah satu-satu + daftar mengalir" -- SAMA PERSIS dgn "Kelola
    // Detail Barang" RKA, BUKAN grid checklist banyak baris sekaligus
    // (dikoreksi user 2026-08-15: grid rusak begitu nama barang panjang).
    public $isModalOpen = false;
    public $rencanaAnggaranId;
    public $rekananId;
    public $noPesanan;
    public $tglPesanan;
    public $jenis = 'barang';
    // Semua barang RKA terpilih langsung tampil; user cukup mengubah jumlah. 0/kosong = tidak dipesan.
    public array $jumlah = [];      // [rencana_anggaran_detail_id => kuantitas]
    public array $hargaOrder = [];  // [rencana_anggaran_detail_id => harga satuan]
    public bool $diubah = false;    // ada isian jumlah/harga yg belum disimpan

    // ── Tambah Rekanan langsung dari form Order ──
    public $rekananModalOpen = false;
    public $rkNpwp;
    public $rkNama;
    public $rkDirektur;
    public $rkAlamat;
    public $rkKota;
    public $rkTelp;

    private function bolehOrder(): bool
    {
        return $this->izinkanRute('persediaan.pengadaan.index', 'boleh_tambah');
    }

    /** Operator selalu terkunci ke OPD/UPT miliknya. */
    private function kunciScope(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }
    }

    /** Dgn rkaId = dari Data RKA; tanpa rkaId = dari Pengadaan (RKA dipilih di form). */
    #[On('buka-order')]
    public function buka(?int $rkaId = null, ?int $opdId = null, ?int $unitKerjaId = null): void
    {
        if (! $this->bolehOrder()) {
            session()->flash('error', 'Anda tidak memiliki izin membuat Order.');
            return;
        }

        $rka = null;
        if ($rkaId) {
            $rka = RencanaAnggaran::whereIn('status', ['draft', 'diproses'])->find($rkaId);
            $opdId = $rka?->opd_id;
            $unitKerjaId = $rka?->unit_kerja_id;
        }

        $this->opdId = $opdId;
        $this->unitKerjaId = $unitKerjaId;
        $this->kunciScope();

        if ($rkaId && (! $rka || (int) $rka->opd_id !== (int) $this->opdId || (int) $rka->unit_kerja_id !== (int) $this->unitKerjaId || $this->sisaPagu($rka) <= 0)) {
            session()->flash('error', 'RKA tidak tersedia untuk diorder.');
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        // PPK dicek DULU, sebelum user mengisi apa pun (RKA yg sudah mencatat PPTK boleh lanjut).
        if (! $rka?->pptk_id && ! DataPengurusPekerjaan::ppk($this->opdId, $this->unitKerjaId)) {
            session()->flash('error', 'PPK belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        $this->resetTambahFields();
        $this->resetValidation();
        if ($rka) {
            $this->rencanaAnggaranId = $rka->id;
            $this->muatBarang();
        }
        $this->isModalOpen = true;
    }

    public function updatedRencanaAnggaranId($value)
    {
        $this->kunciScope();
        $this->muatBarang();
    }

    /** Isi jumlah = sisa RKA & harga = harga RKA utk semua barang RKA terpilih. */
    private function muatBarang(): void
    {
        $this->jumlah = [];
        $this->hargaOrder = [];
        $this->diubah = false;
        $this->resetValidation();

        foreach ($this->detailRkaTerpilih() as $d) {
            $this->jumlah[$d->id] = $d->sisa_kuantitas > 0 ? (float) $d->sisa_kuantitas : 0;
            $this->hargaOrder[$d->id] = (float) $d->harga_satuan;
        }
    }

    private function detailRkaTerpilih()
    {
        if (! $this->rencanaAnggaranId) {
            return collect();
        }

        return RencanaAnggaranDetail::whereHas('rencanaAnggaran', fn ($q) => $q->where('id', $this->rencanaAnggaranId)
            ->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId))
            ->with('barang')->orderBy('id')->get();
    }

    private function angka($nilai): float
    {
        return is_numeric($nilai) ? (float) $nilai : 0;
    }

    public function updatedJumlah(): void
    {
        $this->diubah = true;
    }

    public function updatedHargaOrder(): void
    {
        $this->diubah = true;
    }

    public function isiSemua(bool $isi): void
    {
        foreach ($this->detailRkaTerpilih() as $d) {
            $this->jumlah[$d->id] = $isi && $d->sisa_kuantitas > 0 ? (float) $d->sisa_kuantitas : 0;
        }
        $this->diubah = true;
    }

    /** Batal/tutup form Order (setelah konfirmasi browser kalau ada isian belum disimpan). */
    public function batalForm()
    {
        $this->isModalOpen = false;
        $this->resetTambahFields();
        $this->resetValidation();
    }

    // ─── Tambah Rekanan dari form Order ──────────────────────────────────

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
        $this->kunciScope();

        if (! $this->bolehOrder()) {
            session()->flash('error', 'Anda tidak memiliki izin membuat Order.');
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
            $ppk = DataPengurusPekerjaan::where('opd_id', $rka->opd_id)
                ->where('unit_kerja_id', $rka->unit_kerja_id)
                ->where('jabatan', 'ppk')
                ->first();

            if (! $ppk) {
                $this->addError('rencanaAnggaranId', 'PPK belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
                return;
            }

            $rka->update(['pptk_id' => $ppk->pegawai_id]);
        }

        // Guard 2 lapis, RE-CEK FRESH dari DB (jangan percaya staging client
        // begitu saja -- bisa aja sisa kuantitas berubah sejak barang
        // ditambahkan ke staging): per-barang (sisa kuantitas) & per-RKA
        // (sisa pagu, pakai harga ORDER aktual bukan harga RKA).
        $totalNilaiBaru = 0;
        $baris = [];
        foreach (RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->with('barang')->orderBy('id')->get() as $detail) {
            $isian = $this->jumlah[$detail->id] ?? null;
            if ($isian === null || $isian === '' || (is_numeric($isian) && (float) $isian == 0)) {
                continue; // tidak dipesan
            }

            $nama = $detail->barang?->nama;
            $isianHarga = $this->hargaOrder[$detail->id] ?? null;
            if (! is_numeric($isian) || (float) $isian < 0.01) {
                $this->addError("jumlah.{$detail->id}", 'Jumlah tidak valid.');
                $this->addError('rencanaAnggaranId', "{$nama}: jumlah tidak valid.");
                return;
            }
            if (! is_numeric($isianHarga) || (float) $isianHarga < 0) {
                $this->addError('rencanaAnggaranId', "{$nama}: harga satuan wajib diisi.");
                return;
            }

            $kuantitas = (float) $isian;
            $harga = (float) $isianHarga;

            if (round($kuantitas - $detail->sisa_kuantitas, 2) > 0) {
                $this->addError("jumlah.{$detail->id}", 'Melebihi sisa RKA.');
                $this->addError('rencanaAnggaranId', "{$nama}: melebihi sisa kuantitas RKA (" . (float) $detail->sisa_kuantitas . " {$detail->barang?->satuan}).");
                return;
            }

            $subtotal = $kuantitas * $harga;
            $totalNilaiBaru += $subtotal;
            $baris[] = ['detail' => $detail, 'kuantitas' => $kuantitas, 'harga' => $harga, 'subtotal' => $subtotal];
        }

        if (! $baris) {
            $this->addError('rencanaAnggaranId', 'Isi jumlah minimal 1 barang.');
            return;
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

            $pesanan->masukkanStok(auth()->id());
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
        $this->dispatch('order-dibuat', id: $pesanan->id);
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
        $this->jumlah = [];
        $this->hargaOrder = [];
        $this->diubah = false;
        $this->rekananModalOpen = false;
    }

    public function render()
    {
        $rkaTersedia = collect();
        $rekananList = collect();
        if ($this->isModalOpen) {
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

        // Konteks RKA terpilih (kegiatan/PPTK/sisa pagu) -- ditampilkan di
        // modal Tambah begitu RKA dipilih, biar operator langsung yakin
        // sudah pilih RKA yang benar SEBELUM masuk ke pemilihan barang.
        $rkaTerpilih = $this->rencanaAnggaranId
            ? RencanaAnggaran::with(['subKegiatan', 'kodeAnggaran', 'pptk'])
                ->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)
                ->find($this->rencanaAnggaranId)
            : null;
        $sisaPaguTerpilih = $rkaTerpilih ? $this->sisaPagu($rkaTerpilih) : 0;

        $itemRka = $rkaTerpilih
            ? RencanaAnggaranDetail::where('rencana_anggaran_id', $rkaTerpilih->id)->with('barang')->orderBy('id')->get()
            : collect();

        // Ringkasan hanya preview; guard sungguhan ada di store().
        $totalDipilih = 0;
        $jumlahDipilih = 0;
        $adaLebih = false;
        foreach ($itemRka as $d) {
            $q = $this->angka($this->jumlah[$d->id] ?? null);
            if ($q != 0) {
                $totalDipilih += $q * $this->angka($this->hargaOrder[$d->id] ?? null);
                $jumlahDipilih++;
            }
            $adaLebih = $adaLebih || $q < 0 || round($q - $d->sisa_kuantitas, 2) > 0;
        }

        $rekananList = Rekanan::where('status_aktif', true)->orderBy('nama_perusahaan')->get()
            ->map(fn ($r) => tap($r, fn ($r) => $r->nama = $r->nama_perusahaan));

        return view('livewire.persediaan.pengadaan.form-order', [
            'namaPptk' => $rkaTerpilih ? ($rkaTerpilih->pptk?->nama ?? DataPengurusPekerjaan::ppk($this->opdId, $this->unitKerjaId)?->pegawai?->nama) : null,
            'rkaTersedia' => $rkaTersedia,
            'itemRka' => $itemRka,
            'jumlahDipilih' => $jumlahDipilih,
            'rkaTerpilih' => $rkaTerpilih,
            'sisaPaguTerpilih' => $sisaPaguTerpilih,
            'totalDipilih' => $totalDipilih,
            'rekananList' => $rekananList,
        ]);
    }
}
