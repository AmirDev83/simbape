<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Modul;

class ModuleController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $allModules = Modul::where('status_aktif', true)->orderBy('no_urut')->get();
        
        if ($user->isSuperAdmin()) {
            $accessibleIds = $allModules->pluck('id')->toArray();
        } else {
            $accessibleIds = DB::table('level_modul')
                ->where('level_id', $user->level_id)
                ->pluck('modul_id')
                ->toArray();
        }

        // Kalau cuma punya 1 modul, langsung otomatis masuk (skip selector)
        if (count($accessibleIds) === 1 && !request()->has('force')) {
            $onlyMod = $allModules->where('id', $accessibleIds[0])->first();
            return $this->selectModule($onlyMod->kode);
        }

        $modules = $allModules->map(function ($mod) use ($accessibleIds) {
            $mod->has_access = in_array($mod->id, $accessibleIds);
            $mod->menu_count = DB::table('menu')->where('modul_id', $mod->id)->count();
            return $mod;
        });

        return view('modules.selector', compact('modules'));
    }

    public function select(Request $request, $code)
    {
        return $this->selectModule($code);
    }

    private function selectModule($code)
    {
        $module = Modul::where('kode', $code)->firstOrFail();
        
        $user = Auth::user();
        
        // Verifikasi akses
        if (!$user->isSuperAdmin()) {
            $hasAccess = DB::table('level_modul')
                ->where('level_id', $user->level_id)
                ->where('modul_id', $module->id)
                ->exists();
                
            if (!$hasAccess) {
                return redirect()->route('modules.index')
                    ->with('error', 'Anda tidak memiliki akses ke modul tersebut.');
            }
        }

        // Simpan ke session
        session()->put('active_module', $module);

        // Persediaan sekarang py Beranda beneran (2026-08-15, bukan lagi
        // placeholder generik `dashboard`) -- modul lain (msh cuma
        // Administrator) tetap ke placeholder sampai py Beranda sendiri.
        $tujuan = $module->kode === 'persediaan' ? 'persediaan.home.index' : 'dashboard';
        if ($user->isPptk() && $module->kode === 'persediaan') {
            $tujuan = 'persediaan.rencana-anggaran.index'; // satu-satunya menu PPTK
        }

        return redirect()->route($tujuan)->with('success', 'Berhasil masuk ke Modul ' . $module->nama);
    }
}
