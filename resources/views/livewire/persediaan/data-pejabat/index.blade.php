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
                    <div class="flex items-center justify-between gap-2">
                        <label class="form-label">Pimpinan</label>
                        @if($this->izinkanRute('persediaan.data-pegawai.index', 'boleh_tambah'))
                            <button type="button" wire:click="bukaPegawai('pimpinan')" class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ Tambah pegawai</button>
                        @endif
                    </div>
                    <div wire:key="pejabat-pimpinan-{{ $pegawaiList->count() }}-{{ $pimpinanPegawaiId }}">
                    <x-searchable-select
                        wire-model="pimpinanPegawaiId"
                        :options="$pegawaiList"
                        placeholder="Pilih pegawai"
                        :selected-label="optional($pegawaiList->firstWhere('id', (int) $pimpinanPegawaiId))->nama"
                        empty-text="Belum ada pegawai di OPD/UPT ini." />
                    </div>
                    @error('pimpinanPegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    <label class="form-label mt-2">Nama Jabatan di Surat</label>
                    <input type="text" wire:model="pimpinanJabatan" maxlength="200" class="form-input">
                    @error('pimpinanJabatan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="form-label">Bendahara</label>
                        @if($this->izinkanRute('persediaan.data-pegawai.index', 'boleh_tambah'))
                            <button type="button" wire:click="bukaPegawai('bendahara')" class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ Tambah pegawai</button>
                        @endif
                    </div>
                    <div wire:key="pejabat-bendahara-{{ $pegawaiList->count() }}-{{ $bendaharaPegawaiId }}">
                    <x-searchable-select
                        wire-model="bendaharaPegawaiId"
                        :options="$pegawaiList"
                        placeholder="Pilih pegawai"
                        :selected-label="optional($pegawaiList->firstWhere('id', (int) $bendaharaPegawaiId))->nama"
                        empty-text="Belum ada pegawai di OPD/UPT ini." />
                    </div>
                    @error('bendaharaPegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    <label class="form-label mt-2">Nama Jabatan di Surat</label>
                    <input type="text" wire:model="bendaharaJabatan" maxlength="200" class="form-input">
                    @error('bendaharaJabatan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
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

    <div x-data="{ show: @entangle('pegawaiModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
            <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">Tambah Pegawai</h3>
                <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6">
                <p class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-900">Pilih hanya pegawai yang terkait pengelolaan barang di SIMBAPE.</p>
                @if($pegawaiKeySeq)
                    <livewire:shared.pilih-pegawai-opd.index :awal-opd-id="$opdId" :awal-unit-kerja-id="$unitKerjaId" wire:key="pejabat-pilih-pegawai-{{ $pegawaiKeySeq }}" />
                @endif
            </div>
        </div>
    </div>
</div>
