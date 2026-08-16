<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Template Akses (FSD §7.2, BRIEF §6.5) — preset kombinasi menu+aksi utk
 * provisioning cepat pengguna baru. BUKAN role hidup: menerapkan template
 * cuma isi checkbox form Hak Akses (di memori Livewire), hasil simpan
 * akhir sama persis strukturnya spt diisi manual -- TIDAK ADA FK balik ke
 * template asal, jadi bebas diubah tanpa "lepas" dari grup manapun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_akses', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('template_akses_modul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('template_akses')->onDelete('cascade');
            $table->foreignId('modul_id')->constrained('modul')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['template_id', 'modul_id']);
        });

        Schema::create('template_akses_menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('template_akses')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menu')->onDelete('cascade');
            $table->boolean('boleh_lihat')->default(false);
            $table->boolean('boleh_tambah')->default(false);
            $table->boolean('boleh_ubah')->default(false);
            $table->boolean('boleh_hapus')->default(false);
            $table->boolean('boleh_ekspor')->default(false);
            $table->boolean('boleh_verifikasi')->default(false);
            $table->timestamps();

            $table->unique(['template_id', 'menu_id']);
        });

        // 5 template default (nama persis dari group_admin sistem lama,
        // FSD §7.2) -- checklist kosong dulu, diisi progresif begitu menu
        // Anggaran/Operasional/Laporan ada (Fase 2-5). "Kuasa Pengguna
        // Anggaran" masih perlu klarifikasi user soal bedanya dgn
        // "Pengguna Anggaran" -- template-nya tetap dibuat, checklist
        // ditunda sampai jelas.
        $templates = [
            ['nama' => 'Pengguna Anggaran', 'deskripsi' => null],
            ['nama' => 'Kuasa Pengguna Anggaran', 'deskripsi' => 'Belum diklarifikasi bedanya dengan "Pengguna Anggaran" -- checklist ditunda.'],
            ['nama' => 'Pejabat Penatausahaan Barang', 'deskripsi' => null],
            ['nama' => 'Pengurus Barang', 'deskripsi' => null],
            ['nama' => 'Pejabat Pelaksana Teknis Kegiatan (PPTK)', 'deskripsi' => null],
        ];

        foreach ($templates as $t) {
            DB::table('template_akses')->insert(array_merge($t, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('template_akses_menu');
        Schema::dropIfExists('template_akses_modul');
        Schema::dropIfExists('template_akses');
    }
};
