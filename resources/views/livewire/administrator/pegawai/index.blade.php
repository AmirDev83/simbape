<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Data Pegawai</h2>
            <p class="page-subtitle">Kelola master data pegawai (sinkron dari apisimak atau manual).</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="bukaTambah" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Pegawai
            </button>
        @endif
    </div>


    <div class="card-simbape">
        <div class="mb-5">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="form-input pl-10" placeholder="Cari nama/NIP/jabatan...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Pegawai</th>
                        <th>OPD / UPT</th>
                        <th>Jabatan</th>
                        <th class="text-center">Sumber</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pegawais as $index => $pegawai)
                        <tr>
                            <td class="text-center">{{ $pegawais->firstItem() + $index }}</td>
                            <td>
                                <div class="text-slate-800 font-medium">{{ $pegawai->nama }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $pegawai->nip }}</div>
                            </td>
                            <td class="text-slate-600 text-sm">
                                {{ $pegawai->nama_opd ?? '-' }}
                                @if($pegawai->nama_unit_kerja)
                                    <div class="text-xs text-slate-500">{{ $pegawai->nama_unit_kerja }}</div>
                                @endif
                            </td>
                            <td class="text-slate-600 text-sm">{{ $pegawai->jabatan ?: '-' }}</td>
                            <td class="text-center">
                                @if($pegawai->sumber_data === 'simpeg')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">apisimak</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-500/10 text-slate-500 border border-slate-500/20">Manual</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($pegawai->status_aktif)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $pegawai->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Hapus data pegawai ' + @js($pegawai->nama) + '?').then(ok => ok && $wire.call('delete', {{ $pegawai->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-500">Tidak ada data pegawai ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $pegawais->links() }}</div>
    </div>

    {{-- Modal Edit -- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari
         `@if($isModalOpen)`, pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Edit Data Pegawai</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Nama *</label>
                            <input type="text" wire:model="nama" class="form-input">
                            @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Jabatan</label>
                                <input type="text" wire:model="jabatan" class="form-input">
                                @error('jabatan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Jenis Kelamin</label>
                                <select wire:model="jenis_kelamin" class="form-input">
                                    <option value="">-</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500">NIP, OPD, dan Unit Kerja tidak bisa diubah dari sini — hapus lalu tambah ulang lewat NIP kalau perlu pindah unit.</p>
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
                    <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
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

    {{-- Modal Tambah -- `x-show`+Alpine `@entangle`, entangle KE PROPERTI
         BEDA (`isAddModalOpen`, bukan `isModalOpen`) dari modal Edit di
         atas -- 2 modal independen, walau server-side sama2 dimatikan lewat
         `closeModal()` (skrg gak dipanggil lagi dari sini, x-show lokal
         cukup, closeModal() PHP TETAP ada & tetap dipakai stlh store()). --}}
    <div x-data="{ show: @entangle('isAddModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Tambah Pegawai</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6">
                    <livewire:shared.pilih-pegawai-opd.index wire:key="pilih-pegawai-opd-{{ $tambahKeySeq }}" />
                </div>
            </div>
    </div>
</div>
