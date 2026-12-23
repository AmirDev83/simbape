<div>
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Pengumuman</h2>
            <p class="page-subtitle">Kelola pengumuman & regulasi yang ditampilkan kepada pengguna aplikasi.</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="create" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah
            </button>
        @endif
    </div>


    <div class="card-simbape">
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari judul...">
            </div>
            <select wire:model.live="filterKategori" class="form-input w-auto">
                <option value="">Semua Kategori</option>
                <option value="pengumuman">Pengumuman</option>
                <option value="regulasi">Regulasi</option>
            </select>
        </div>

        <div class="space-y-3">
            @forelse($items as $item)
                <div class="group border border-bg-elevated rounded-lg p-4 hover:border-slate-600 transition-all bg-bg-primary/30">
                    <div class="flex items-start justify-between gap-4">
                        @if($item->gambar)
                            <img src="{{ Storage::url($item->gambar) }}" alt="" class="w-20 h-20 rounded-lg object-cover shrink-0 border border-bg-elevated">
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-1">
                                @if($item->kategori === 'regulasi')
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">Regulasi</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-500 border border-blue-500/20">Pengumuman</span>
                                @endif
                                <h3 class="font-semibold text-slate-800 truncate">{{ $item->judul }}</h3>
                                @if($item->dipublikasikan)
                                    <span class="badge-success shrink-0">Dipublikasikan</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-500/10 text-slate-500 border border-slate-500/20">Draft</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 flex items-center gap-3">
                                <span>Oleh: {{ $item->nama_pegawai_pembuat ?? $item->username_pembuat ?? 'Sistem' }}</span>
                                <span>{{ \Carbon\Carbon::parse($item->created_at)->locale('id')->diffForHumans() }}</span>
                                @if($item->berkas)
                                    <span>{{ number_format($item->jumlah_unduhan) }}× diunduh</span>
                                @endif
                            </div>
                            @if($item->konten)
                                <p class="mt-2 text-sm text-slate-500 line-clamp-2">{{ strip_tags($item->konten) }}</p>
                            @endif
                            @if($item->berkas)
                                <a href="{{ route('pengumuman.unduh', $item->id) }}" target="_blank" class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors text-xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    Lampiran
                                </a>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button wire:click="togglePublish({{ $item->id }})" class="p-1.5 rounded {{ $item->dipublikasikan ? 'bg-amber-500/10 text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20' }} transition-colors" title="{{ $item->dipublikasikan ? 'Sembunyikan' : 'Publikasikan' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item->dipublikasikan ? 'M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21' : 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z' }}"></path></svg>
                            </button>
                            @if($this->izinkan('boleh_ubah'))
                                <button wire:click="edit({{ $item->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            @endif
                            @if($this->izinkan('boleh_hapus'))
                                <button @click="confirmHapus('Hapus {{ $item->kategori === 'regulasi' ? 'regulasi' : 'pengumuman' }} ini?').then(ok => ok && $wire.call('delete', {{ $item->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 border border-dashed border-bg-elevated rounded-lg">
                    <svg class="w-12 h-12 text-slate-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                    <p class="text-slate-500">Belum ada pengumuman. Klik tombol Tambah untuk membuat.</p>
                </div>
            @endforelse
        </div>
        <x-paginasi :paginator="$items" satuan="pengumuman" />
    </div>

    {{-- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari `@if($isModalOpen)`,
         pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $pengumuman_id ? 'Edit' : 'Tambah' }} {{ $kategori === 'regulasi' ? 'Regulasi' : 'Pengumuman' }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Kategori *</label>
                            <select wire:model="kategori" class="form-input">
                                <option value="pengumuman">Pengumuman</option>
                                <option value="regulasi">Regulasi</option>
                            </select>
                            @error('kategori') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Judul *</label>
                            <input type="text" wire:model="judul" class="form-input" placeholder="Judul pengumuman/regulasi">
                            @error('judul') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="form-label">Konten / Isi</label>
                            <textarea wire:model="konten" class="form-input min-h-[200px]" placeholder="Tulis isi pengumuman di sini..."></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Gambar (opsional, maks. 2MB)</label>
                                @if($gambar)
                                    <div class="relative w-full h-32 rounded-lg overflow-hidden border border-bg-elevated">
                                        <img src="{{ $gambar->temporaryUrl() }}" class="w-full h-full object-cover">
                                    </div>
                                @elseif($gambarLama)
                                    <div class="relative w-full h-32 rounded-lg overflow-hidden border border-bg-elevated">
                                        <img src="{{ Storage::url($gambarLama) }}" class="w-full h-full object-cover">
                                        <button type="button" wire:click="hapusGambarLama" class="absolute top-1.5 right-1.5 p-1 rounded-full bg-slate-900/60 text-white hover:bg-red-500/80 transition-colors" title="Hapus gambar">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                @else
                                    <div class="border-2 border-dashed border-bg-elevated rounded-lg p-4 text-center hover:border-slate-500 transition-colors">
                                        <input type="file" wire:model="gambar" class="hidden" id="gambar-upload" accept="image/*">
                                        <label for="gambar-upload" class="cursor-pointer block">
                                            <svg class="w-8 h-8 text-slate-500 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            <p class="text-xs text-slate-500">Klik untuk pilih gambar</p>
                                        </label>
                                    </div>
                                @endif
                                <div wire:loading wire:target="gambar" class="mt-1 text-xs text-primary">Mengupload...</div>
                                @error('gambar') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Lampiran Berkas (opsional, maks. 10MB)</label>
                                <div class="border-2 border-dashed border-bg-elevated rounded-lg p-4 text-center hover:border-slate-500 transition-colors h-32 flex flex-col items-center justify-center">
                                    <input type="file" wire:model="berkas" class="hidden" id="berkas-upload" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                    <label for="berkas-upload" class="cursor-pointer">
                                        <svg class="w-8 h-8 text-slate-500 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                        <p class="text-xs text-slate-500">Klik untuk pilih berkas</p>
                                    </label>
                                    @if($berkas)
                                        <p class="mt-1 text-xs text-emerald-400 truncate max-w-full px-2">✓ {{ $berkas->getClientOriginalName() }}</p>
                                    @elseif($berkasLama)
                                        <p class="mt-1 text-xs text-slate-500">Berkas lama tersimpan.
                                            <button type="button" wire:click="hapusBerkasLama" class="text-red-400 hover:underline">Hapus</button>
                                        </p>
                                    @endif
                                </div>
                                <div wire:loading wire:target="berkas" class="mt-1 text-xs text-primary">Mengupload...</div>
                                @error('berkas') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg border border-bg-elevated hover:bg-black/5 transition-colors">
                                <div class="relative flex items-center">
                                    <input type="checkbox" wire:model="dipublikasikan" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 transition-colors"></div>
                                    <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-slate-800">Publikasikan Sekarang</div>
                                    <div class="text-xs text-slate-500">Pengumuman akan langsung terlihat oleh pengguna.</div>
                                </div>
                            </label>
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store,gambar,berkas">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
