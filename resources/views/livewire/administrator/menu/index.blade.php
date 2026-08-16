<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Menu Sistem</h2>
            <p class="page-subtitle">Kelola menu dan hierarki navigasi aplikasi.</p>
        </div>
        <div class="flex flex-col md:flex-row items-center gap-3 w-full md:w-auto">
            <div class="relative w-full md:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="form-input pl-10 py-2.5 bg-white/80" placeholder="Cari menu...">
            </div>
            <select wire:model.live="filterModul" class="form-input py-2.5 w-full md:w-48 bg-white/80">
                @foreach($moduls as $modul)
                    <option value="{{ $modul->id }}">{{ $modul->nama }}</option>
                @endforeach
            </select>
            @if($this->izinkan('boleh_tambah'))
                <button wire:click="create" class="btn-primary flex items-center justify-center gap-2 w-full md:w-auto py-2.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Menu
                </button>
            @endif
        </div>
    </div>


    <div class="card-simbape">

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Modul</th>
                        <th>Nama Menu & Hierarki</th>
                        <th>Kode & Rute</th>
                        <th class="text-center">Ikon</th>
                        <th class="text-center">No. Urut</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menus as $index => $menu)
                        <tr>
                            <td class="text-center">{{ $menus->firstItem() + $index }}</td>
                            <td><span class="text-sm text-slate-600 font-medium">{{ $menu->nama_modul }}</span></td>
                            <td>
                                <div class="text-slate-800 flex items-center gap-2">
                                    @if($menu->nama_induk)
                                        <span class="text-slate-500">└─</span>
                                    @endif
                                    {{ $menu->nama }}
                                </div>
                                @if($menu->nama_induk)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Parent: {{ $menu->nama_induk }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="text-slate-600 text-xs font-mono bg-bg-primary px-2 py-0.5 rounded border border-bg-elevated inline-block mb-1">{{ $menu->kode }}</div>
                                <div class="text-slate-500 text-xs truncate max-w-[150px]" title="{{ $menu->nama_rute }}">
                                    {{ $menu->nama_rute ?: '-' }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if($menu->ikon)
                                    <div class="flex items-center justify-center text-slate-500" title="{{ $menu->ikon }}">
                                        @include('components.icon', ['name' => $menu->ikon, 'class' => 'w-5 h-5'])
                                    </div>
                                @else
                                    <span class="text-slate-600">-</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $menu->no_urut }}</td>
                            <td class="text-center">
                                @if($menu->status_aktif)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-2">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $menu->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Apakah Anda yakin ingin menghapus menu ini?').then(ok => ok && $wire.call('delete', {{ $menu->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-500">
                                Tidak ada data menu ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-4">
            {{ $menus->links() }}
        </div>
    </div>

    {{-- Modal Form -- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari
         `@if($isModalOpen)`, pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between shrink-0">
                    <h3 class="text-lg font-bold text-slate-800">{{ $menu_id ? 'Edit Menu' : 'Tambah Menu Baru' }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <form wire:submit="store" class="overflow-y-auto custom-scrollbar">
                    <div class="p-6 space-y-4">
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Modul *</label>
                                <select wire:model.live="modul_id" class="form-input">
                                    <option value="">-- Pilih Modul --</option>
                                    @foreach($moduls as $modul)
                                        <option value="{{ $modul->id }}">{{ $modul->nama }}</option>
                                    @endforeach
                                </select>
                                @error('modul_id') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="form-label">Menu Induk (Parent)</label>
                                <select wire:model="induk_id" class="form-input" {{ empty($modul_id) ? 'disabled' : '' }}>
                                    <option value="">-- Jadikan Menu Utama --</option>
                                    @foreach($parentMenus as $parent)
                                        <option value="{{ $parent->id }}">{{ $parent->nama }}</option>
                                    @endforeach
                                </select>
                                @error('induk_id') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Field Kode Menu telah disembunyikan dan di-generate otomatis saat mengetik Nama Menu -->

                        
                        <div>
                            <label class="form-label">Nama Menu *</label>
                            <input type="text" wire:model.live.debounce.500ms="nama" class="form-input" placeholder="contoh: Menu Sistem">
                            @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="form-label">Nama Rute (Route Name)</label>
                            <input type="text" wire:model="nama_rute" class="form-input" placeholder="contoh: admin.menu.index">
                            <span class="text-[11px] text-slate-500 mt-1 block">Kosongkan jika ini adalah menu grup (parent) yang bisa di-expand.</span>
                            @error('nama_rute') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <div>
                                <label class="form-label">Ikon</label>
                                <x-icon-picker wire-model="ikon" :selected="$ikon" />
                                @error('ikon') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">No. Urut *</label>
                                <input type="number" wire:model="no_urut" class="form-input" min="0">
                                @error('no_urut') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="form-label invisible">Status</label>
                                <label class="flex items-center gap-3 cursor-pointer px-3 py-2.5 rounded-lg border border-slate-300 bg-white/80 hover:bg-slate-50 transition-colors h-[42px]">
                                    <div class="relative flex items-center">
                                        <input type="checkbox" wire:model="status_aktif" class="sr-only peer">
                                        <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                        <div class="absolute left-1 top-[2px] w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5 shadow-sm"></div>
                                    </div>
                                    <div class="text-sm font-semibold text-slate-700">Aktif</div>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-bg-elevated flex items-center justify-end gap-3 bg-slate-50 shrink-0 rounded-b-xl">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
