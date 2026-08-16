<div>
    <div class="mb-6">
        <h2 class="page-title">Struktur Anggaran</h2>
        <p class="page-subtitle">Urusan → Bidang Urusan (klasifikasi nasional baku) → Program → Kegiatan → Sub Kegiatan (per OPD) — tampilan pohon (tree).</p>
    </div>

    <div class="card-simbape mb-6">
        <label class="form-label">OPD <span class="font-normal text-slate-500">(wajib dipilih utk kelola Program/Kegiatan/Sub Kegiatan)</span></label>
        @if($uptBlocked)
            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20 text-sm text-amber-700">
                Anda tidak memiliki akses ke Program/Kegiatan/Sub Kegiatan (kewenangan tingkat OPD, bukan UPT). Urusan &amp; Bidang Urusan tetap bisa dilihat di bawah.
            </div>
        @elseif(! $istimewa)
            <div class="p-3 rounded-lg bg-slate-50 border border-bg-elevated text-sm text-slate-700">{{ $opdTerpilih->nama ?? '-' }}</div>
        @else
            <x-searchable-select
                wire-model="opdId"
                :options="$opds"
                placeholder="Pilih OPD"
                :selected-label="$opdTerpilih?->nama"
                empty-text="Belum ada data OPD." />
        @endif
    </div>

    @php $opdSiap = ! $uptBlocked && $opdId; @endphp
    <div x-data="{ expanded: {}, search: @entangle('search').live }" class="card-simbape">
            <div class="mb-5 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input x-model="search" type="text" class="form-input pl-10" placeholder="Cari di semua level...">
                </div>
                @if($this->izinkan('boleh_tambah'))
                    <button wire:click="bukaTambah(1)" class="btn-primary flex items-center gap-2 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Urusan
                    </button>
                @endif
            </div>

            @php
                $expandKeysJson = json_encode(array_fill_keys($expandKeys, true));
            @endphp
            <div x-init="if (@js(count($expandKeys))) { expanded = { ...expanded, ...{{ $expandKeysJson }} } }"></div>

            <div class="rounded-lg border border-bg-elevated divide-y divide-bg-elevated">
                @forelse($urusanList as $urusan)
                    @php $bidangList = $bidangUrusanByUrusan->get($urusan->id, collect()); @endphp
                    <div>
                        {{-- Level 1: Urusan --}}
                        <div class="flex items-center gap-2 py-2.5 px-3 hover:bg-black/5 transition-colors">
                            <button type="button" @click="expanded['urusan-{{ $urusan->id }}'] = !expanded['urusan-{{ $urusan->id }}']" class="p-1 rounded hover:bg-black/10 shrink-0" title="Buka/tutup">
                                <svg class="w-4 h-4 text-slate-500 transition-transform" :class="expanded['urusan-{{ $urusan->id }}'] ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <span class="font-mono text-xs font-semibold text-slate-800 shrink-0">{{ $urusan->kode }}</span>
                            <span class="text-sm font-semibold text-slate-800 flex-1">{{ $urusan->nama }}</span>
                            @if(! $urusan->status_aktif)<span class="badge-danger shrink-0">Nonaktif</span>@endif
                            <div class="flex items-center gap-1 shrink-0">
                                @if($urusan->status_aktif && $this->izinkan('boleh_tambah'))
                                    <button wire:click="bukaTambah(2, {{ $urusan->id }})" class="p-1.5 rounded bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500/20 transition-colors" title="Tambah Bidang Urusan">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    </button>
                                @endif
                                @if($this->izinkan('boleh_ubah'))
                                    <button wire:click="edit(1, {{ $urusan->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    </button>
                                @endif
                                @if($this->izinkan('boleh_hapus'))
                                    <button @click="confirmHapus('Hapus ' + @js($urusan->kode) + ' - ' + @js($urusan->nama) + '?').then(ok => ok && $wire.call('delete', 1, {{ $urusan->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Level 2: Bidang Urusan --}}
                        <div x-show="expanded['urusan-{{ $urusan->id }}'] || search.length > 0" x-cloak class="pl-7 divide-y divide-bg-elevated border-t border-bg-elevated">
                            @forelse($bidangList as $bidang)
                                @php $programList = $programByBidang->get($bidang->id, collect()); @endphp
                                <div>
                                    <div class="flex items-center gap-2 py-2 px-3 hover:bg-black/5 transition-colors">
                                        <button type="button" @click="expanded['bidang-{{ $bidang->id }}'] = !expanded['bidang-{{ $bidang->id }}']" class="p-1 rounded hover:bg-black/10 shrink-0" title="Buka/tutup">
                                            <svg class="w-3.5 h-3.5 text-slate-500 transition-transform" :class="expanded['bidang-{{ $bidang->id }}'] ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </button>
                                        <span class="font-mono text-xs font-medium text-slate-700 shrink-0">{{ $bidang->kode }}</span>
                                        <span class="text-sm font-medium text-slate-700 flex-1">{{ $bidang->nama }}</span>
                                        @if(! $bidang->status_aktif)<span class="badge-danger shrink-0">Nonaktif</span>@endif
                                        <div class="flex items-center gap-1 shrink-0">
                                            @if($opdSiap && $bidang->status_aktif && $this->izinkan('boleh_tambah'))
                                                <button wire:click="bukaTambah(3, {{ $bidang->id }})" class="p-1.5 rounded bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500/20 transition-colors" title="Tambah Program">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                </button>
                                            @endif
                                            @if($this->izinkan('boleh_ubah'))
                                                <button wire:click="edit(2, {{ $bidang->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                </button>
                                            @endif
                                            @if($this->izinkan('boleh_hapus'))
                                                <button @click="confirmHapus('Hapus ' + @js($bidang->kode) + ' - ' + @js($bidang->nama) + '?').then(ok => ok && $wire.call('delete', 2, {{ $bidang->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Level 3: Program (per-OPD, butuh OPD dipilih) --}}
                                    <div x-show="expanded['bidang-{{ $bidang->id }}'] || search.length > 0" x-cloak class="pl-7 divide-y divide-bg-elevated border-t border-bg-elevated">
                                        @if(! $opdSiap)
                                            <div class="py-2 px-3 text-xs text-slate-500 italic">Pilih OPD dulu di atas utk lihat/kelola Program.</div>
                                        @else
                                        @forelse($programList as $program)
                                            @php $kegiatanList = $kegiatanByProgram->get($program->id, collect()); @endphp
                                            <div>
                                                <div class="flex items-center gap-2 py-2 px-3 hover:bg-black/5 transition-colors">
                                                    <button type="button" @click="expanded['program-{{ $program->id }}'] = !expanded['program-{{ $program->id }}']" class="p-1 rounded hover:bg-black/10 shrink-0" title="Buka/tutup">
                                                        <svg class="w-3.5 h-3.5 text-slate-500 transition-transform" :class="expanded['program-{{ $program->id }}'] ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                                    </button>
                                                    <span class="font-mono text-xs text-slate-600 shrink-0">{{ $program->kode }}</span>
                                                    <span class="text-sm text-slate-700 flex-1">{{ $program->nama }}</span>
                                                    @if(! $program->status_aktif)<span class="badge-danger shrink-0">Nonaktif</span>@endif
                                                    <div class="flex items-center gap-1 shrink-0">
                                                        @if($program->status_aktif && $this->izinkan('boleh_tambah'))
                                                            <button wire:click="bukaTambah(4, {{ $program->id }})" class="p-1.5 rounded bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500/20 transition-colors" title="Tambah Kegiatan">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                            </button>
                                                        @endif
                                                        @if($this->izinkan('boleh_ubah'))
                                                            <button wire:click="edit(3, {{ $program->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                            </button>
                                                        @endif
                                                        @if($this->izinkan('boleh_hapus'))
                                                            <button @click="confirmHapus('Hapus ' + @js($program->kode) + ' - ' + @js($program->nama) + '?').then(ok => ok && $wire.call('delete', 3, {{ $program->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>

                                                {{-- Level 4: Kegiatan --}}
                                                <div x-show="expanded['program-{{ $program->id }}'] || search.length > 0" x-cloak class="pl-7 divide-y divide-bg-elevated border-t border-bg-elevated">
                                                    @forelse($kegiatanList as $kegiatan)
                                                        @php $subKegList = $subKegiatanByKegiatan->get($kegiatan->id, collect()); @endphp
                                                        <div>
                                                            <div class="flex items-center gap-2 py-2 px-3 hover:bg-black/5 transition-colors">
                                                                <button type="button" @click="expanded['kegiatan-{{ $kegiatan->id }}'] = !expanded['kegiatan-{{ $kegiatan->id }}']" class="p-1 rounded hover:bg-black/10 shrink-0" title="Buka/tutup">
                                                                    <svg class="w-3.5 h-3.5 text-slate-500 transition-transform" :class="expanded['kegiatan-{{ $kegiatan->id }}'] ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                                                </button>
                                                                <span class="font-mono text-xs text-slate-500 shrink-0">{{ $kegiatan->kode }}</span>
                                                                <span class="text-sm text-slate-600 flex-1">{{ $kegiatan->nama }}</span>
                                                                @if(! $kegiatan->status_aktif)<span class="badge-danger shrink-0">Nonaktif</span>@endif
                                                                <div class="flex items-center gap-1 shrink-0">
                                                                    @if($kegiatan->status_aktif && $this->izinkan('boleh_tambah'))
                                                                        <button wire:click="bukaTambah(5, {{ $kegiatan->id }})" class="p-1.5 rounded bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500/20 transition-colors" title="Tambah Sub Kegiatan">
                                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                                        </button>
                                                                    @endif
                                                                    @if($this->izinkan('boleh_ubah'))
                                                                        <button wire:click="edit(4, {{ $kegiatan->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                                        </button>
                                                                    @endif
                                                                    @if($this->izinkan('boleh_hapus'))
                                                                        <button @click="confirmHapus('Hapus ' + @js($kegiatan->kode) + ' - ' + @js($kegiatan->nama) + '?').then(ok => ok && $wire.call('delete', 4, {{ $kegiatan->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                                        </button>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                            {{-- Level 5: Sub Kegiatan (daun, gak ada tombol tambah anak) --}}
                                                            <div x-show="expanded['kegiatan-{{ $kegiatan->id }}'] || search.length > 0" x-cloak class="pl-7 divide-y divide-bg-elevated border-t border-bg-elevated">
                                                                @forelse($subKegList as $subKeg)
                                                                    <div class="flex items-center gap-2 py-2 px-3 hover:bg-black/5 transition-colors">
                                                                        <span class="w-6 shrink-0"></span>
                                                                        <span class="font-mono text-xs text-slate-500 shrink-0">{{ $subKeg->kode }}</span>
                                                                        <span class="text-sm text-slate-600 flex-1">{{ $subKeg->nama }}</span>
                                                                        @if(! $subKeg->status_aktif)<span class="badge-danger shrink-0">Nonaktif</span>@endif
                                                                        <div class="flex items-center gap-1 shrink-0">
                                                                            @if($this->izinkan('boleh_ubah'))
                                                                                <button wire:click="edit(5, {{ $subKeg->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                                                </button>
                                                                            @endif
                                                                            @if($this->izinkan('boleh_hapus'))
                                                                                <button @click="confirmHapus('Hapus ' + @js($subKeg->kode) + ' - ' + @js($subKeg->nama) + '?').then(ok => ok && $wire.call('delete', 5, {{ $subKeg->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                @empty
                                                                    <div class="py-2 px-3 text-xs text-slate-500 italic">Belum ada Sub Kegiatan.</div>
                                                                @endforelse
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <div class="py-2 px-3 text-xs text-slate-500 italic">Belum ada Kegiatan.</div>
                                                    @endforelse
                                                </div>
                                            </div>
                                        @empty
                                            <div class="py-2 px-3 text-xs text-slate-500 italic">Belum ada Program.</div>
                                        @endforelse
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="py-2 px-3 text-xs text-slate-500 italic">Belum ada Bidang Urusan.</div>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-500 text-sm">
                        {{ $search ? 'Tidak ada hasil yang cocok.' : 'Belum ada Urusan. Klik "Tambah Urusan" utk mulai.' }}
                    </div>
                @endforelse
            </div>
    </div>

    @if (session()->has('error'))
        <div class="mt-4 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400 text-sm flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('error') }}
        </div>
    @endif

    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
            <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">{{ $editId ? 'Edit' : 'Tambah' }} {{ $addLevel ? ($labelLevel[$addLevel] ?? '') : '' }}</h3>
                <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="store">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="form-label">Kode *</label>
                        <input type="text" wire:model="kode" class="form-input font-mono">
                        @error('kode') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Nama *</label>
                        <input type="text" wire:model="nama" class="form-input">
                        @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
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
</div>
