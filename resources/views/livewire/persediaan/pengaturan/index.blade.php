<div>
    <div class="mb-6">
        <h2 class="page-title">Pengaturan Aplikasi</h2>
        <p class="page-subtitle">Kontak OPD (No. Telepon & Alamat) -- kebutuhan cetak laporan/kop surat. Nama & Kode OPD tetap bersumber apisimak, tidak bisa diubah di sini.</p>
    </div>

    @if($terkunciUpt)
        <div class="card-simbape p-8 text-center">
            <svg class="w-10 h-10 text-slate-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            <h3 class="text-base font-bold text-slate-800 mb-1">Bukan Wewenang UPT</h3>
            <p class="text-sm text-slate-500 max-w-md mx-auto">Alamat & No. Telepon adalah data level OPD, bukan UPT. Hubungi Admin OPD induk kalau perlu dikoreksi.</p>
        </div>
    @else
        <div class="card-simbape max-w-xl">
            @if($istimewa)
                <div class="mb-4">
                    <label class="form-label">Pilih OPD</label>
                    <x-searchable-select
                        wire-model="opdId"
                        :options="$opds"
                        placeholder="Pilih OPD"
                        :selected-label="$opd?->nama"
                        empty-text="Tidak ada OPD aktif." />
                    @error('opdId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
            @endif

            @if($opd)
                <div class="mb-4 p-3 rounded-lg bg-slate-50 border border-bg-elevated">
                    <p class="text-xs text-slate-500">OPD</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $opd->kode }} -- {{ $opd->nama }}</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="form-label">No. Telepon</label>
                        <input type="text" wire:model="telepon" class="form-input" placeholder="contoh: 0636-123456">
                        @error('telepon') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Alamat</label>
                        <textarea wire:model="alamat" class="form-input min-h-[80px]" placeholder="Alamat lengkap kantor OPD..."></textarea>
                        @error('alamat') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button wire:click="simpan" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpan">
                        <x-spinner target="simpan" />
                        <span wire:loading.remove wire:target="simpan">Simpan</span>
                        <span wire:loading wire:target="simpan">Menyimpan...</span>
                    </button>
                </div>
            @elseif($istimewa)
                <p class="text-sm text-slate-500 text-center py-6">Pilih OPD dulu utk melihat/mengubah kontaknya.</p>
            @endif
        </div>
    @endif
</div>
