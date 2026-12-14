<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Daftar Pengguna</h2>
            <p class="page-subtitle">Kelola akun pengguna, peran, dan status akses aplikasi.</p>
        </div>
        <div>
            @if($this->izinkan('boleh_tambah'))
                <button wire:click="create" class="btn-primary flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                    Tambah Pengguna
                </button>
            @endif
        </div>
    </div>


    <div class="card-simbape">
        <div class="mb-5">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari pengguna...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Pengguna</th>
                        <th class="text-center">Peran</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($penggunas as $index => $pengguna)
                        <tr>
                            <td class="text-center">{{ $penggunas->firstItem() + $index }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-primary/20 flex items-center justify-center text-primary font-semibold text-sm shrink-0">
                                        {{ strtoupper(substr($pengguna->username, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="text-slate-800 font-medium">{{ $pengguna->nama_pegawai ?? $pengguna->username }}</div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $pengguna->username }}{{ $pengguna->nip_pegawai ? ' · '.$pengguna->nip_pegawai : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($pengguna->tipe_scope === 'bypass_total')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-500/10 text-violet-400 border border-violet-500/20">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                        {{ $pengguna->nama_level }}
                                    </span>
                                @elseif($pengguna->tipe_scope === 'bypass_scope')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">{{ $pengguna->nama_level }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-500/10 text-slate-500 border border-slate-500/20">{{ $pengguna->nama_level ?? '-' }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button wire:click="toggleStatus({{ $pengguna->id }})" class="relative inline-flex items-center cursor-pointer group" title="{{ $pengguna->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    <div class="w-10 h-5 rounded-full transition-colors {{ $pengguna->status_aktif ? 'bg-emerald-500' : 'bg-slate-300' }}"></div>
                                    <div class="absolute left-1 top-1 w-3 h-3 bg-white rounded-full transition-transform {{ $pengguna->status_aktif ? 'translate-x-5' : 'translate-x-0' }}"></div>
                                </button>
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $pengguna->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <button wire:click="confirmReset({{ $pengguna->id }}, '{{ $pengguna->username }}')" class="p-1.5 rounded bg-amber-500/10 text-amber-400 hover:bg-amber-500/20 transition-colors" title="Reset Password">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus') && auth()->id() != $pengguna->id)
                                    <button @click="confirmHapus('Hapus pengguna ' + @js($pengguna->username) + '?').then(ok => ok && $wire.call('delete', {{ $pengguna->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">Tidak ada data pengguna ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $penggunas->links() }}</div>
    </div>

    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $pengguna_id ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Pegawai</label>
                            @if($pegawai_id)
                                <div class="flex items-center justify-between p-3 rounded-lg border border-bg-elevated bg-slate-50">
                                    <div>
                                        <div class="text-sm font-medium text-slate-800">{{ $pegawaiNamaTerpilih }}</div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $pegawaiNipTerpilih }}</div>
                                    </div>
                                    <button type="button" wire:click="$set('pegawai_id', null)" class="text-xs text-primary hover:underline">Ganti</button>
                                </div>
                            @else
                                <livewire:shared.pilih-pegawai-opd.index wire:key="pilih-pegawai-opd-{{ $pengguna_id ?? 'baru' }}" />
                            @endif
                            <p class="text-xs text-slate-500 mt-1">Opsional — pilih OPD/UPT dulu utk dapat NIP-nya. Kalau tidak dihubungkan ke Pegawai, akun cuma tampilkan username.</p>
                            @error('pegawai_id') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Username *</label>
                            <input type="text" wire:model="username" class="form-input font-mono" placeholder="contoh: johndoe">
                            @if(! $pengguna_id) <p class="text-xs text-slate-500 mt-1">Default: NIP pegawai terpilih (bisa diubah).</p> @endif
                            @error('username') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">{{ $pengguna_id ? 'Password Baru' : 'Password *' }}</label>
                                <x-password-input wire-model="password" placeholder="{{ $pengguna_id ? 'Kosongkan jika tidak diubah' : 'Min. 8 karakter' }}" />
                                @if(! $pengguna_id) <p class="text-xs text-slate-500 mt-1">Default: NIP pegawai terpilih. Pengguna wajib ganti saat login pertama.</p> @endif
                                @error('password') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Konfirmasi Password</label>
                                <x-password-input wire-model="password_confirmation" placeholder="Ulangi password" />
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Level *</label>
                            @if(auth()->user()->isSuperAdmin())
                                <select wire:model="level_id" class="form-input">
                                    @foreach($levels as $lvl)
                                        <option value="{{ $lvl->id }}">{{ $lvl->nama }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-500 mt-1">Level menentukan cakupan data DAN menu/fitur yang bisa diakses sekaligus.</p>
                            @else
                                <div class="form-input bg-slate-50 text-slate-600">{{ $levels->firstWhere('id', $level_id)?->nama ?? 'Operator' }}</div>
                                <p class="text-xs text-slate-500 mt-1">Level tidak dapat dipilih — akun baru otomatis berlevel Operator pada OPD/UPT Anda.</p>
                            @endif
                            @error('level_id') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <div class="relative flex items-center">
                                    <input type="checkbox" wire:model="status_aktif" class="sr-only peer">
                                    <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                    <div class="absolute left-0.5 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></div>
                                </div>
                                <span class="text-sm text-slate-600">Status Aktif</span>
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

    <div x-data="{ show: @entangle('isResetModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-md animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">Reset Password</h3>
                        <p class="text-sm text-slate-500">Pengguna: <span class="font-mono text-slate-800">{{ $resetPenggunaName }}</span></p>
                    </div>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="resetPassword">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Password Baru *</label>
                            <x-password-input wire-model="newPassword" placeholder="Min. 8 karakter" />
                            @error('newPassword') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Konfirmasi Password Baru *</label>
                            <x-password-input wire-model="newPasswordConfirmation" placeholder="Ulangi password baru" />
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-bg-elevated flex items-center justify-end gap-3 bg-slate-50 rounded-b-xl">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="resetPassword">
                            <x-spinner target="resetPassword" />
                            <span wire:loading.remove wire:target="resetPassword">Reset Password</span>
                            <span wire:loading wire:target="resetPassword">Mereset...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
