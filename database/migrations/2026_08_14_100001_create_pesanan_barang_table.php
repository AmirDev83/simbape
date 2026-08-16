<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Header Order Barang (Pengadaan) -- 1 tabel LEBAR yang menampung header
 * tahap 1 (Order Barang) SEKALIGUS field tahap 2-7 (Surat Rekanan/SPMK,
 * Surat Pembelian, Surat Tugas, BAP Hasil Penerimaan Pekerjaan, BAP Serah
 * Terima, BAP Penyerahan Barang) + Kwitansi -- BUKAN 6 tabel terpisah,
 * supaya panel rekap (dipakai di layar BAP Serah Terima & BAP Penyerahan)
 * tinggal baca 1 baris tanpa join 6 tabel. Kolom `status` menandai sudah
 * sampai tahap mana. Desain lengkap hasil diskusi panjang dgn user
 * 2026-08-14 -- lihat memory session utk 19 poin keputusan lengkap.
 *
 * Relasi many-to-one ke `rencana_anggaran`: 1 RKA (status `draft`) bisa
 * dipakai bikin BANYAK Order Barang selama sisa pagu/kuantitas per baris
 * detail masih ada (dikonfirmasi lewat Perpres 16/2018 Pasal 20 ayat 2 +
 * bukti kode app lama yg SUM realisasi banyak transaksi per RKA) -- BUKAN
 * 1:1. RKA otomatis terkunci (keluar dari `draft`) begitu Order pertama
 * dibuat, tapi tetap bisa dipakai Order baru lagi.
 *
 * `no_pesanan` (manual, nomor surat dinas) BEDA dari `no_order` (kolom
 * sistem, auto-generate unik, pola sama `rencana_anggaran.no_rka`).
 *
 * `no_bku`+`tgl_bku` (Kwitansi) SENGAJA nullable & TIDAK ikut menggerbang
 * `status` 7 tahap -- itu proses pencairan keuangan paralel (Bendahara
 * Pengeluaran), bukan bagian rantai serah-terima barang fisik. Semua
 * field Kwitansi LAIN (Kode Rek, Diketahui/Dibayarkan Oleh, Yang Menerima,
 * Banyaknya, Terbilang) DIHITUNG/DITARIK dari relasi yg sudah ada
 * (rencana_anggaran.kode_anggaran_id, data_pejabat, rekanan,
 * item_pesanan_barang) -- tidak perlu kolom tambahan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_barang', function (Blueprint $table) {
            $table->id();

            // Konteks & scope OPD/UPT -- kolom sendiri (snapshot dari RKA
            // saat Order dibuat), BUKAN cuma ditarik lewat relasi, supaya
            // isolasi OPD/UPT (Pengguna::applyScope()) bisa langsung jalan
            // di tabel ini sendiri (ATURAN KERAS: setiap tabel OPD/UPT-
            // scoped wajib py opd_id DAN unit_kerja_id sendiri).
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('rencana_anggaran_id')->constrained('rencana_anggaran');
            $table->foreignId('pptk_id')->constrained('pegawai'); // snapshot dari rencana_anggaran.pptk_id saat Order dibuat

            // ── Tahap 1: Order Barang ──
            $table->foreignId('rekanan_id')->constrained('rekanan'); // wajib dipilih di tahap 1 (dikonfirmasi user)
            $table->string('no_pesanan', 150); // manual, nomor surat dinas
            $table->string('no_order', 50)->unique(); // sistem, auto-generate
            $table->date('tgl_pesanan');
            $table->string('jenis', 20)->default('barang'); // barang | jasa

            $table->string('status', 30)->default('dipesan');
            // dipesan -> rekanan -> pembelian -> surat_tugas -> bap_hasil ->
            // bap_serah_terima -> selesai, ATAU dibatalkan (dari status manapun
            // sebelum selesai)

            // ── Tahap 2: Surat Rekanan (SPMK -- Surat Pernyataan Mutlak
            // Kesanggupan). Rekanan TIDAK dipilih ulang di sini, cuma
            // menampilkan ulang rekanan_id dari tahap 1. ──
            $table->string('no_spmk', 150)->nullable();
            $table->date('tgl_spmk')->nullable();

            // ── Tahap 3: Surat Pembelian. no_pembelian+tgl_pembelian INI
            // JUGA yg dipetakan sbg "Dokumen Faktur" di laporan resmi Buku
            // Penerimaan Barang -- bukan field terpisah. ──
            $table->string('no_pembelian', 150)->nullable();
            $table->date('tgl_pembelian')->nullable();

            // ── Tahap 4: Surat Tugas Panitia Penerima Barang. Tarik SEMUA
            // anggota panitia_pph aktif OPD/UPT ini (bukan pilih sebagian). ──
            $table->foreignId('panitia_pph_id')->nullable()->constrained('panitia_pph');
            $table->string('no_surat_tugas', 150)->nullable();
            $table->date('tgl_surat_tugas')->nullable();

            // ── Tahap 5: BAP Hasil Penerimaan Pekerjaan ──
            $table->string('no_baphp', 150)->nullable();
            $table->date('tgl_baphp')->nullable();

            // ── Tahap 6: BAP Serah Terima Barang/Pekerjaan ──
            $table->string('no_bastb', 150)->nullable();
            $table->date('tgl_bastb')->nullable();

            // ── Tahap 7: BAP Penyerahan Barang. Begitu tersimpan, WAJIB
            // menambah stok_opname (titik resmi barang masuk stok gudang
            // lewat jalur Pengadaan). ──
            $table->foreignId('penerima_pegawai_id')->nullable()->constrained('pegawai');
            $table->string('no_bapeb', 150)->nullable();
            $table->date('tgl_bapeb')->nullable();

            // ── Kwitansi (dokumen cetak pencairan, PARALEL -- tidak
            // menggerbang status 7 tahap di atas) ──
            $table->string('no_bku', 100)->nullable();
            $table->date('tgl_bku')->nullable();

            // ── Pembatalan (soft, baris TIDAK dihapus, tetap ada utk audit) ──
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('pengguna');

            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_barang');
    }
};
