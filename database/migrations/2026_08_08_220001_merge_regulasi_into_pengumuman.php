<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gabung Regulasi ke Pengumuman jadi 1 fitur (keputusan user 2026-08-08):
 * "Pengumuman dan Regulasi dijadikan 1 Pengumuman aja; cuma ditambahkan
 * pengelompokan apakah Pengumuman atau Regulasi." Kolom `regulasi` yang
 * tidak ada padanan di `pengumuman` (path_berkas/hash_berkas/jumlah_unduhan/
 * status_aktif) diserap sbg kolom baru `pengumuman` yg dipakai bersama utk
 * KEDUA kategori (bukan cuma utk kategori regulasi) supaya unduhan berkas
 * pengumuman & regulasi sama-sama terhitung lewat 1 alur, konsisten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->enum('kategori', ['pengumuman', 'regulasi'])->default('pengumuman')->after('id');
            $table->char('hash_berkas', 64)->nullable()->after('ukuran_berkas');
            $table->integer('jumlah_unduhan')->default(0)->after('hash_berkas');
        });

        // Pindahkan data regulasi yang sudah ada (kalau ada) ke pengumuman,
        // supaya tidak hilang -- deskripsi->konten, path_berkas->berkas,
        // status_aktif->dipublikasikan (padanan makna: keduanya "boleh
        // dilihat/diunduh publik").
        $regulasiRows = DB::table('regulasi')->get();
        foreach ($regulasiRows as $row) {
            DB::table('pengumuman')->insert([
                'kategori'            => 'regulasi',
                'judul'               => $row->judul,
                'slug'                => null,
                'konten'              => $row->deskripsi,
                'gambar'              => null,
                'berkas'              => $row->path_berkas,
                'ukuran_berkas'       => $row->ukuran_berkas,
                'hash_berkas'         => $row->hash_berkas,
                'jumlah_unduhan'      => $row->jumlah_unduhan,
                'dipublikasikan'      => $row->status_aktif,
                'dipublikasikan_pada' => $row->status_aktif ? $row->created_at : null,
                'dibuat_oleh'         => $row->dibuat_oleh,
                'created_at'          => $row->created_at,
                'updated_at'          => $row->updated_at,
            ]);
        }

        Schema::dropIfExists('regulasi');

        DB::table('menu')->where('kode', 'adm.regulasi')->delete();
    }

    public function down(): void
    {
        Schema::create('regulasi', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 255);
            $table->text('deskripsi')->nullable();
            $table->string('path_berkas', 255)->nullable();
            $table->char('hash_berkas', 64)->nullable();
            $table->integer('ukuran_berkas')->nullable();
            $table->integer('jumlah_unduhan')->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });

        $regulasiRows = DB::table('pengumuman')->where('kategori', 'regulasi')->get();
        foreach ($regulasiRows as $row) {
            DB::table('regulasi')->insert([
                'judul'          => $row->judul,
                'deskripsi'      => $row->konten,
                'path_berkas'    => $row->berkas,
                'hash_berkas'    => $row->hash_berkas,
                'ukuran_berkas'  => $row->ukuran_berkas,
                'jumlah_unduhan' => $row->jumlah_unduhan,
                'status_aktif'   => $row->dipublikasikan,
                'dibuat_oleh'    => $row->dibuat_oleh,
                'created_at'     => $row->created_at,
                'updated_at'     => $row->updated_at,
            ]);
        }

        DB::table('pengumuman')->where('kategori', 'regulasi')->delete();

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'hash_berkas', 'jumlah_unduhan']);
        });
    }
};
