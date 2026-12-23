<div class="flex items-center gap-2 min-w-0">
    <div class="w-auto min-w-[14rem] max-w-[11rem] sm:max-w-[20rem] lg:max-w-[40rem] xl:max-w-[56rem]">
        <x-searchable-select
            wire-model="opdId"
            :options="$opds"
            placeholder="Pilih OPD yang dikerjakan"
            :selected-label="$opds->firstWhere('id', $opdId)?->nama"
            empty-text="Belum ada data OPD."
            :fit="true" />
    </div>
    @if($units->isNotEmpty())
        @php
            $langsung = 'OPD langsung (tanpa UPT)';
            $opsiUpt = collect([(object) ['id' => '', 'nama' => $langsung]])->concat($units);
        @endphp
        <div class="w-auto min-w-[14rem] max-w-[11rem] sm:max-w-[18rem] lg:max-w-[28rem]">
            <x-searchable-select
                wire-model="unitKerjaId"
                :options="$opsiUpt"
                placeholder="Pilih UPT"
                :selected-label="$unitKerjaId ? ($units->firstWhere('id', $unitKerjaId)?->nama ?? $langsung) : $langsung"
                empty-text="Belum ada data UPT."
                :fit="true" />
        </div>
    @endif
    <span wire:loading class="text-xs text-slate-500 whitespace-nowrap">Memuat...</span>
</div>
