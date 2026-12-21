<div class="flex items-center gap-2 min-w-0">
    <div class="w-44 sm:w-72 lg:w-96">
        <x-searchable-select
            wire-model="opdId"
            :options="$opds"
            placeholder="Pilih OPD yang dikerjakan"
            :selected-label="$opds->firstWhere('id', $opdId)?->nama"
            empty-text="Belum ada data OPD." />
    </div>
    @if($units->isNotEmpty())
        <select wire:model.live="unitKerjaId" class="form-input w-32 sm:w-56" title="Pilih UPT">
            <option value="">OPD langsung (tanpa UPT)</option>
            @foreach($units as $u)
                <option value="{{ $u->id }}">{{ $u->nama }}</option>
            @endforeach
        </select>
    @endif
    <span wire:loading class="text-xs text-slate-500 whitespace-nowrap">Memuat...</span>
</div>
