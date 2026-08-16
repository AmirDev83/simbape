@extends('layouts.app')
@section('title', 'Tambah Pengguna')

@section('header')
<div class="flex items-center gap-4">
    <a href="{{ route('admin.users.index') }}" class="text-slate-500 hover:text-slate-800 transition-colors">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
    </a>
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Tambah Pengguna Baru</h1>
        <p class="text-sm text-slate-500 mt-1">Isi formulir di bawah dan atur hak akses modul/menu</p>
    </div>
</div>
@endsection

@section('content')
<form action="{{ route('admin.users.store') }}" method="POST" x-data="userForm()" class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    @csrf

    {{-- Kolom Kiri: Informasi Dasar --}}
    <div class="xl:col-span-2 space-y-6">

        {{-- Info Akun --}}
        <div class="card-simbape p-6">
            <h2 class="text-base font-semibold text-slate-800 mb-5 pb-3 border-b border-[#334155]">Informasi Akun</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">NIP <span class="text-slate-500 text-xs">(opsional)</span></label>
                    <input name="nip" value="{{ old('nip') }}" type="text" maxlength="30"
                           class="input-field @error('nip') border-red-500 @enderror" placeholder="e.g. 197801012006041001">
                    @error('nip')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">Username <span class="text-red-400">*</span></label>
                    <input name="username" value="{{ old('username') }}" type="text" maxlength="50" required
                           class="input-field @error('username') border-red-500 @enderror" placeholder="e.g. budi.santoso">
                    @error('username')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm text-slate-600 mb-1.5">Nama Lengkap <span class="text-red-400">*</span></label>
                    <input name="name" value="{{ old('name') }}" type="text" maxlength="100" required
                           class="input-field @error('name') border-red-500 @enderror" placeholder="Nama sesuai SK">
                    @error('name')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">Email <span class="text-slate-500 text-xs">(opsional)</span></label>
                    <input name="email" value="{{ old('email') }}" type="email" maxlength="100"
                           class="input-field @error('email') border-red-500 @enderror" placeholder="email@example.com">
                    @error('email')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">Password <span class="text-red-400">*</span></label>
                    <input name="password" type="password" required minlength="8"
                           class="input-field @error('password') border-red-500 @enderror" placeholder="Min. 8 karakter">
                    @error('password')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

            </div>
        </div>

        {{-- Info Jabatan --}}
        <div class="card-simbape p-6">
            <h2 class="text-base font-semibold text-slate-800 mb-5 pb-3 border-b border-[#334155]">Jabatan & OPD</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">OPD</label>
                    <select name="org_id" id="org_id" @change="fetchWorkUnits($event.target.value)"
                            class="input-field @error('org_id') border-red-500 @enderror">
                        <option value="">-- Pilih OPD --</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}" {{ old('org_id') == $org->id ? 'selected' : '' }}>{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">Unit Kerja</label>
                    <select name="work_unit_id" id="work_unit_id" class="input-field">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($workUnits as $unit)
                            <option value="{{ $unit->id }}" {{ old('work_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm text-slate-600 mb-1.5">Role <span class="text-red-400">*</span></label>
                    <select name="role" required class="input-field @error('role') border-red-500 @enderror">
                        <option value="">-- Pilih Role --</option>
                        @foreach($roles as $val => $label)
                            <option value="{{ $val }}" {{ old('role') == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <label class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border border-[#334155] hover:border-orange-500/50 transition-colors w-full">
                        <input type="checkbox" name="is_super_admin" value="1" {{ old('is_super_admin') ? 'checked' : '' }}
                               @change="isSuperAdmin = $event.target.checked"
                               class="w-4 h-4 rounded accent-orange-500">
                        <div>
                            <div class="text-sm font-medium text-slate-800">Super Admin</div>
                            <div class="text-xs text-slate-500">Akses penuh tanpa batasan</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border border-[#334155] hover:border-emerald-500/50 transition-colors w-full">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}
                               class="w-4 h-4 rounded accent-emerald-500">
                        <div>
                            <div class="text-sm font-medium text-slate-800">Aktif</div>
                            <div class="text-xs text-slate-500">Bisa login ke sistem</div>
                        </div>
                    </label>
                </div>

            </div>
        </div>

        {{-- Akses Modul & Menu --}}
        <div class="card-simbape p-6" x-show="!isSuperAdmin">
            <h2 class="text-base font-semibold text-slate-800 mb-1 pb-3 border-b border-[#334155] flex items-center justify-between">
                Hak Akses Modul & Menu
                <span class="text-xs text-slate-500 font-normal">Centang modul untuk memberikan akses</span>
            </h2>

            <div class="mt-4 space-y-3">
                @foreach($modules as $mod)
                @php
                    $modMenus = $menus->where('module_id', $mod->id);
                @endphp
                <div x-data="{ open: false }" class="border border-[#334155] rounded-xl overflow-hidden">
                    <div class="flex items-center gap-3 p-3 cursor-pointer hover:bg-bg-elevated"
                         @click="open = !open">
                        <input type="checkbox" name="module_ids[]" value="{{ $mod->id }}"
                               id="mod_{{ $mod->id }}"
                               {{ in_array($mod->id, old('module_ids', [])) ? 'checked' : '' }}
                               class="w-4 h-4 rounded accent-indigo-500"
                               @click.stop>
                        <label for="mod_{{ $mod->id }}" class="text-sm font-semibold text-slate-800 flex-1 cursor-pointer">
                            {{ $mod->name }}
                        </label>
                        <span class="text-xs text-slate-500">{{ $modMenus->count() }} menu</span>
                        <svg class="w-4 h-4 text-slate-500 transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>

                    <div x-show="open" x-collapse class="bg-bg-primary border-t border-[#334155]">
                        @forelse($modMenus as $menu)
                        <div class="flex items-center gap-3 px-4 py-2.5 hover:bg-bg-elevated">
                            <input type="checkbox" name="menu_ids[]" value="{{ $menu->id }}"
                                   id="menu_{{ $menu->id }}"
                                   {{ in_array($menu->id, old('menu_ids', [])) ? 'checked' : '' }}
                                   class="w-3.5 h-3.5 rounded accent-indigo-400">
                            <label for="menu_{{ $menu->id }}" class="text-sm text-slate-600 flex-1 cursor-pointer">
                                {{ $menu->name }}
                            </label>
                        </div>
                        @empty
                        <p class="text-xs text-slate-500 px-4 py-3">Tidak ada menu dalam modul ini</p>
                        @endforelse
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    {{-- Kolom Kanan: Ringkasan & Submit --}}
    <div class="space-y-4">
        <div class="card-simbape p-5 sticky top-4">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Simpan Pengguna</h3>
            <p class="text-xs text-slate-500 mb-5 leading-relaxed">
                Pastikan data yang diisi sudah benar. Password minimal 8 karakter. Username harus unik di seluruh sistem.
            </p>
            <button type="submit"
                    class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-slate-800 font-semibold shadow-lg transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan Pengguna
            </button>
            <a href="{{ route('admin.users.index') }}"
               class="mt-3 w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-[#334155] text-slate-500 hover:text-slate-800 hover:border-[#475569] text-sm font-medium transition-colors">
                Batal
            </a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function userForm() {
    return {
        isSuperAdmin: {{ old('is_super_admin') ? 'true' : 'false' }},
        fetchWorkUnits(orgId) {
            if (!orgId) return;
            fetch(`/admin/users/work-units?org_id=${orgId}`)
                .then(r => r.json())
                .then(units => {
                    const sel = document.getElementById('work_unit_id');
                    sel.innerHTML = '<option value="">-- Pilih Unit Kerja --</option>';
                    units.forEach(u => {
                        sel.innerHTML += `<option value="${u.id}">${u.name}</option>`;
                    });
                });
        }
    }
}
</script>
<style>
.input-field {
    @apply w-full bg-bg-primary border border-[#334155] rounded-lg px-3 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-indigo-500 transition-colors;
}
</style>
@endpush
