<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Log aktivitas pengguna - audit trail (immutable)
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->onDelete('set null');
            $table->string('nama_pengguna', 150)->nullable();
            $table->string('nip_pengguna', 20)->nullable();
            $table->string('opd_pengguna', 255)->nullable();
            $table->string('unit_pengguna', 255)->nullable();
            $table->enum('aksi', ['masuk','keluar','tambah','ubah','hapus','lihat','ekspor','verifikasi','unggah','unduh']);
            $table->string('modul', 100)->nullable();
            $table->string('menu', 100)->nullable();
            $table->string('tipe_model', 100)->nullable();
            $table->string('id_model', 50)->nullable();
            $table->string('label_model', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('pengguna_id');
            $table->index('aksi');
            $table->index('created_at');
        });

        // Notifikasi dalam aplikasi (realtime via Reverb)
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->onDelete('cascade');
            $table->string('judul', 255)->nullable();
            $table->text('pesan')->nullable();
            $table->enum('tipe', ['info','peringatan','sukses','error'])->default('info');
            $table->json('data')->nullable();
            $table->string('url', 255)->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pengguna_id', 'dibaca_pada']);
        });

        // Pengumuman untuk halaman beranda
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 255);
            $table->string('slug', 255)->unique()->nullable();
            $table->longText('konten')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->boolean('dipublikasikan')->default(false);
            $table->timestamp('dipublikasikan_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });

        // Regulasi / peraturan yang bisa diunduh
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

        // Pengaturan umum aplikasi (key-value store)
        Schema::create('pengaturan_aplikasi', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('kelompok', 50)->default('umum');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_aplikasi');
        Schema::dropIfExists('regulasi');
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('log_aktivitas');
    }
};
