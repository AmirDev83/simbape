<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPengurusPekerjaan extends Model
{
    protected $table = 'data_pengurus_pekerjaan';

    const JABATAN = [
        'pengguna_anggaran' => 'Pengguna Anggaran',
        'kuasa_pengguna_anggaran' => 'Kuasa Pengguna Anggaran',
        'pejabat_penatausahaan_barang' => 'Pejabat Penatausahaan Barang',
        'pengurus_barang' => 'Pengurus Barang',
        'ppk' => 'Pejabat Pelaksana Teknis Kegiatan (PPTK)', // kunci DB tetap 'ppk'
    ];

    /** Semua PPTK OPD (unitKerjaId null) atau UPT tertentu. Kunci jabatan di DB tetap 'ppk'. */
    /** Tahun anggaran yang dipilih saat login. */
    public static function tahunAktif(): string
    {
        return (string) session('active_year', date('Y'));
    }

    /**
     * Isian awal "nama jabatan di surat"; user boleh mengubahnya (mis. tambah "Plt.").
     * $jabatan: kunci JABATAN, atau 'pimpinan' / 'bendahara' (Data Pejabat).
     */
    public static function jabatanBawaan(string $jabatan, string $namaUnit, bool $upt = false): string
    {
        $nama = trim($namaUnit);

        return match ($jabatan) {
            'ppk' => 'PPTK',
            'pejabat_penatausahaan_barang' => "Pejabat Penatausahaan Barang {$nama}",
            'pengurus_barang' => ($upt ? 'Pengurus Barang Pembantu ' : 'Pengurus Barang Pengguna ') . $nama,
            'bendahara' => ($upt ? 'Bendahara Pengeluaran Pembantu ' : 'Bendahara Pengeluaran ') . $nama,
            default => match (true) { // PA, KPA, pimpinan
                (bool) preg_match('/^(badan|dinas|upt|puskesmas)\b/i', $nama) => "Kepala {$nama}",
                (bool) preg_match('/^kecamatan\s+/i', $nama) => preg_replace('/^kecamatan\s+/i', 'Camat ', $nama),
                default => $nama,
            },
        };
    }

    public static function daftarPptk($opdId, $unitKerjaId): \Illuminate\Support\Collection
    {
        return static::with('pegawai')->where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->where('jabatan', 'ppk')->get();
    }

    /** pegawai_id PPTK kalau OPD/UPT itu hanya punya SATU; selain itu null (harus dipilih). */
    public static function pptkTunggal($opdId, $unitKerjaId): ?int
    {
        $daftar = static::daftarPptk($opdId, $unitKerjaId);

        return $daftar->count() === 1 ? (int) $daftar->first()->pegawai_id : null;
    }

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'jabatan', 'pegawai_id', 'nama_jabatan', 'no_sk', 'tgl_sk', 'dibuat_oleh',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id')->withTrashed();
    }
}
