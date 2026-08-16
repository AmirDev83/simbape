<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Redesain besar Stok Opname (2026-08-15, susulan sama hari) -- lihat
 * memory session "laporan-persediaan-design" (bagian "REDESAIN BESAR")
 * utk rencana lengkap. Perubahan skema:
 * - `status` di-rename value-nya `draft`/`selesai` -> `buka`/`tutup`
 *   (aman, tabel masih 0 baris produksi -- cuma data uji yg selalu
 *   dibersihkan tiap kali dites).
 * - Tambah alur approval Super Admin: `status_persetujuan` (default
 *   `disetujui` OTOMATIS -- Super Admin cuma exception-based override,
 *   BUKAN approval manual wajib tiap sesi), `alasan_penolakan`,
 *   `ditolak_oleh`, `ditolak_pada`. Kalau Super Admin "Tolak", `status`
 *   otomatis balik `buka` (dikerjakan di kode, bukan trigger DB).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->enum('status_persetujuan', ['disetujui', 'ditolak'])->default('disetujui')->after('status');
            $table->text('alasan_penolakan')->nullable()->after('status_persetujuan');
            $table->foreignId('ditolak_oleh')->nullable()->after('alasan_penolakan')->constrained('pengguna');
            $table->timestamp('ditolak_pada')->nullable()->after('ditolak_oleh');
        });

        DB::table('stok_opname_fisik')->where('status', 'draft')->update(['status' => 'buka']);
        DB::table('stok_opname_fisik')->where('status', 'selesai')->update(['status' => 'tutup']);

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->enum('status', ['buka', 'tutup'])->default('buka')->change();
        });
    }

    public function down(): void
    {
        DB::table('stok_opname_fisik')->where('status', 'buka')->update(['status' => 'draft']);
        DB::table('stok_opname_fisik')->where('status', 'tutup')->update(['status' => 'selesai']);

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->enum('status', ['draft', 'selesai'])->default('draft')->change();
        });

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ditolak_oleh');
            $table->dropColumn(['status_persetujuan', 'alasan_penolakan', 'ditolak_pada']);
        });
    }
};
