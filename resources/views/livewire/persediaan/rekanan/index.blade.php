<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Data Rekanan</h2>
            <p class="page-subtitle">Master perusahaan/rekanan (CV/PT/UD) — dipakai di form Pengadaan.</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="create" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Rekanan
            </button>
        @endif
    </div>


    <div class="card-simbape">
        <div class="mb-5">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari nama perusahaan/NPWP/direktur...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-16 text-center">Kode</th>
                        <th>Perusahaan</th>
                        <th>NPWP</th>
                        <th>Kontak</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-center font-mono text-slate-600">{{ 10000 + $item->id }}</td>
                            <td>
                                <div class="text-slate-800 font-medium">{{ $item->nama_perusahaan }}</div>
                                @if($item->nama_direktur)
                                    <div class="text-xs text-slate-500">Direktur: {{ $item->nama_direktur }}</div>
                                @endif
                            </td>
                            <td class="text-slate-600 font-mono text-sm">{{ $item->npwp }}</td>
                            <td>
                                <div class="text-sm text-slate-600">{{ $item->no_telp_fax ?: '-' }}</div>
                                <div class="text-xs text-slate-500 truncate max-w-xs" title="{{ $item->alamat }}">{{ $item->kabupaten_kota ?: ($item->alamat ?: '-') }}</div>
                            </td>
                            <td class="text-center">
                                @if($item->status_aktif)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-2">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $item->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Hapus rekanan ini?').then(ok => ok && $wire.call('delete', {{ $item->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-500">Belum ada data rekanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-paginasi :paginator="$items" satuan="rekanan" />
    </div>

    {{-- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari `@if($isModalOpen)`,
         pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $rekanan_id ? 'Edit' : 'Tambah' }} Rekanan</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">NPWP *</label>
                            <input type="text" wire:model="npwp" class="form-input" placeholder="contoh: 01.234.567.8-901.000">
                            @error('npwp') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Nama Perusahaan *</label>
                            <input type="text" wire:model="nama_perusahaan" class="form-input" placeholder="contoh: CV. Maju Jaya">
                            @error('nama_perusahaan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Nama Direktur</label>
                            <input type="text" wire:model="nama_direktur" class="form-input">
                            @error('nama_direktur') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Kabupaten/Kota</label>
                                <input type="text" wire:model="kabupaten_kota" class="form-input">
                                @error('kabupaten_kota') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">No. Telp/Fax</label>
                                <input type="text" wire:model="no_telp_fax" class="form-input">
                                @error('no_telp_fax') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Alamat</label>
                            <textarea wire:model="alamat" class="form-input min-h-[80px]"></textarea>
                            @error('alamat') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg border border-bg-elevated hover:bg-black/5 transition-colors">
                                <div class="relative flex items-center">
                                    <input type="checkbox" wire:model="status_aktif" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                    <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                                </div>
                                <div class="text-sm font-medium text-slate-800">Status Aktif</div>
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
