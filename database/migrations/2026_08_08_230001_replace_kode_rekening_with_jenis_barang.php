<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ganti total "Kode Rekening Barang" (`kode_rekening`, hierarki 8 level ala
 * Bagan Akun Standar) jadi 2 tabel FLAT: `jenis_barang` (kategori) +
 * `barang` (Data Barang) -- keputusan user 2026-08-08: 8 level terlalu
 * dalam utk app persediaan (bukan app keuangan pemda spt sistem lama).
 * `kode` di kedua tabel INPUT MANUAL (bukan disusun dari kode induk
 * berjenjang), PK tetap auto-increment biasa. Tidak ada link ke
 * `kode_anggaran` (dikonfirmasi user -- Barang tidak perlu tahu soal Kode
 * Anggaran, itu dipilih sendiri di form transaksi/RKA). Lihat FSD §6.1d
 * v3.6 & CLAUDE.md utk detail lengkap.
 *
 * `kode_rekening` KOSONG (0 baris) saat migrasi ini ditulis -- tidak perlu
 * migrasi data, langsung drop+create.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_barang_id')->constrained('jenis_barang');
            $table->string('kode', 50)->unique();
            $table->string('nama', 255);
            $table->string('satuan', 30)->nullable();
            $table->string('spesifikasi', 255)->nullable();
            $table->decimal('harga', 18, 2)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        // Repoint FK transaksi dari kode_rekening_id -> barang_id (tabel
        // penerimaan/pengeluaran/stok_opname sendiri masih kosong juga,
        // belum ada UI Fase 4/5 -- aman drop+recreate kolom FK).
        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kode_rekening_id');
        });
        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->foreignId('barang_id')->nullable()->after('penerimaan_id')->constrained('barang');
        });

        Schema::table('item_pengeluaran_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kode_rekening_id');
        });
        Schema::table('item_pengeluaran_barang', function (Blueprint $table) {
            $table->foreignId('barang_id')->nullable()->after('pengeluaran_id')->constrained('barang');
        });

        Schema::table('stok_opname', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kode_rekening_id');
        });
        Schema::table('stok_opname', function (Blueprint $table) {
            $table->foreignId('barang_id')->nullable()->after('unit_kerja_id')->constrained('barang');
        });

        Schema::dropIfExists('kode_rekening');

        // Menu: hapus "Kode Rekening Barang" dari grup Master Data, ganti
        // grup baru "Master Rekening Barang" (sejajar Master Data, BUKAN
        // di dalamnya -- sidebar cuma dukung 1 level nesting) berisi
        // "Jenis Barang" + "Master Barang".
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        if ($modulId) {
            DB::table('menu')->where('kode', 'adm.master.kode_rekening')->delete();

            $groupId = DB::table('menu')->insertGetId([
                'modul_id'     => $modulId,
                'induk_id'     => null,
                'kode'         => 'adm.rekening_barang',
                'nama'         => 'Master Rekening Barang',
                'nama_rute'    => null,
                'ikon'         => 'archive-box',
                'no_urut'      => 4,
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            DB::table('menu')->insert([
                [
                    'modul_id'     => $modulId,
                    'induk_id'     => $groupId,
                    'kode'         => 'adm.rekening_barang.jenis',
                    'nama'         => 'Jenis Barang',
                    'nama_rute'    => 'admin.jenis-barang.index',
                    'ikon'         => 'tag',
                    'no_urut'      => 1,
                    'status_aktif' => true,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ],
                [
                    'modul_id'     => $modulId,
                    'induk_id'     => $groupId,
                    'kode'         => 'adm.rekening_barang.barang',
                    'nama'         => 'Master Barang',
                    'nama_rute'    => 'admin.barang.index',
                    'ikon'         => 'cube',
                    'no_urut'      => 2,
                    'status_aktif' => true,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        $groupId = DB::table('menu')->where('kode', 'adm.rekening_barang')->value('id');
        DB::table('menu')->whereIn('kode', ['adm.rekening_barang.jenis', 'adm.rekening_barang.barang'])->delete();
        if ($groupId) {
            DB::table('menu')->where('id', $groupId)->delete();
        }

        Schema::create('kode_rekening', function (Blueprint $table) {
            $table->id();
            $table->foreignId('induk_id')->nullable()->constrained('kode_rekening')->onDelete('cascade');
            $table->unsignedTinyInteger('level');
            $table->string('kode', 30);
            $table->string('nama', 255);
            $table->string('satuan', 30)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['induk_id', 'kode']);
        });

        Schema::table('stok_opname', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barang_id');
        });
        Schema::table('stok_opname', function (Blueprint $table) {
            $table->foreignId('kode_rekening_id')->nullable()->constrained('kode_rekening');
        });

        Schema::table('item_pengeluaran_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barang_id');
        });
        Schema::table('item_pengeluaran_barang', function (Blueprint $table) {
            $table->foreignId('kode_rekening_id')->nullable()->constrained('kode_rekening');
        });

        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barang_id');
        });
        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->foreignId('kode_rekening_id')->nullable()->constrained('kode_rekening');
        });

        Schema::dropIfExists('barang');
        Schema::dropIfExists('jenis_barang');
    }
};
