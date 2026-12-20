    {{-- Tambah Rekanan cepat: saudara modal transaksi (bukan nested). --}}
    <div wire:key="rekanan-cepat-modal" x-data="{ show: @entangle('rekananModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <h3 class="text-base font-bold text-white leading-tight">Tambah Rekanan</h3>
                <p class="text-xs text-white/75 leading-tight">Tersimpan ke Data Rekanan dan langsung terpilih</p>
            </div>
            <form wire:submit="simpanRekanan">
                <div class="p-6 grid sm:grid-cols-2 gap-4">
                    @foreach([
                        'rkNpwp' => 'NPWP *', 'rkNama' => 'Nama Perusahaan *', 'rkDirektur' => 'Nama Direktur',
                        'rkKota' => 'Kabupaten / Kota', 'rkTelp' => 'No Telp / Fax', 'rkAlamat' => 'Alamat',
                    ] as $field => $label)
                        <div>
                            <label class="form-label">{{ $label }}</label>
                            <input type="text" wire:model="{{ $field }}" class="form-input">
                            @error($field) <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                </div>
                <div class="px-6 py-3 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanRekanan">
                        <x-spinner target="simpanRekanan" />
                        Simpan &amp; Pilih
                    </button>
                </div>
            </form>
        </div>
    </div>
