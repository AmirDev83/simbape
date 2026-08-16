<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Status RKA disederhanakan dari 3 tahap (`draft`→`dikunci`→`disetujui`,
 * 2 aksi terpisah) jadi 2 tahap saja (`draft`→`selesai`, 1 aksi) --
 * keputusan user 2026-08-09 menjawab pertanyaan terbuka lama (FSD §9
 * v3.10/backlog #5: "1 aksi gabungan atau 2 aksi terpisah?"). Kolom
 * `dikunci_pada`/`dikunci_oleh` di-rename jadi `selesai_pada`/`selesai_oleh`
 * supaya namanya konsisten dgn status baru (bukan kolom baru, cuma rename
 * -- tabel masih 0 baris jadi aman).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->renameColumn('dikunci_pada', 'selesai_pada');
            $table->renameColumn('dikunci_oleh', 'selesai_oleh');
        });

        DB::statement("ALTER TABLE tbl_rencana_anggaran MODIFY status ENUM('draft', 'selesai') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tbl_rencana_anggaran MODIFY status ENUM('draft', 'dikunci', 'disetujui') NOT NULL DEFAULT 'draft'");

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->renameColumn('selesai_pada', 'dikunci_pada');
            $table->renameColumn('selesai_oleh', 'dikunci_oleh');
        });
    }
};
