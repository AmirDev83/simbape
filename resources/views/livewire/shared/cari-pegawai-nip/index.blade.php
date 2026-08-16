<div class="space-y-3" wire:key="cari-pegawai-nip">
    <div>
        <label class="form-label">Cari Pegawai via NIP</label>
        <div class="flex gap-2">
            <input type="text" wire:model="nip" wire:keydown.enter.prevent="cari" class="form-input font-mono" placeholder="Ketik NIP...">
            <button type="button" wire:click="cari" wire:loading.attr="disabled" wire:target="cari" class="btn-secondary whitespace-nowrap flex items-center gap-2">
                <x-spinner target="cari" class="w-4 h-4" />
                <span wire:loading.remove wire:target="cari">Cari</span>
                <span wire:loading wire:target="cari">Mencari...</span>
            </button>
        </div>
        @error('nip') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
    </div>

    @if ($pesanError)
        <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-600 text-xs">{{ $pesanError }}</div>
    @endif

    @if ($hasilApisimak)
        <div class="p-4 rounded-lg border border-primary/30 bg-primary/5">
            <div class="text-xs text-slate-500 mb-2">Ditemukan di apisimak — konfirmasi data ini:</div>
            <div class="text-sm text-slate-800 font-medium">{{ $hasilApisimak['nama_lengkap'] ?? $hasilApisimak['nama'] ?? '-' }}</div>
            <div class="text-xs text-slate-500 font-mono">{{ $hasilApisimak['nip'] ?? $nip }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $hasilApisimak['jabatan'] ?? '-' }}</div>
            <div class="mt-3 flex gap-2">
                <button type="button" wire:click="gunakanHasilApisimak" wire:loading.attr="disabled" wire:target="gunakanHasilApisimak" class="btn-primary text-xs py-1.5 px-3 flex items-center gap-1.5">
                    <x-spinner target="gunakanHasilApisimak" class="w-3.5 h-3.5" />
                    Gunakan Data Ini
                </button>
                <button type="button" wire:click="batal" wire:loading.attr="disabled" wire:target="batal" class="btn-ghost text-xs py-1.5 px-3 inline-flex items-center gap-1.5 disabled:opacity-60"><x-spinner target="batal" class="w-3 h-3" />Batal</button>
            </div>
        </div>
    @endif

    @if ($sudahDicari && ! $hasilApisimak && $pesanError)
        <button type="button" wire:click="batal" wire:loading.attr="disabled" wire:target="batal" class="text-xs text-primary hover:underline inline-flex items-center gap-1.5 disabled:opacity-60"><x-spinner target="batal" class="w-3 h-3" />Cari NIP lain</button>
    @endif
</div>
