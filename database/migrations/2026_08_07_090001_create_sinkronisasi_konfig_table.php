<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sinkronisasi_konfig', function (Blueprint $table) {
            $table->id();
            $table->enum('entitas', ['pegawai', 'opd_upt']);
            $table->string('nama', 100);
            $table->string('endpoint_url', 255)->nullable();
            $table->enum('metode_autentikasi', ['api_key', 'bearer_token', 'oauth2'])->default('bearer_token');
            $table->text('kredensial')->nullable(); // disimpan terenkripsi (Laravel encrypted cast)
            $table->enum('interval_sinkron', ['harian', 'mingguan', 'bulanan', 'manual'])->default('manual');
            $table->smallInteger('tanggal_jadwal')->nullable(); // 1-28, bila interval='bulanan'
            $table->time('jam_jadwal')->nullable()->default('01:00:00');
            $table->boolean('is_active')->default(false);
            $table->timestamp('terakhir_sinkron_at')->nullable();
            $table->enum('terakhir_sinkron_status', ['sukses', 'gagal', 'sebagian'])->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamps();

            $table->unique('entitas', 'uq_sinkron_entitas');
        });

        Schema::create('sync_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konfig_id')->constrained('sinkronisasi_konfig')->cascadeOnDelete();
            $table->string('entitas', 30);
            $table->enum('status', ['sukses', 'gagal', 'sebagian']);
            $table->integer('jumlah_diproses')->default(0);
            $table->integer('jumlah_baru')->default(0);
            $table->integer('jumlah_diperbarui')->default(0);
            $table->integer('jumlah_gagal')->default(0);
            $table->text('pesan_error')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_log');
        Schema::dropIfExists('sinkronisasi_konfig');
    }
};
