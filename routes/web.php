<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PengumumanBerkasController;
use App\Http\Controllers\PenerimaanHibahDokumenController;
use App\Http\Controllers\RencanaAnggaranDokumenController;

Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/pengumuman/{id}/unduh', [PengumumanBerkasController::class, 'show'])->name('pengumuman.unduh');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.post');
});

Route::middleware(['auth', 'credentials.fresh'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Wajib ganti username+password saat login pertama (akun baru default = NIP)
    Route::get('/ganti-kredensial', \App\Livewire\GantiKredensial\Index::class)->name('ganti-kredensial.index');

    // Dokumen internal (bukan lewat storage:link publik -- lihat RencanaAnggaranDokumenController)
    Route::get('/rencana-anggaran/{id}/unduh', [RencanaAnggaranDokumenController::class, 'show'])->name('rencana-anggaran.unduh');
    Route::get('/rencana-anggaran/{id}/preview', [RencanaAnggaranDokumenController::class, 'preview'])->name('rencana-anggaran.preview');
    Route::get('/penerimaan-hibah/{id}/unduh', [PenerimaanHibahDokumenController::class, 'show'])->name('penerimaan-hibah.unduh');
    Route::get('/penerimaan-hibah/{id}/preview', [PenerimaanHibahDokumenController::class, 'preview'])->name('penerimaan-hibah.preview');

    // Module Selector
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::get('/modules/{code}', [ModuleController::class, 'select'])->name('modules.select');
    
    // Dashboard placeholder
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Modul Administrator
    Route::prefix('admin')->name('admin.')->middleware('menu.access')->group(function () {
        // Beranda
        Route::get('home', function () {
            return view('dashboard');
        })->name('home');

        // Sistem
        Route::get('modul', \App\Livewire\Administrator\Modul\Index::class)->name('modul.index');
        Route::get('menu', \App\Livewire\Administrator\Menu\Index::class)->name('menu.index');
        Route::get('level', \App\Livewire\Administrator\Level\Index::class)->name('level.index');
        Route::get('integrasi-apisimak', \App\Livewire\Administrator\IntegrasiApisimak\Index::class)->name('integrasi-apisimak.index');

        // Master Data (data referensi lintas-modul, sengaja tetap di Administrator -- keputusan user 2026-08-07: terlalu banyak modul tidak optimal)
        // Kode Anggaran/Struktur Anggaran/Jenis Barang/Barang PINDAH ke Persediaan 2026-08-09 (konsolidasi menu, dikonfirmasi user -- lihat grup Persediaan di bawah)
        // Sumber Dana TETAP di sini (dikonfirmasi ulang user 2026-08-09, hari sama -- jangan pindah lagi)
        Route::get('opd', \App\Livewire\Administrator\Opd\Index::class)->name('opd.index');
        Route::get('unit-kerja', \App\Livewire\Administrator\UnitKerja\Index::class)->name('unit-kerja.index');
        Route::get('pegawai', \App\Livewire\Administrator\Pegawai\Index::class)->name('pegawai.index');
        Route::get('sumber-dana', \App\Livewire\Administrator\SumberDana\Index::class)->name('sumber-dana.index');

        // Manajemen Pengguna (Livewire)
        Route::get('pengguna', \App\Livewire\Administrator\Pengguna\Index::class)->name('pengguna.index');

        // Placeholder untuk menu lainnya
        // Pengumuman + Regulasi digabung 2026-08-08 -- lihat kolom `kategori`
        Route::get('pengumuman', \App\Livewire\Administrator\Pengumuman\Index::class)->name('pengumuman.index');
        Route::get('log-aktivitas', \App\Livewire\Administrator\LogAktivitas\Index::class)->name('log-aktivitas.index');
        Route::get('pengaturan', \App\Livewire\Administrator\Pengaturan\Index::class)->name('pengaturan.index');
    });

    // Modul Persediaan
    Route::prefix('persediaan')->name('persediaan.')->middleware('menu.access')->group(function () {
        // Beranda (2026-08-15) -- dashboard khusus Persediaan, BEDA dari
        // `/dashboard` generik placeholder yang dipakai semua modul.
        Route::get('home', \App\Livewire\Persediaan\Home\Index::class)->name('home.index');

        // Konfigurasi
        Route::get('data-pejabat', \App\Livewire\Persediaan\DataPejabat\Index::class)->name('data-pejabat.index');
        Route::get('data-pengurus-pekerjaan', \App\Livewire\Persediaan\DataPengurusPekerjaan\Index::class)->name('data-pengurus-pekerjaan.index');
        Route::get('panitia-penerima-barang', \App\Livewire\Persediaan\PanitiaPenerimaBarang\Index::class)->name('panitia-penerima-barang.index');
        Route::get('ruangan', \App\Livewire\Persediaan\Ruangan\Index::class)->name('ruangan.index');
        Route::get('pengaturan', \App\Livewire\Persediaan\Pengaturan\Index::class)->name('pengaturan.index');

        Route::get('rekanan', \App\Livewire\Persediaan\Rekanan\Index::class)->name('rekanan.index');
        Route::get('data-pegawai', \App\Livewire\Persediaan\DataPegawai\Index::class)->name('data-pegawai.index');

        // Master RKA (pindah dari Administrator 2026-08-09 -- konsolidasi, dikonfirmasi user)
        Route::get('kode-anggaran', \App\Livewire\Persediaan\KodeAnggaran\Index::class)->name('kode-anggaran.index');
        Route::get('struktur-anggaran', \App\Livewire\Persediaan\StrukturAnggaran\Index::class)->name('struktur-anggaran.index');
        Route::get('jenis-barang', \App\Livewire\Persediaan\JenisBarang\Index::class)->name('jenis-barang.index');
        Route::get('barang', \App\Livewire\Persediaan\Barang\Index::class)->name('barang.index');

        // RKA (2026-08-09) -- header+detail, lihat FSD §9 v3.31-v3.33
        Route::get('rka', \App\Livewire\Persediaan\RencanaAnggaran\Index::class)->name('rencana-anggaran.index');
        Route::get('import-rka', \App\Livewire\Persediaan\RencanaAnggaran\Riwayat::class)->name('import-rka.index');

        // Pengadaan (2026-08-14) -- 1 menu utk rantai 7 tahap Order Barang,
        // lihat memory session "pengadaan-order-barang-design" utk desain lengkap.
        Route::get('pengadaan', \App\Livewire\Persediaan\Pengadaan\Index::class)->name('pengadaan.index');
        Route::get('pengadaan/{id}/cetak/{dokumen}', \App\Http\Controllers\DokumenPengadaanController::class)->whereNumber('id')->name('pengadaan.cetak');

        // Penerimaan Hibah (2026-08-15) -- jalur barang masuk TANPA RKA/Rekanan-
        // pembelian, lihat docs/design.md & docblock PenerimaanBarang.
        Route::get('penerimaan-hibah', \App\Livewire\Persediaan\PenerimaanHibah\Index::class)->name('penerimaan-hibah.index');

        // Pemakaian Barang (2026-08-15) -- menu pertama modul Operasional,
        // distribusi barang dari gudang OPD/UPT ke Ruangan tujuan.
        Route::get('pemakaian-barang', \App\Livewire\Persediaan\PemakaianBarang\Index::class)->name('pemakaian-barang.index');

        // Laporan (2026-08-15) -- Stok Opname adalah laporan pertama.
        Route::get('stok-opname', \App\Livewire\Persediaan\StokOpname\Index::class)->name('stok-opname.index');
        Route::get('laporan-persediaan', \App\Livewire\Persediaan\LaporanPersediaan\Index::class)->name('laporan-persediaan.index');
        Route::get('buku-pengeluaran', \App\Livewire\Persediaan\BukuPengeluaran\Index::class)->name('buku-pengeluaran.index');
        Route::get('buku-penerimaan', \App\Livewire\Persediaan\BukuPenerimaan\Index::class)->name('buku-penerimaan.index');
        Route::get('berita-acara-stok-opname', \App\Livewire\Persediaan\BeritaAcaraStokOpname\Index::class)->name('berita-acara-stok-opname.index');
    });
});
