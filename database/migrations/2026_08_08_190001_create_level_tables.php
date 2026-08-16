<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perombakan besar 2026-08-08 (keputusan user setelah riset pola
 * `D:\PALUTA\SPPD Online`): "Level" jadi SATU sumber kebenaran utk scope
 * data DAN akses menu sekaligus -- gantikan kombinasi lama (`peran` cuma
 * atur scope + Hak Akses manual per-orang terpisah). Begitu admin pilih
 * Level utk 1 pengguna, otomatis dapat semua menu sesuai Level itu --
 * TIDAK ADA LAGI centang manual per-orang (halaman Hak Akses dihapus).
 *
 * `level` = penerus `template_akses` (isi tabelnya sama: nama+deskripsi),
 * DITAMBAH `tipe_scope` yg menentukan cakupan data (FSD §1.3a):
 * - bypass_total  -> Super Admin: lihat semua data, DAN semua menu tanpa
 *                    perlu grant apa pun (level_modul/level_menu diabaikan)
 * - bypass_scope  -> Admin: lihat semua data (spt Super Admin), TAPI menu
 *                    tetap ketat sesuai grant level_modul/level_menu
 * - scoped        -> Operator + semua level bisnis (Kuasa Pengguna
 *                    Anggaran, Pengurus Barang, dst): data dibatasi
 *                    OPD/UPT sendiri, menu jg ketat sesuai grant
 *
 * `level_modul`/`level_menu` = penerus `template_akses_modul`/`_menu`,
 * struktur identik. Data 5 level bisnis lama dipindah apa adanya (masih
 * kosong checklist-nya, sesuai rencana "isi progresif Fase 2+" -- KECUALI
 * "Kuasa Pengguna Anggaran" yg masih nunggu klarifikasi user).
 *
 * Operator diberi grant AWAL yg masuk akal (Beranda + semua Master Data +
 * Pengumuman/Regulasi + Daftar Pengguna, FULL 6 aksi) TAPI TIDAK termasuk
 * grup Sistem (Modul Sistem/Menu Sistem/Integrasi apisimak/Kelola Level)
 * atau Log Aktivitas/Pengaturan Aplikasi -- itu tetap wewenang Super
 * Admin/Admin. Ini titik AWAL yg bisa diubah admin kapan saja lewat
 * halaman Kelola Level, bukan aturan baku permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
            $table->enum('tipe_scope', ['bypass_total', 'bypass_scope', 'scoped'])->default('scoped');
            $table->timestamps();
        });

        Schema::create('level_modul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('level')->onDelete('cascade');
            $table->foreignId('modul_id')->constrained('modul')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['level_id', 'modul_id']);
        });

        Schema::create('level_menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('level')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menu')->onDelete('cascade');
            $table->boolean('boleh_lihat')->default(false);
            $table->boolean('boleh_tambah')->default(false);
            $table->boolean('boleh_ubah')->default(false);
            $table->boolean('boleh_hapus')->default(false);
            $table->boolean('boleh_ekspor')->default(false);
            $table->boolean('boleh_verifikasi')->default(false);
            $table->timestamps();

            $table->unique(['level_id', 'menu_id']);
        });

        // Pindahkan 5 level bisnis lama dari template_akses (checklist
        // masih kosong utk semuanya, sesuai rencana isi progresif)
        $petaLevelLama = [];
        foreach (DB::table('template_akses')->orderBy('id')->get() as $t) {
            $levelId = DB::table('level')->insertGetId([
                'nama' => $t->nama,
                'deskripsi' => $t->deskripsi,
                'tipe_scope' => 'scoped',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $petaLevelLama[$t->id] = $levelId;
        }
        foreach (DB::table('template_akses_modul')->get() as $row) {
            DB::table('level_modul')->insert([
                'level_id' => $petaLevelLama[$row->template_id],
                'modul_id' => $row->modul_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        foreach (DB::table('template_akses_menu')->get() as $row) {
            DB::table('level_menu')->insert([
                'level_id' => $petaLevelLama[$row->template_id],
                'menu_id' => $row->menu_id,
                'boleh_lihat' => $row->boleh_lihat,
                'boleh_tambah' => $row->boleh_tambah,
                'boleh_ubah' => $row->boleh_ubah,
                'boleh_hapus' => $row->boleh_hapus,
                'boleh_ekspor' => $row->boleh_ekspor,
                'boleh_verifikasi' => $row->boleh_verifikasi,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3 level baku baru
        $superAdminId = DB::table('level')->insertGetId([
            'nama' => 'Super Admin', 'deskripsi' => 'Akses penuh tanpa batas -- data maupun menu.',
            'tipe_scope' => 'bypass_total', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $adminId = DB::table('level')->insertGetId([
            'nama' => 'Admin', 'deskripsi' => 'Lihat semua data lintas OPD/UPT, tapi menu tetap dibatasi grant di bawah.',
            'tipe_scope' => 'bypass_scope', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $operatorId = DB::table('level')->insertGetId([
            'nama' => 'Operator', 'deskripsi' => 'Data dibatasi OPD/UPT sendiri. Default akses penuh ke Master Data -- bisa disesuaikan kapan saja di halaman ini.',
            'tipe_scope' => 'scoped', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Grant awal Operator: Beranda + Manajemen User + semua Master
        // Data + Pengumuman + Regulasi, FULL 6 aksi. TIDAK termasuk grup
        // Sistem, Log Aktivitas, Pengaturan Aplikasi (tetap wewenang
        // Admin/Super Admin).
        $kodeMenuOperator = [
            'adm.home', 'adm.users', 'adm.users.daftar', 'adm.master',
            'adm.master.opd', 'adm.master.unit_kerja', 'adm.master.pegawai',
            'adm.master.kode_rekening', 'adm.master.kode_anggaran',
            'adm.master.struktur_anggaran', 'adm.master.pejabat_opd',
            'adm.pengumuman', 'adm.regulasi',
        ];
        $modulAdministratorId = DB::table('modul')->where('kode', 'administrator')->value('id');

        if ($modulAdministratorId) {
            DB::table('level_modul')->insert([
                'level_id' => $operatorId, 'modul_id' => $modulAdministratorId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $menuOperator = DB::table('menu')->whereIn('kode', $kodeMenuOperator)->get();
        foreach ($menuOperator as $menu) {
            DB::table('level_menu')->insert([
                'level_id' => $operatorId, 'menu_id' => $menu->id,
                'boleh_lihat' => true, 'boleh_tambah' => true, 'boleh_ubah' => true,
                'boleh_hapus' => true, 'boleh_ekspor' => true, 'boleh_verifikasi' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('level_menu');
        Schema::dropIfExists('level_modul');
        Schema::dropIfExists('level');
    }
};
