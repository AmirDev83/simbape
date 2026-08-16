<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Pengaturan Aplikasi</h2>
            <p class="page-subtitle">Periode Stok Opname -- jendela waktu OPD/UPT boleh membuka proses Stok Opname, per tahun.</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="bukaTambah" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Periode
            </button>
        @endif
    </div>

    <div class="card-simbape">
        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftar as $p)
                        <tr>
                            <td class="text-slate-800 font-semibold">{{ $p->tahun }}</td>
                            <td class="text-slate-700 text-sm">{{ $p->tanggal_mulai->format('d/m/Y') }}</td>
                            <td class="text-slate-700 text-sm">{{ $p->tanggal_selesai->format('d/m/Y') }}</td>
                            <td class="text-center">
                                <span class="{{ $p->status === 'buka' ? 'badge-success' : 'badge-danger' }}">
                                    {{ $p->status === 'buka' ? 'Buka' : 'Tutup' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-2">
                                    <button wire:click="toggleStatus({{ $p->id }})" class="btn-ghost !py-1.5 !px-2.5 text-xs" title="{{ $p->status === 'buka' ? 'Tutup periode ini' : 'Buka periode ini' }}">
                                        {{ $p->status === 'buka' ? 'Tutup' : 'Buka' }}
                                    </button>
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $p->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Hapus Periode Stok Opname tahun ' + @js($p->tahun) + '?').then(ok => ok && $wire.call('delete', {{ $p->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">Belum ada Periode Stok Opname. Klik "Tambah Periode" utk mulai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($daftar->hasPages())
            <div class="mt-4">{{ $daftar->links() }}</div>
        @endif
    </div>

    <div wire:key="periode-modal-{{ $periodeId ?? 'baru' }}" x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-md my-auto animate-fade-in">
            <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">{{ $periodeId ? 'Ubah' : 'Tambah' }} Periode Stok Opname</h3>
                <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="store">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="form-label">Tahun *</label>
                        <input type="number" wire:model="tahun" class="form-input" placeholder="cth. 2026">
                        @error('tahun') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Tanggal Mulai *</label>
                        <input type="date" wire:model="tanggalMulai" class="form-input">
                        @error('tanggalMulai') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Tanggal Selesai *</label>
                        <input type="date" wire:model="tanggalSelesai" class="form-input">
                        @error('tanggalSelesai') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select wire:model="status" class="form-input">
                            <option value="buka">Buka</option>
                            <option value="tutup">Tutup</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-1">Override manual -- OPD/UPT cuma bisa "Buka Stok Opname" kalau status ini "Buka" DAN tanggal hari ini di dalam rentang di atas.</p>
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
