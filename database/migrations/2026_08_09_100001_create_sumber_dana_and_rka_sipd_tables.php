<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RKA wajib ikut format SIPD (2026-08-09, susulan) -- dipicu user dapat
 * info dari ahli + lampiran data nyata `docs/DPAP BKD 2024.csv`. Dianalisis
 * langsung dari kolom CSV (real RKA 1 OPD, 374 baris): urutan Sub Kegiatan
 * -> Sumber Dana -> Kode Rekening -> Standar Harga -> Pagu. 2 konsep BARU
 * yg belum ada sama sekali di app kita:
 *
 * 1. `sumber_dana` (DAU/DAK/PAD dst) -- daftar pendek, dikonfirmasi user
 *    dikelola manual Super Admin (pola sama `jenis_barang`).
 * 2. `standar_harga` (SSH -- Satuan Standar Harga) -- ini yg SIPD anggap
 *    "Barang", TAPI harga per item SUDAH DITETAPKAN pemda per tahun
 *    anggaran, BUKAN diinput bebas per RKA. ⚠️ Sumber datanya (import file
 *    resmi tahunan vs API) MASIH DIDISKUSIKAN user dgn ahli -- makanya
 *    tabel ini dibuat TANPA UI dulu (belum ada Livewire component-nya,
 *    cuma skema + model), jangan bangun form input sebelum keputusan
 *    turun.
 *
 * `rencana_anggaran` (RKA, dari bootstrap awal `2026_08_06_100007`) diubah
 * dari "header saja dgn nilai_pagu diketik manual" jadi "header + detail
 * per barang" (pola invoice) -- `nilai_pagu` KE DEPANNYA dihitung dari SUM
 * `rencana_anggaran_detail`, bukan diketik (logika penghitungan itu di
 * level Livewire nanti, bukan DB trigger). `sumber_dana_id` ditambah ke
 * header + masuk unique key (1 Sub Kegiatan+Kode Rekening bisa py lebih
 * dari 1 baris kalau sumber dananya beda, sesuai pola nyata di CSV).
 *
 * Concurrency (OPD/UPT bisa entry bersamaan): UNIQUE constraint di level
 * DATABASE (bukan cuma dicek di PHP) utk header (kombinasi tahun+opd+upt+
 * subkegiatan+rekening+sumberdana) DAN detail (1 header gak boleh py 2
 * baris Standar Harga yg sama, harus digabung kuantitasnya) -- MySQL yg
 * jadi wasit terakhir kalau 2 request masuk bersamaan, bukan cuma
 * `Livewire::updatingSearch()`-style guard PHP yg bisa race condition.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sumber_dana', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('standar_harga', function (Blueprint $table) {
            $table->id();
            $table->char('tahun_anggaran', 4);
            $table->string('kode', 50);
            $table->string('nama', 255);
            $table->decimal('harga_satuan', 20, 2)->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['tahun_anggaran', 'kode']);
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique('unik_rka_index');

            $table->foreignId('sumber_dana_id')->nullable()->after('kode_anggaran_id')->constrained('sumber_dana');

            $table->unique(
                ['tahun_anggaran', 'opd_id', 'unit_kerja_id', 'sub_kegiatan_id', 'kode_anggaran_id', 'sumber_dana_id'],
                'unik_rka_sipd'
            );
        });

        Schema::create('rencana_anggaran_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rencana_anggaran_id')->constrained('rencana_anggaran')->cascadeOnDelete();
            $table->foreignId('standar_harga_id')->constrained('standar_harga');
            $table->decimal('kuantitas', 15, 2);
            $table->decimal('harga_satuan', 20, 2); // salinan dari standar_harga saat baris ini dibuat -- SENGAJA tidak dibaca live dari standar_harga, supaya RKA lama gak ikut berubah kalau SSH tahun berjalan direvisi
            $table->decimal('subtotal', 20, 2);
            $table->timestamps();

            $table->unique(['rencana_anggaran_id', 'standar_harga_id'], 'unik_rka_detail_barang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_anggaran_detail');

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique('unik_rka_sipd');
            $table->dropConstrainedForeignId('sumber_dana_id');

            $table->unique(['tahun_anggaran', 'opd_id', 'sub_kegiatan_id', 'kode_anggaran_id'], 'unik_rka_index');
        });

        Schema::dropIfExists('standar_harga');
        Schema::dropIfExists('sumber_dana');
    }
};
