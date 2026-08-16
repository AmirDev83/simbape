<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang akses per-menu di level route (FSD §8 backlog #14). Mencocokkan
 * nama route yang sedang diakses ke tbl_menu.nama_rute, lalu cek
 * tbl_level_menu.boleh_lihat milik LEVEL pengguna yang login (bukan
 * per-orang lagi sejak perombakan 2026-08-08 -- lihat App\Models\Level).
 *
 * Route yang TIDAK terdaftar sebagai menu (nama_rute tidak match) dibiarkan
 * lewat -- middleware ini cuma menggerbang halaman yang memang didata sebagai
 * menu, bukan seluruh route aplikasi.
 */
class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if (! $routeName) {
            return $next($request);
        }

        $menu = DB::table('menu')->where('nama_rute', $routeName)->first();

        if (! $menu) {
            return $next($request);
        }

        $izin = DB::table('level_menu')
            ->where('level_id', $user->level_id)
            ->where('menu_id', $menu->id)
            ->first();

        if (! $izin || ! $izin->boleh_lihat) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
