<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Kelola Level</h2>
            <p class="page-subtitle">Level menentukan cakupan data & menu/fitur pengguna sekaligus — pilih level, otomatis dapat semua yang di-set di sini.</p>
        </div>
        {{-- "Tambah Level" dimatikan (keputusan user 2026-08-08) -- cuma 3 level inti (Super Admin/Admin/Operator) yang tersedia, tidak bisa nambah level baru lagi. --}}
    </div>


    <div class="card-simbape">
        <div class="mb-5">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari level...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Nama Level</th>
                        <th>Hak Akses Modul</th>
                        <th class="text-center">Cakupan Data</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($levels as $index => $level)
                        <tr>
                            <td class="text-center">{{ $levels->firstItem() + $index }}</td>
                            <td class="font-medium text-slate-800">{{ $level->nama }}</td>
                            <td class="text-slate-500 text-sm">
                                @php $modulLevel = $modulPerLevel->get($level->id); @endphp
                                @if($level->tipe_scope === 'bypass_total')
                                    <span class="text-violet-500 font-medium">Semua modul (bypass total)</span>
                                @elseif($modulLevel && $modulLevel->isNotEmpty())
                                    {{ $modulLevel->pluck('nama')->implode(', ') }}
                                @else
                                    <span class="text-slate-500 italic">Belum ada akses modul</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($level->tipe_scope === 'bypass_total')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-500/10 text-violet-400 border border-violet-500/20">Bypass Total</span>
                                @elseif($level->tipe_scope === 'bypass_scope')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">Bypass Scope</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-500/10 text-slate-500 border border-slate-500/20">OPD/UPT Sendiri</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $level->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus') && ! in_array($level->nama, ['Super Admin', 'Admin', 'Operator']))
                                        <button @click="confirmHapus('Hapus level ' + @js($level->nama) + '?').then(ok => ok && $wire.call('delete', {{ $level->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">Belum ada Level.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-paginasi :paginator="$levels" satuan="level" />
    </div>

    {{-- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari `@if($isModalOpen)`,
         pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-4xl my-auto animate-fade-in flex flex-col max-h-[90vh]">
                <div class="px-6 py-4 border-b border-bg-elevated shrink-0">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-800">Edit Level: {{ $nama }}</h3>
                        <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $deskripsi }} ·
                        @if($tipe_scope === 'bypass_total') Bypass Total
                        @elseif($tipe_scope === 'bypass_scope') Bypass Scope
                        @else OPD/UPT Sendiri
                        @endif
                        <span class="italic">(nama, deskripsi, cakupan data 3 level inti tetap — tidak bisa diedit di sini)</span>
                    </p>
                </div>

                <form wire:submit="store" class="overflow-hidden flex flex-col">
                    <div class="p-6 overflow-y-auto custom-scrollbar flex-1 space-y-6">
                        @forelse($availableModuls as $modul)
                            <div class="border border-bg-elevated rounded-lg overflow-hidden">
                                <div class="bg-bg-primary/50 px-4 py-3 border-b border-bg-elevated flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded bg-bg-elevated flex items-center justify-center text-primary">
                                            @if($modul->ikon)
                                                @include('components.icon', ['name' => $modul->ikon, 'class' => 'w-5 h-5'])
                                            @endif
                                        </div>
                                        <h4 class="font-semibold text-slate-800">{{ $modul->nama }}</h4>
                                    </div>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <span class="text-sm text-slate-600">Akses Modul:</span>
                                        <div class="relative flex items-center">
                                            <input type="checkbox" wire:model.live="modulAkses.{{ $modul->id }}" class="sr-only peer">
                                            <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                            <div class="absolute left-1 top-1 w-3 h-3 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                                        </div>
                                    </label>
                                </div>

                                @php $modulDiakses = $modulAkses[$modul->id] ?? false; @endphp
                                @if(isset($availableMenus[$modul->id]) && count($availableMenus[$modul->id]) > 0)
                                    <div class="overflow-x-auto {{ $modulDiakses ? '' : 'opacity-50' }}">
                                        @unless($modulDiakses)
                                            <div class="px-4 py-2 text-xs text-amber-600 bg-amber-500/10 border-b border-bg-elevated">Aktifkan "Akses Modul" dulu sebelum atur menu di bawah ini.</div>
                                        @endunless
                                        @php
                                            $menuIdsModul = collect($availableMenus[$modul->id])->pluck('id');
                                            $semuaPerKolom = [];
                                            foreach (['boleh_lihat', 'boleh_tambah', 'boleh_ubah', 'boleh_hapus', 'boleh_ekspor', 'boleh_verifikasi'] as $aksi) {
                                                $semuaPerKolom[$aksi] = $menuIdsModul->every(fn ($id) => $menuAkses[$id][$aksi] ?? false);
                                            }
                                            $labelKolom = ['boleh_lihat' => 'Lihat', 'boleh_tambah' => 'Tambah', 'boleh_ubah' => 'Ubah', 'boleh_hapus' => 'Hapus', 'boleh_ekspor' => 'Ekspor', 'boleh_verifikasi' => 'Verif.'];
                                        @endphp
                                        <table class="w-full text-sm text-left">
                                            <thead class="text-xs text-slate-500 bg-bg-elevated/30">
                                                <tr>
                                                    <th class="px-4 py-3 font-medium">Menu Aplikasi</th>
                                                    @foreach($labelKolom as $aksi => $label)
                                                        <th class="px-4 py-3 font-medium text-center w-16">
                                                            <div class="flex flex-col items-center gap-1">
                                                                <span>{{ $label }}</span>
                                                                <input type="checkbox" wire:click="toggleSemuaKolom({{ $modul->id }}, '{{ $aksi }}')" @checked($semuaPerKolom[$aksi]) @disabled(! $modulDiakses) title="Pilih semua {{ $label }}" class="w-3.5 h-3.5 rounded border-slate-400">
                                                            </div>
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-bg-elevated/50">
                                                @foreach($availableMenus[$modul->id] as $menu)
                                                    <tr class="hover:bg-black/5 transition-colors">
                                                        <td class="px-4 py-2">
                                                            <div class="flex items-center gap-2">
                                                                @if($menu->induk_id)<span class="text-slate-500 pl-4">└─</span>@endif
                                                                <span class="{{ $menu->induk_id ? 'text-slate-600' : 'text-slate-800 font-medium' }}">{{ $menu->nama }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_lihat" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_tambah" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_ubah" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_hapus" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_ekspor" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                        <td class="px-4 py-2 text-center"><input type="checkbox" wire:model="menuAkses.{{ $menu->id }}.boleh_verifikasi" class="w-4 h-4 rounded border-slate-600" @disabled(! $modulDiakses)></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="p-4 text-center text-sm text-slate-500 italic">Modul ini belum memiliki menu.</div>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 text-center border border-bg-elevated border-dashed rounded-lg">
                                <p class="text-slate-500">Tidak ada modul aktif yang tersedia.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="px-6 py-4 border-t border-bg-elevated flex items-center justify-end gap-3 bg-slate-50 shrink-0">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan Level</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
