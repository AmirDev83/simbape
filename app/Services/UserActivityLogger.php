<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * Pencatat log_aktivitas (audit trail). Dipanggil manual di titik-titik aksi
 * penting (login/logout, CRUD Administrator, verifikasi transaksi) — bukan
 * observer otomatis, supaya deskripsi human-readable bisa disusun sesuai
 * konteks tiap aksi.
 */
class UserActivityLogger
{
    public static function log(
        string $aksi,
        ?string $modul = null,
        ?string $menu = null,
        ?string $keterangan = null,
        ?string $tipeModel = null,
        ?string $idModel = null,
        ?string $labelModel = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
    ): void {
        $user = Auth::user();
        $pegawai = $user?->pegawai;

        DB::table('log_aktivitas')->insert([
            'pengguna_id' => $user?->id,
            'nama_pengguna' => $pegawai?->nama ?? $user?->username,
            'nip_pengguna' => $pegawai?->nip,
            'opd_pengguna' => $pegawai?->opd?->nama,
            'unit_pengguna' => $pegawai?->unitKerja?->nama,
            'aksi' => $aksi,
            'modul' => $modul,
            'menu' => $menu,
            'tipe_model' => $tipeModel,
            'id_model' => $idModel,
            'label_model' => $labelModel,
            'keterangan' => $keterangan,
            'nilai_lama' => $nilaiLama ? json_encode($nilaiLama) : null,
            'nilai_baru' => $nilaiBaru ? json_encode($nilaiBaru) : null,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
