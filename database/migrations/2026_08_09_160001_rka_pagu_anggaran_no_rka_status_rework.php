<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perombakan RKA (2026-08-09, susulan besar dari diskusi panjang user):
 *
 * 1. **`pagu_anggaran`** (BARU) -- angka resmi dari DPA/SIPD, diisi MANUAL
 *    di form header. Ini batas atas yg TIDAK BOLEH dilewati total baris
 *    detail barang.
 * 2. **`nilai_pagu` di-rename jadi `total_rincian`** -- makna kolom ini
 *    TETAP sama (hasil SUM otomatis dari `rencana_anggaran_detail`, bukan
 *    diketik manual), cuma namanya diganti spy gak ketuker sama
 *    `pagu_anggaran` yg baru (dulu nama "nilai_pagu" ambigu -- kelihatan
 *    kayak angka resmi padahal cuma hasil hitung).
 * 3. **`no_rka`** (BARU, UNIQUE) -- kode sistem auto-generate per RKA
 *    (format `{tahun}.{kode OPD}.{4 digit urut}`, mis. "2026.PPKAD.0001"),
 *    BEDA dari `no_dokumen` (tetap manual+opsional, itu nomor SK/dokumen
 *    resmi). DB UNIQUE jadi wasit akhir kalau 2 operator OPD beda submit
 *    RKA bersamaan.
 * 4. **`status` dari `ENUM('draft','selesai')` jadi `VARCHAR(30)`** --
 *    dikonfirmasi user: status lanjutan (`proses`/`serah terima`/`selesai`
 *    dst) itu MILIK & DIUBAH OLEH modul Pengadaan nanti (belum dibangun),
 *    BUKAN oleh RKA sendiri -- RKA cuma tau "masih `draft`" (bisa diedit)
 *    vs "bukan draft" (terkunci). `ENUM` kaku bakal maksa migrasi ALTER
 *    tiap kali Pengadaan nambah tahap baru; `VARCHAR` bebas drpd nebak
 *    semua tahap dari sekarang.
 * 5. **`selesai_pada`/`selesai_oleh` DIHAPUS** -- itu jejak audit utk aksi
 *    "tandai selesai" yg SEKARANG DIHAPUS dari RKA (gak ada lagi tombol
 *    ubah status manual di halaman ini). Kalau nanti Pengadaan butuh jejak
 *    audit transisi status, itu tanggung jawab tabel Pengadaan sendiri
 *    (`pesanan_barang` dst, belum dibangun), bukan numpang di RKA.
 *
 * 1 baris data uji nyata (id=9, dibuat user sendiri lewat UI) dimigrasi:
 * `total_rincian` = `nilai_pagu` lama (12jt), `pagu_anggaran` didefault
 * SAMA (12jt) spy gak langsung "melebihi pagu" pas migrasi, `no_rka`
 * digenerate manual sesuai format baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->decimal('pagu_anggaran', 20, 2)->default(0)->after('sumber_dana_id');
            $table->string('no_rka', 50)->nullable()->after('no_dokumen');
        });

        // Migrasi data baris lama (id=9) SEBELUM kolom lama dibuang.
        $lama = DB::table('rencana_anggaran')->first();
        if ($lama) {
            $opdKode = DB::table('opd')->where('id', $lama->opd_id)->value('kode') ?? 'OPD';
            DB::table('rencana_anggaran')->where('id', $lama->id)->update([
                'pagu_anggaran' => $lama->nilai_pagu,
                'no_rka' => "{$lama->tahun_anggaran}.{$opdKode}." . str_pad((string) $lama->id, 4, '0', STR_PAD_LEFT),
            ]);
        }

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->renameColumn('nilai_pagu', 'total_rincian');
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->unique('no_rka');
        });

        DB::statement("ALTER TABLE tbl_rencana_anggaran MODIFY status VARCHAR(30) NOT NULL DEFAULT 'draft'");

        // `selesai_oleh` py FK ke `pengguna` -- drop constraint dulu baru
        // kolomnya. ⚠️ Nama constraint-nya MASIH `..._dikunci_oleh_foreign`
        // (peninggalan sebelum kolom di-rename `dikunci_oleh`→`selesai_oleh`
        // di migrasi `2026_08_09_150003` -- `renameColumn()` Laravel cuma
        // rename KOLOM, bukan ikut rename nama constraint FK-nya), jadi
        // `dropConstrainedForeignId('selesai_oleh')` (yg nebak nama
        // constraint dari nama kolom SEKARANG) gak ketemu & gagal --
        // wajib `dropForeign()` pakai nama constraint asli.
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropForeign('tbl_rencana_anggaran_dikunci_oleh_foreign');
            $table->dropColumn(['selesai_oleh', 'selesai_pada']);
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->timestamp('selesai_pada')->nullable();
            $table->foreignId('selesai_oleh')->nullable()->constrained('pengguna');
        });

        DB::statement("ALTER TABLE tbl_rencana_anggaran MODIFY status ENUM('draft','selesai') NOT NULL DEFAULT 'draft'");

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique(['no_rka']);
            $table->renameColumn('total_rincian', 'nilai_pagu');
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropColumn(['pagu_anggaran', 'no_rka']);
        });
    }
};
