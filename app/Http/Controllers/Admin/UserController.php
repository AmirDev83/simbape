<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Organization;
use App\Models\WorkUnit;
use App\Models\Module;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['organization', 'workUnit'])
            ->latest();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                  ->orWhere('username', 'like', '%'.$request->search.'%')
                  ->orWhere('nip', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->org_id) {
            $query->where('org_id', $request->org_id);
        }

        if ($request->role) {
            $query->where('role', $request->role);
        }

        $users = $query->paginate(15)->withQueryString();
        $organizations = Organization::where('is_active', true)->orderBy('name')->get();
        $roles = ['admin', 'pptk', 'pengurus_barang', 'pengguna_anggaran', 'pejabat_penatausahaan'];

        return view('admin.users.index', compact('users', 'organizations', 'roles'));
    }

    public function create()
    {
        $organizations = Organization::where('is_active', true)->orderBy('name')->get();
        $workUnits     = WorkUnit::where('is_active', true)->orderBy('name')->get();
        $modules       = Module::where('is_active', true)->orderBy('order_num')->get();
        $menus         = Menu::where('is_active', true)->orderBy('order_num')->get();
        $roles         = $this->roleOptions();

        return view('admin.users.create', compact('organizations', 'workUnits', 'modules', 'menus', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nip'        => 'nullable|string|max:30|unique:users,nip',
            'username'   => 'required|string|max:50|unique:users,username',
            'name'       => 'required|string|max:100',
            'email'      => 'nullable|email|max:100|unique:users,email',
            'password'   => ['required', Password::min(8)],
            'org_id'     => 'nullable|exists:organizations,id',
            'work_unit_id' => 'nullable|exists:work_units,id',
            'role'       => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'nip'          => $request->nip,
                'username'     => $request->username,
                'name'         => $request->name,
                'email'        => $request->email,
                'password'     => Hash::make($request->password),
                'org_id'       => $request->org_id,
                'work_unit_id' => $request->work_unit_id,
                'role'         => $request->role,
                'is_super_admin' => $request->boolean('is_super_admin'),
                'is_active'    => $request->boolean('is_active', true),
            ]);

            // Simpan akses modul
            if (!$user->is_super_admin && $request->has('module_ids')) {
                foreach ($request->module_ids as $moduleId) {
                    DB::table('user_module_access')->insert([
                        'user_id'    => $user->id,
                        'module_id'  => $moduleId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Simpan akses menu
            if (!$user->is_super_admin && $request->has('menu_ids')) {
                foreach ($request->menu_ids as $menuId) {
                    DB::table('user_menu_access')->insert([
                        'user_id'    => $user->id,
                        'menu_id'    => $menuId,
                        'can_view'   => true,
                        'can_create' => in_array($menuId, $request->menu_create ?? []),
                        'can_edit'   => in_array($menuId, $request->menu_edit ?? []),
                        'can_delete' => in_array($menuId, $request->menu_delete ?? []),
                        'can_export' => in_array($menuId, $request->menu_export ?? []),
                        'can_verify' => in_array($menuId, $request->menu_verify ?? []),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('admin.users.index')->with('success', "Pengguna '{$user->name}' berhasil ditambahkan.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
        }
    }

    public function show(User $user)
    {
        $user->load(['organization', 'workUnit', 'moduleAccess.module', 'menuAccess.menu.module']);
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $organizations = Organization::where('is_active', true)->orderBy('name')->get();
        $workUnits     = WorkUnit::where('is_active', true)->orderBy('name')->get();
        $modules       = Module::where('is_active', true)->orderBy('order_num')->get();
        $menus         = Menu::where('is_active', true)->orderBy('order_num')->get();
        $roles         = $this->roleOptions();

        $userModuleIds = DB::table('user_module_access')->where('user_id', $user->id)->pluck('module_id')->toArray();
        $userMenuIds   = DB::table('user_menu_access')->where('user_id', $user->id)->pluck('menu_id')->toArray();

        return view('admin.users.edit', compact('user', 'organizations', 'workUnits', 'modules', 'menus', 'roles', 'userModuleIds', 'userMenuIds'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'nip'        => 'nullable|string|max:30|unique:users,nip,'.$user->id,
            'username'   => 'required|string|max:50|unique:users,username,'.$user->id,
            'name'       => 'required|string|max:100',
            'email'      => 'nullable|email|max:100|unique:users,email,'.$user->id,
            'org_id'     => 'nullable|exists:organizations,id',
            'work_unit_id' => 'nullable|exists:work_units,id',
            'role'       => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'nip'          => $request->nip,
                'username'     => $request->username,
                'name'         => $request->name,
                'email'        => $request->email,
                'org_id'       => $request->org_id,
                'work_unit_id' => $request->work_unit_id,
                'role'         => $request->role,
                'is_super_admin' => $request->boolean('is_super_admin'),
                'is_active'    => $request->boolean('is_active'),
            ];

            if ($request->filled('password')) {
                $request->validate(['password' => [Password::min(8)]]);
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            // Reset dan simpan ulang akses modul & menu
            DB::table('user_module_access')->where('user_id', $user->id)->delete();
            DB::table('user_menu_access')->where('user_id', $user->id)->delete();

            if (!$user->is_super_admin && $request->has('module_ids')) {
                foreach ($request->module_ids as $moduleId) {
                    DB::table('user_module_access')->insert([
                        'user_id'   => $user->id,
                        'module_id' => $moduleId,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            if (!$user->is_super_admin && $request->has('menu_ids')) {
                foreach ($request->menu_ids as $menuId) {
                    DB::table('user_menu_access')->insert([
                        'user_id'    => $user->id,
                        'menu_id'    => $menuId,
                        'can_view'   => true,
                        'can_create' => in_array($menuId, $request->menu_create ?? []),
                        'can_edit'   => in_array($menuId, $request->menu_edit ?? []),
                        'can_delete' => in_array($menuId, $request->menu_delete ?? []),
                        'can_export' => in_array($menuId, $request->menu_export ?? []),
                        'can_verify' => in_array($menuId, $request->menu_verify ?? []),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('admin.users.index')->with('success', "Data '{$user->name}' berhasil diperbarui.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal memperbarui: '.$e->getMessage());
        }
    }

    public function destroy(User $user)
    {
        if ($user->is_super_admin) {
            return back()->with('error', 'Super Admin tidak dapat dihapus.');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', "Pengguna '{$user->name}' berhasil dihapus.");
    }

    public function toggleStatus(User $user)
    {
        if ($user->is_super_admin) {
            return back()->with('error', 'Status Super Admin tidak dapat diubah.');
        }
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Pengguna berhasil {$status}.");
    }

    // API Helper: ambil unit kerja berdasarkan OPD (untuk dropdown dinamis)
    public function getWorkUnits(Request $request)
    {
        $units = WorkUnit::where('organization_id', $request->org_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
        return response()->json($units);
    }

    private function roleOptions(): array
    {
        return [
            'admin'                    => 'Administrator',
            'pptk'                     => 'PPTK (Pejabat Pelaksana Teknis Kegiatan)',
            'pengurus_barang'          => 'Pengurus Barang',
            'pengguna_anggaran'        => 'Pengguna Anggaran (Kepala OPD)',
            'pejabat_penatausahaan'    => 'Pejabat Penatausahaan Keuangan',
        ];
    }
}
