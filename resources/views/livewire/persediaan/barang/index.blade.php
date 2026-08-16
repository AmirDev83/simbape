<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Master Barang</h2>
            <p class="page-subtitle">Kelola data barang persediaan (kode, satuan, spesifikasi, harga acuan).</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="create" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Barang
            </button>
        @endif
    </div>


    <div class="card-simbape">
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="form-input pl-10" placeholder="Cari kode/nama barang...">
            </div>
            <select wire:model.live="filterJenisBarangId" class="form-input w-auto">
                <option value="">Semua Jenis Barang</option>
                @foreach($jenisBarangList as $jb)
                    <option value="{{ $jb->id }}">{{ $jb->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Jenis Barang</th>
                        <th class="text-center">Satuan</th>
                        <th class="text-right">Harga</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $index => $item)
                        <tr>
                            <td class="text-center">{{ $items->firstItem() + $index }}</td>
                            <td class="font-medium text-slate-800">{{ $item->kode }}</td>
                            <td class="text-slate-800">
                                {{ $item->nama }}
                                @if($item->spesifikasi)
                                    <div class="text-xs text-slate-500">{{ $item->spesifikasi }}</div>
                                @endif
                            </td>
                            <td class="text-slate-600">{{ $item->nama_jenis_barang }}</td>
                            <td class="text-center text-slate-600">{{ $item->satuan ?: '-' }}</td>
                            <td class="text-right text-slate-600">{{ $item->harga ? 'Rp' . number_format($item->harga, 0, ',', '.') : '-' }}</td>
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
                                        <button @click="confirmHapus('Hapus barang ini?').then(ok => ok && $wire.call('delete', {{ $item->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-500">Belum ada Data Barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </div>

    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $barang_id ? 'Edit' : 'Tambah' }} Barang</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Jenis Barang *</label>
                            <x-searchable-select
                                wire-model="jenis_barang_id"
                                :options="$jenisBarangList"
                                placeholder="Pilih Jenis Barang..."
                                :selected-label="$jenis_barang_id ? optional($jenisBarangList->firstWhere('id', $jenis_barang_id))->nama : null"
                                empty-text="Belum ada Jenis Barang." />
                            @error('jenis_barang_id') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Kode * <span class="text-xs text-slate-500 font-normal">(otomatis disarankan, boleh diubah)</span></label>
                            <input type="text" wire:model="kode" class="form-input" placeholder="contoh: ATK.0001">
                            @error('kode') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Nama Barang *</label>
                            <input type="text" wire:model="nama" class="form-input" placeholder="contoh: Kertas HVS A4">
                            @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Spesifikasi</label>
                            <input type="text" wire:model="spesifikasi" class="form-input" placeholder="contoh: 70gsm, isi 500 lembar">
                            @error('spesifikasi') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Satuan</label>
                                <input type="text" wire:model="satuan" class="form-input" placeholder="contoh: Rim">
                                @error('satuan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Harga Acuan</label>
                                <input type="number" step="0.01" min="0" wire:model="harga" class="form-input" placeholder="0">
                                @error('harga') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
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

