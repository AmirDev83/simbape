<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Riwayat Import RKA + pemisahan menu "Import RKA" (Super Admin) dan "Data RKA". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_import_rka', function (Blueprint $table) {
            $table->id();
            $table->string('nama_file')->nullable();
            $table->string('path_file')->nullable();
            $table->string('tahun_anggaran', 50)->nullable();
            $table->unsignedInteger('baris_total')->default(0);
            $table->unsignedInteger('rka_dibuat')->default(0);
            $table->unsignedInteger('rka_dilewati')->default(0);
            $table->unsignedInteger('detail_dibuat')->default(0);
            $table->decimal('total_pagu', 20, 2)->default(0);
            $table->json('ditolak')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->foreignId('riwayat_import_id')->nullable()->constrained('riwayat_import_rka')->nullOnDelete();
        });

        // RKA yang sudah ada dicatat sebagai satu riwayat awal (tanpa file & daftar tolakan).
        $lama = DB::table('rencana_anggaran')
            ->selectRaw('count(*) as jumlah, coalesce(sum(pagu_anggaran), 0) as pagu, min(created_at) as awal')->first();

        if ($lama->jumlah > 0) {
            $detail = DB::table('rencana_anggaran_detail')->count();
            $id = DB::table('riwayat_import_rka')->insertGetId([
                'tahun_anggaran' => DB::table('rencana_anggaran')->distinct()->orderBy('tahun_anggaran')->pluck('tahun_anggaran')->implode(', '),
                'rka_dibuat' => $lama->jumlah,
                'detail_dibuat' => $detail,
                'total_pagu' => $lama->pagu,
                'keterangan' => 'Data sebelum riwayat import dicatat',
                'created_at' => $lama->awal,
                'updated_at' => $lama->awal,
            ]);
            DB::table('rencana_anggaran')->update(['riwayat_import_id' => $id]);
        }

        // Urutan sidebar: Import RKA dulu, baru Data RKA; menu sesudahnya digeser satu.
        DB::table('menu')->where('modul_id', 2)->whereNull('induk_id')->where('no_urut', '>=', 7)->increment('no_urut');
        DB::table('menu')->where('nama_rute', 'persediaan.rencana-anggaran.index')->update(['nama' => 'Data RKA', 'no_urut' => 7]);

        // Tanpa grant level_menu: halaman ini khusus Super Admin.
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.rka_import',
            'nama' => 'Import RKA',
            'nama_rute' => 'persediaan.import-rka.index',
            'ikon' => 'document-duplicate',
            'no_urut' => 6,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.import-rka.index')->delete();
        DB::table('menu')->where('nama_rute', 'persediaan.rencana-anggaran.index')->update(['nama' => 'RKA', 'no_urut' => 6]);
        DB::table('menu')->where('modul_id', 2)->whereNull('induk_id')->where('no_urut', '>=', 8)->decrement('no_urut');
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('riwayat_import_id');
        });
        Schema::dropIfExists('riwayat_import_rka');
    }
};
