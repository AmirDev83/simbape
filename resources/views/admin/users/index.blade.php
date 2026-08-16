@extends('layouts.app')
@section('title', 'Manajemen Pengguna')

@section('header')
<div class="flex items-center justify-between flex-wrap gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Manajemen Pengguna</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola akun dan hak akses seluruh pengguna sistem</p>
    </div>
    <a href="{{ route('admin.users.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-slate-800 text-sm font-semibold shadow-lg transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Tambah Pengguna
    </a>
</div>
@endsection

@section('content')
{{-- Filter Bar --}}
<form method="GET" class="card-simbape p-4 mb-6 flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[200px]">
        <label class="block text-xs text-slate-500 mb-1">Cari</label>
        <input name="search" value="{{ request('search') }}" type="text"
               placeholder="Nama, username, NIP..."
               class="w-full bg-bg-primary border border-[#334155] rounded-lg px-3 py-2 text-sm text-slate-800 placeholder-slate-500 focus:outline-none focus:border-indigo-500">
    </div>
    <div class="min-w-[180px]">
        <label class="block text-xs text-slate-500 mb-1">OPD</label>
        <select name="org_id" class="w-full bg-bg-primary border border-[#334155] rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-indigo-500">
            <option value="">Semua OPD</option>
            @foreach($organizations as $org)
                <option value="{{ $org->id }}" {{ request('org_id') == $org->id ? 'selected' : '' }}>{{ $org->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-[180px]">
        <label class="block text-xs text-slate-500 mb-1">Role</label>
        <select name="role" class="w-full bg-bg-primary border border-[#334155] rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-indigo-500">
            <option value="">Semua Role</option>
            @foreach($roles as $val => $label)
                <option value="{{ $val }}" {{ request('role') == $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-2 bg-slate-700 hover:bg-slate-300 text-slate-800 text-sm rounded-lg transition-colors">
        Filter
    </button>
    @if(request()->hasAny(['search','org_id','role']))
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 text-slate-500 hover:text-slate-800 text-sm transition-colors">Reset</a>
    @endif
</form>

{{-- Tabel --}}
<div class="card-simbape overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-[#334155] text-xs text-slate-500 uppercase tracking-wider">
                    <th class="text-left px-4 py-3">#</th>
                    <th class="text-left px-4 py-3">Pengguna</th>
                    <th class="text-left px-4 py-3 hidden md:table-cell">OPD / Unit</th>
                    <th class="text-left px-4 py-3 hidden lg:table-cell">Role</th>
                    <th class="text-center px-4 py-3">Status</th>
                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e293b]">
                @forelse($users as $user)
                <tr class="hover:bg-bg-elevated/50 transition-colors group">
                    <td class="px-4 py-3 text-slate-500">{{ $users->firstItem() + $loop->index }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-indigo-500 flex items-center justify-center text-sm font-bold text-slate-800 shrink-0">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                            <div>
                                <div class="font-semibold text-slate-800 flex items-center gap-2">
                                    {{ $user->name }}
                                    @if($user->is_super_admin)
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-orange-500/20 text-orange-400 border border-orange-500/30">SUPER ADMIN</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500">{{ $user->username }} {{ $user->nip ? '· '.$user->nip : '' }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <div class="text-slate-800 text-sm">{{ $user->organization->name ?? '-' }}</div>
                        @if($user->workUnit)
                            <div class="text-xs text-slate-500">{{ $user->workUnit->name }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <span class="inline-block px-2 py-1 rounded-md text-xs font-medium bg-slate-700 text-slate-600">
                            {{ Str::title(str_replace('_', ' ', $user->role)) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($user->is_active)
                            <span class="inline-flex items-center gap-1 text-xs text-emerald-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span> Nonaktif
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ route('admin.users.edit', $user) }}" 
                               class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-indigo-500/20 transition-colors" title="Edit">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>

                            @if(!$user->is_super_admin)
                            <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit"
                                    class="p-1.5 rounded-lg transition-colors {{ $user->is_active ? 'text-amber-400 hover:bg-amber-500/20' : 'text-emerald-400 hover:bg-emerald-500/20' }}"
                                    title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    @if($user->is_active)
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </button>
                            </form>

                            <button type="button"
                                onclick="confirmDelete('{{ route('admin.users.destroy', $user) }}', '{{ $user->name }}')"
                                class="p-1.5 rounded-lg text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-16 text-center text-slate-500">
                        <svg class="w-12 h-12 mx-auto mb-3 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Tidak ada data pengguna
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
    <div class="px-4 py-3 border-t border-[#334155]">
        {{ $users->links() }}
    </div>
    @endif
</div>

{{-- Hidden Delete Form --}}
<form id="delete-form" method="POST" class="hidden">
    @csrf @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
function confirmDelete(url, name) {
    window.Swal.fire({
        title: 'Hapus Pengguna?',
        html: `Akun <strong>${name}</strong> akan dihapus secara permanen beserta seluruh hak aksesnya.`,
        icon: 'warning',
        background: '#1e293b',
        color: '#f8fafc',
        iconColor: '#ef4444',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#475569',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.getElementById('delete-form');
            form.action = url;
            form.submit();
        }
    });
}
</script>
@endpush
