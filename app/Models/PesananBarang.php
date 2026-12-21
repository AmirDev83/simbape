<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header Order Barang (Pengadaan) -- 1 tabel LEBAR yang menampung tahap 1
 * (Order Barang) SEKALIGUS field tahap 2-7 (Surat Rekanan/SPMK, Surat
 * Pembelian, Surat Tugas, BAP Hasil Penerimaan Pekerjaan, BAP Serah
 * Terima, BAP Penyerahan Barang) + Kwitansi. Kolom `status` menandai
 * sudah sampai tahap mana -- lihat `STATUS_URUTAN` di bawah utk urutan
 * resminya. Desain lengkap: migrasi `2026_08_14_100001`.
 *
 * Relasi ke `rencana_anggaran`: MANY-TO-ONE -- 1 RKA (status `draft`)
 * bisa dipakai bikin BANYAK Order Barang selama sisa pagu/kuantitas per
 * baris `rencana_anggaran_detail` masih ada (Perpres 16/2018 Pasal 20
 * ayat 2 mengizinkan banyak paket per rekening, selama bukan tujuannya
 * menghindari Tender). RKA otomatis terkunci (keluar `draft`) begitu
 * Order pertama dibuat, tapi TETAP bisa dipakai Order baru lagi.
 *
 * `pptk_id`/`opd_id`/`unit_kerja_id` adalah SNAPSHOT dari RKA saat Order
 * dibuat (bukan dibaca live) -- kalau PPK/struktur organisasi berubah
 * belakangan, Order lama tetap mencatat siapa/apa yg berlaku SAAT itu
 * (benar secara audit), sama prinsipnya dgn `rencana_anggaran.pptk_id`.
 *
 * `no_pesanan` (manual, nomor surat dinas resmi) BEDA dari `no_order`
 * (kolom sistem, UNIQUE, auto-generate, pola sama `rencana_anggaran.no_rka`).
 *
 * `no_bku`+`tgl_bku` (Kwitansi) SENGAJA TIDAK ikut `STATUS_URUTAN` --
 * proses pencairan keuangan paralel (Bendahara Pengeluaran), bisa diisi
 * kapan pun tanpa menunggu tahap 7 selesai, dan TIDAK mengunci apa pun.
 */
class PesananBarang extends Model
{
    use \App\Models\Concerns\SesuaiPptk;

    protected $table = 'pesanan_barang';

    protected $fillable = [
        'penanda_tangan',
        'opd_id', 'unit_kerja_id', 'rencana_anggaran_id', 'pptk_id',
        'rekanan_id', 'no_pesanan', 'no_order', 'tgl_pesanan', 'jenis', 'status', 'stok_masuk_pada',
        'no_spmk', 'tgl_spmk',
        'no_pembelian', 'tgl_pembelian',
        'panitia_pph_id', 'no_surat_tugas', 'no_surat_tugas_penyerahan', 'tgl_surat_tugas',
        'no_baphp', 'tgl_baphp',
        'no_bastb', 'tgl_bastb',
        'penerima_pegawai_id', 'no_bapeb', 'tgl_bapeb',
        'no_bku', 'tgl_bku', 'keterangan',
        'dibatalkan_pada', 'dibatalkan_oleh',
        'dibuat_oleh',
    ];

    /**
     * Urutan resmi status 7 tahap (tidak termasuk `dibatalkan`, yang bisa
     * terjadi dari status manapun sebelum `selesai`). Dipakai Livewire utk
     * menentukan tahap berikutnya (tombol "Proses Selanjutnya") & guard
     * urutan wajib (tidak boleh lompat tahap).
     */
    const STATUS_URUTAN = [
        'dipesan', 'rekanan', 'pembelian', 'surat_tugas', 'bap_hasil', 'bap_serah_terima', 'selesai',
    ];

    const STATUS_LABEL = [
        'dipesan' => 'Order Barang',
        'rekanan' => 'Surat Rekanan (SPMK)',
        'pembelian' => 'Surat Pembelian',
        'surat_tugas' => 'Surat Tugas',
        'bap_hasil' => 'BAP Hasil Penerimaan Pekerjaan',
        'bap_serah_terima' => 'BAP Serah Terima Barang',
        'selesai' => 'BAP Penyerahan Barang (Selesai)',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'penanda_tangan' => 'array',
            'tgl_pesanan' => 'date',
            'tgl_spmk' => 'date',
            'tgl_pembelian' => 'date',
            'tgl_surat_tugas' => 'date',
            'tgl_baphp' => 'date',
            'tgl_bastb' => 'date',
            'tgl_bapeb' => 'date',
            'tgl_bku' => 'date',
            'stok_masuk_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /**
     * Tahap berikutnya dalam `STATUS_URUTAN`, atau null kalau sudah di
     * tahap terakhir (`selesai`) / sudah `dibatalkan`.
     */
    public function tahapBerikutnya(): ?string
    {
        $indeks = array_search($this->status, self::STATUS_URUTAN, true);
        if ($indeks === false || $indeks === count(self::STATUS_URUTAN) - 1) {
            return null;
        }

        return self::STATUS_URUTAN[$indeks + 1];
    }

    /** Stok gudang bertambah begitu Order disimpan; tahap 2-7 hanya administrasi. Sekali saja. */
    public function masukkanStok(int $userId): void
    {
        if ($this->stok_masuk_pada) {
            return;
        }

        $this->mutasiStok($userId, 1);
        $this->update(['stok_masuk_pada' => now()]);
    }

    /** Order dibatalkan: tarik kembali stok yg sudah masuk. */
    public function tarikStok(int $userId): void
    {
        if (! $this->stok_masuk_pada) {
            return;
        }

        $this->mutasiStok($userId, -1);
        $this->update(['stok_masuk_pada' => null]);
    }

    /** Nama barang pertama yg stoknya sudah kurang dari jumlah order (sudah dipakai), atau null. */
    public function barangSudahDipakai(): ?string
    {
        $stok = StokOpname::stokTerkini($this->opd_id, $this->unit_kerja_id)->keyBy('barang_id');

        foreach ($this->item()->with('barang')->get()->groupBy('barang_id') as $barangId => $baris) {
            if (round((float) ($stok[$barangId]->qty_akhir ?? 0) - (float) $baris->sum('kuantitas'), 2) < 0) {
                return $baris->first()->barang?->nama;
            }
        }

        return null;
    }

    private function mutasiStok(int $userId, int $arah): void
    {
        foreach ($this->item()->with('barang.jenisBarang')->get() as $item) {
            StokOpname::upsertMutasi(
                (int) now()->format('Y'), (int) now()->format('n'), $this->opd_id, $this->unit_kerja_id, $item->barang_id,
                'masuk', $arah * (float) $item->kuantitas, $arah * (float) $item->subtotal,
                $item->barang?->nama, $item->barang?->satuan, $item->barang?->jenisBarang?->nama,
                (float) $item->harga_satuan, $userId,
            );
        }
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function rencanaAnggaran(): BelongsTo
    {
        return $this->belongsTo(RencanaAnggaran::class, 'rencana_anggaran_id');
    }

    public function pptk(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pptk_id')->withTrashed();
    }

    public function rekanan(): BelongsTo
    {
        return $this->belongsTo(Rekanan::class, 'rekanan_id');
    }

    public function panitiaPph(): BelongsTo
    {
        return $this->belongsTo(PanitiaPph::class, 'panitia_pph_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penerima_pegawai_id')->withTrashed();
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibatalkan_oleh');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPesananBarang::class, 'pesanan_barang_id');
    }
}
