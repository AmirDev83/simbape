<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Modul Sistem</h2>
            <p class="page-subtitle">Kelola modul-modul yang tersedia dalam aplikasi.</p>
        </div>
        <div>
            @if($this->izinkan('boleh_tambah'))
                <button wire:click="create" class="btn-primary flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Modul
                </button>
            @endif
        </div>
    </div>


    <div class="card-simbape">
        <div class="mb-5 flex items-center justify-between">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="form-input pl-10" placeholder="Cari modul...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Kode</th>
                        <th>Nama Modul</th>
                        <th>Ikon</th>
                        <th class="text-center">Warna</th>
                        <th class="text-center">No. Urut</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($moduls as $index => $modul)
                        <tr>
                            <td class="text-center">{{ $moduls->firstItem() + $index }}</td>
                            <td class="font-medium text-slate-800">{{ $modul->kode }}</td>
                            <td>
                                <div class="text-slate-800">{{ $modul->nama }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ Str::limit($modul->deskripsi, 50) }}</div>
                            </td>
                            <td>
                                @if($modul->ikon)
                                    <div class="flex items-center gap-2 text-slate-500">
                                        <div class="w-5 h-5">
                                            @include('components.icon', ['name' => $modul->ikon, 'class' => 'w-5 h-5'])
                                        </div>
                                        <span class="text-xs">{{ $modul->ikon }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-500 text-xs italic">Tidak ada</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($modul->warna)
                                    <span class="inline-block w-5 h-5 rounded-full border border-bg-elevated align-middle" style="background:{{ $modul->warna }}" title="{{ $modul->warna }}"></span>
                                @else
                                    <span class="text-slate-500 text-xs italic">Default</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $modul->no_urut }}</td>
                            <td class="text-center">
                                @if($modul->status_aktif)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-2">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $modul->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Apakah Anda yakin ingin menghapus modul ini?').then(ok => ok && $wire.call('delete', {{ $modul->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-500">
                                Tidak ada data modul ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-4">
            {{ $moduls->links() }}
        </div>
    </div>

    {{-- Modal Form -- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari
         `@if($isModalOpen)`, pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $modul_id ? 'Edit Modul' : 'Tambah Modul Baru' }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <!-- Field Kode Modul telah disembunyikan dan di-generate otomatis -->

                        <div>
                            <label class="form-label">Nama Modul *</label>
                            <input type="text" wire:model="nama" class="form-input" placeholder="contoh: Administrator">
                            @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="form-label">Deskripsi</label>
                            <textarea wire:model="deskripsi" class="form-input min-h-[80px]" placeholder="Penjelasan singkat modul ini..."></textarea>
                            @error('deskripsi') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Ikon</label>
                                <x-icon-picker wire-model="ikon" :selected="$ikon" />
                                @error('ikon') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="form-label">Warna</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model="warna" class="w-11 h-[42px] rounded-lg border border-bg-elevated cursor-pointer shrink-0">
                                    <input type="text" wire:model="warna" class="form-input font-mono text-sm" placeholder="#64748b" maxlength="7">
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Dipakai sbg warna kartu di Pemilihan Modul.</p>
                                @error('warna') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="form-label">No. Urut *</label>
                            <input type="number" wire:model="no_urut" class="form-input" min="0">
                            @error('no_urut') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg border border-bg-elevated hover:bg-black/5 transition-colors">
                                <div class="relative flex items-center">
                                    <input type="checkbox" wire:model="status_aktif" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                    <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-slate-800">Status Aktif</div>
                                    <div class="text-xs text-slate-500">Modul akan ditampilkan di halaman pemilihan modul jika diaktifkan.</div>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-bg-elevated flex items-center justify-end gap-3 bg-slate-50 rounded-b-xl">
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
