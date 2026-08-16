<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header Rencana Kebutuhan Anggaran (RKA) Belanja Persediaan
        Schema::create('rencana_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('no_dokumen', 150)->unique()->nullable();
            $table->char('tahun_anggaran', 4);
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('sub_kegiatan_id')->nullable()->constrained('sub_kegiatan_anggaran');
            $table->foreignId('kode_anggaran_id')->nullable()->constrained('kode_anggaran');
            $table->decimal('nilai_pagu', 20, 2)->default(0);
            $table->decimal('nilai_pagu_revisi', 20, 2)->default(0);
            $table->json('rincian_bulanan');              // Rincian per bulan [1..12]
            $table->foreignId('pptk_id')->nullable()->constrained('pengguna');
            $table->enum('status', ['draft', 'dikunci', 'disetujui'])->default('draft');
            $table->timestamp('dikunci_pada')->nullable();
            $table->foreignId('dikunci_oleh')->nullable()->constrained('pengguna');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->unique(['tahun_anggaran', 'opd_id', 'sub_kegiatan_id', 'kode_anggaran_id'], 'unik_rka_index');
            $table->index(['tahun_anggaran', 'opd_id', 'status']);
        });

        // Riwayat persetujuan anggaran (snapshot saat dikunci)
        Schema::create('persetujuan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->char('tahun_anggaran', 4);
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan_anggaran');
            $table->foreignId('kode_anggaran_id')->constrained('kode_anggaran');
            $table->decimal('nilai_pagu', 20, 2)->default(0);
            $table->json('rincian_bulanan');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_anggaran');
        Schema::dropIfExists('rencana_anggaran');
    }
};
