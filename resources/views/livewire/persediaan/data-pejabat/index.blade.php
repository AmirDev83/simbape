<div>
    <div class="mb-6">
        <h2 class="page-title">Data Pejabat</h2>
        <p class="page-subtitle">Pimpinan & Bendahara per OPD/UPT — dipakai sbg penandatangan dokumen.</p>
    </div>


    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm">Pilih OPD dulu di atas.</div>
    @else
        <div class="card-simbape">
            <p class="text-xs text-slate-500 mb-4">Menampilkan data: <span class="font-medium text-slate-700">{{ $opd->nama }}{{ $unitKerjaTerpilih ? ' — UPT ' . $unitKerjaTerpilih->nama : ' (OPD langsung)' }}</span></p>

            <form wire:submit="simpan" class="space-y-4">
                <div>
                    <label class="form-label">Pimpinan</label>
                    <x-searchable-select
                        wire-model="pimpinanPegawaiId"
                        :options="$pegawaiList"
                        placeholder="Pilih pegawai"
                        :selected-label="optional($pegawaiList->firstWhere('id', (int) $pimpinanPegawaiId))->nama"
                        empty-text="Belum ada pegawai di OPD/UPT ini." />
                    @error('pimpinanPegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Bendahara</label>
                    <x-searchable-select
                        wire-model="bendaharaPegawaiId"
                        :options="$pegawaiList"
                        placeholder="Pilih pegawai"
                        :selected-label="optional($pegawaiList->firstWhere('id', (int) $bendaharaPegawaiId))->nama"
                        empty-text="Belum ada pegawai di OPD/UPT ini." />
                    @error('bendaharaPegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="pt-2">
                    <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpan">
                        <x-spinner target="simpan" />
                        <span wire:loading.remove wire:target="simpan">Simpan</span>
                        <span wire:loading wire:target="simpan">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
