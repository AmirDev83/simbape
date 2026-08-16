<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `nama_dokumen` -- nama file ASLI (`getClientOriginalName()`) dari
 * dokumen yg diunggah, TERPISAH dari `path_dokumen` (nama file di disk
 * SELALU hash acak, gak informatif buat ditampilkan ke operator -- lihat
 * `TemporaryUploadedFile->store()`). Dipakai di baris "Dokumen saat ini:"
 * pada modal RKA (2026-08-10, susulan) biar operator lihat nama file yg
 * mereka kenal (mis. "SK_DPA_2026.pdf"), bukan string hash acak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->string('nama_dokumen')->nullable()->after('path_dokumen');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropColumn('nama_dokumen');
        });
    }
};
