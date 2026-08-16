<div class="space-y-3" wire:key="pilih-pegawai-opd">
    @if($terkunci)
        <div class="p-3 rounded-lg bg-slate-50 border border-bg-elevated text-sm text-slate-700">
            {{ $opds->firstWhere('id', (int) $opdId)?->nama ?? '-' }}
            @if($unitKerjaId)
                — UPT {{ $this->unitKerjaList->firstWhere('id', (int) $unitKerjaId)?->nama ?? '-' }}
            @endif
        </div>
    @else
        <div>
            <label class="form-label">OPD *</label>
            <x-searchable-select
                wire-model="opdId"
                :options="$opds"
                placeholder="Pilih OPD"
                :selected-label="$opdId ? $opds->firstWhere('id', (int) $opdId)?->nama : null"
                empty-text="Belum ada data OPD." />
            @error('opdId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
        </div>

        @if($opdId && $this->unitKerjaList->isNotEmpty())
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" wire:model.live="pakaiUpt" class="rounded border-bg-elevated">
                <span class="text-sm text-slate-600">Pegawai di bawah UPT</span>
            </label>

            @if($pakaiUpt)
                <div>
                    <label class="form-label">UPT *</label>
                    <x-searchable-select
                        wire-model="unitKerjaId"
                        :options="$this->unitKerjaList"
                        placeholder="Pilih UPT"
                        :selected-label="$unitKerjaId ? $this->unitKerjaList->firstWhere('id', (int) $unitKerjaId)?->nama : null"
                        empty-text="Belum ada data UPT." />
                    @error('unitKerjaId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
            @endif
        @endif
    @endif

    @if($opdId && (! $pakaiUpt || $unitKerjaId) && ! $sudahDimuat)
        <div>
            <label class="form-label">NIP (opsional — persempit pencarian)</label>
            <div class="flex gap-2">
                <input type="text" wire:model="nip" wire:keydown.enter.prevent="muatPegawai" class="form-input font-mono" placeholder="Kosongkan utk lihat semua pegawai">
                <button type="button" wire:click="muatPegawai" wire:loading.attr="disabled" wire:target="muatPegawai" class="btn-secondary whitespace-nowrap flex items-center gap-2">
                    <x-spinner target="muatPegawai" class="w-4 h-4" />
                    <span wire:loading.remove wire:target="muatPegawai">Muat Pegawai</span>
                    <span wire:loading wire:target="muatPegawai">Memuat...</span>
                </button>
            </div>
        </div>
    @endif

    @if($pesanError)
        <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-600 text-xs">{{ $pesanError }}</div>
    @endif

    @if($sudahDimuat)
        <div class="rounded-lg border border-bg-elevated overflow-hidden">
            <div class="p-2 border-b border-bg-elevated bg-slate-50">
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" wire:model.live.debounce.300ms="cariNama" class="form-input pl-8 text-sm py-2" placeholder="Saring nama/NIP dari {{ count($daftarPegawai) }} pegawai...">
                </div>
            </div>

            <div class="max-h-64 overflow-y-auto divide-y divide-bg-elevated">
                @forelse($this->daftarTersaring as $row)
                    <button type="button" wire:click="pilihPegawai('{{ $row['nip'] ?? '' }}')" wire:loading.attr="disabled" wire:target="pilihPegawai('{{ $row['nip'] ?? '' }}')" class="w-full text-left px-3 py-2.5 hover:bg-primary/5 transition-colors flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary font-semibold text-xs shrink-0">
                            {{ strtoupper(substr($row['nama_lengkap'] ?? $row['nama'] ?? '-', 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm text-slate-800 font-medium truncate">{{ $row['nama_lengkap'] ?? $row['nama'] ?? '-' }}</div>
                            <div class="text-xs text-slate-500 flex items-center gap-1.5">
                                <span class="font-mono">{{ $row['nip'] ?? '-' }}</span>
                                <span>&middot;</span>
                                <span class="truncate">{{ $row['jabatan'] ?? '-' }}</span>
                            </div>
                        </div>
                        <span class="text-xs text-primary shrink-0">Pilih</span>
                    </button>
                @empty
                    <div class="px-3 py-6 text-center text-xs text-slate-500">Tidak ada pegawai yang cocok.</div>
                @endforelse
            </div>
        </div>
        <button type="button" wire:click="batal" wire:loading.attr="disabled" wire:target="batal" class="text-xs text-primary hover:underline inline-flex items-center gap-1.5 disabled:opacity-60"><x-spinner target="batal" class="w-3 h-3" />Ganti OPD/UPT</button>
    @endif
</div>
