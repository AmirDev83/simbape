<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aktivasi modul Persediaan (baris `modul` id=2 sudah ada dari percobaan
 * awal user 2026-08-07, kode='Persediaan' huruf besar, deskripsi='Kosong',
 * warna=null -- dinormalisasi di sini) + 3 tabel Konfigurasi pertama
 * (Data Pejabat, Data Pengurus Pekerjaan, Data Rekanan) yang sudah
 * difinalkan strukturnya lewat diskusi user 2026-08-08.
 *
 * `pejabat_opd`/`panitia_pph`/`panitia_pph_anggota`/`penerima_barang_opd`
 * (skema Fase 1 lama, sempat py UI di Administrator lalu dihapus total)
 * TIDAK dipakai lagi -- `data_pejabat` & `data_pengurus_pekerjaan` di sini
 * adalah desain BARU & LEBIH SEDERHANA, bukan lanjutan dari tabel lama itu.
 * Tabel lama dibiarkan apa adanya (tidak dihapus, cuma tidak dipakai).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh install: baris modul id=1 & id=2 belum ada (tadinya dibuat manual lewat UI) -- pastikan ada
        DB::table('modul')->insertOrIgnore([
            ['id' => 1, 'kode' => 'administrator', 'nama' => 'Administrator', 'no_urut' => 1, 'status_aktif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'kode' => 'Persediaan', 'nama' => 'Persediaan', 'no_urut' => 2, 'status_aktif' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ── Normalisasi baris modul Persediaan yang sudah ada ──────────
        DB::table('modul')->where('id', 2)->update([
            'kode' => 'persediaan',
            'nama' => 'Persediaan',
            'deskripsi' => 'Modul pengelolaan RKA, pengadaan, penerimaan, pengeluaran, dan laporan barang persediaan.',
            'ikon' => 'archive-box',
            'warna' => '#10b981',
            'no_urut' => 2,
            'status_aktif' => true,
            'updated_at' => now(),
        ]);

        // Bersihkan menu sampah percobaan awal (kode 'Per.home', nyasar ke admin.menu.index)
        DB::table('menu')->where('modul_id', 2)->delete();

        // ── Data Pejabat (Pimpinan + Bendahara, 1 baris per OPD/UPT) ────
        Schema::create('data_pejabat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('pimpinan_pegawai_id')->nullable()->constrained('pegawai');
            $table->foreignId('bendahara_pegawai_id')->nullable()->constrained('pegawai');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->unique(['opd_id', 'unit_kerja_id']);
        });

        // ── Data Pengurus Pekerjaan (5 jabatan, 1 baris per jabatan) ────
        Schema::create('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->enum('jabatan', [
                'pengguna_anggaran',
                'kuasa_pengguna_anggaran',
                'pejabat_penatausahaan_barang',
                'pengurus_barang',
                'pptk',
            ]);
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->unique(['opd_id', 'unit_kerja_id', 'jabatan']);
        });

        // ── Data Rekanan (global, dedup via NPWP) ───────────────────────
        Schema::create('rekanan', function (Blueprint $table) {
            $table->id();
            $table->string('npwp', 30)->unique();
            $table->string('nama_perusahaan', 255);
            $table->string('nama_direktur', 150)->nullable();
            $table->text('alamat')->nullable();
            $table->string('kabupaten_kota', 100)->nullable();
            $table->string('no_telp_fax', 50)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });

        // ── Menu Persediaan ──────────────────────────────────────────
        $konfigurasiId = DB::table('menu')->insertGetId([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.konfigurasi',
            'nama' => 'Konfigurasi',
            'nama_rute' => null,
            'ikon' => 'cog-6-tooth',
            'no_urut' => 1,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('menu')->insert([
            [
                'modul_id' => 2,
                'induk_id' => $konfigurasiId,
                'kode' => 'psd.konfigurasi.pejabat',
                'nama' => 'Data Pejabat',
                'nama_rute' => 'persediaan.data-pejabat.index',
                'ikon' => 'identification',
                'no_urut' => 1,
                'status_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'modul_id' => 2,
                'induk_id' => $konfigurasiId,
                'kode' => 'psd.konfigurasi.pengurus_pekerjaan',
                'nama' => 'Data Pengurus Pekerjaan',
                'nama_rute' => 'persediaan.data-pengurus-pekerjaan.index',
                'ikon' => 'user-group',
                'no_urut' => 2,
                'status_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.rekanan',
            'nama' => 'Data Rekanan',
            'nama_rute' => 'persediaan.rekanan.index',
            'ikon' => 'building-storefront',
            'no_urut' => 2,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('modul_id', 2)->delete();
        Schema::dropIfExists('rekanan');
        Schema::dropIfExists('data_pengurus_pekerjaan');
        Schema::dropIfExists('data_pejabat');

        DB::table('modul')->where('id', 2)->update([
            'kode' => 'Persediaan',
            'deskripsi' => 'Kosong',
            'ikon' => 'lock-closed',
            'warna' => null,
            'no_urut' => 0,
            'updated_at' => now(),
        ]);
    }
};
