<div data-tanpa-loader>
    {{-- ═══ Modal Tahap 1: Tambah Order Barang ═══ --}}
    {{-- Penjaga "barang belum disimpan": tutup (X/Batal) minta konfirmasi bila daftar tidak kosong;
         refresh/tutup tab (beforeunload) & pindah menu (livewire:navigate) juga diperingatkan.
         Klik di luar modal TIDAK menutup (sengaja, khusus form ini). --}}
    <div wire:key="pengadaan-tambah-modal"
         x-data="{
            show: @entangle('isModalOpen'),
            async tutup() {
                if (this.$wire.diubah && !(await konfirmasi('Ada isian yang belum disimpan. Tutup dan buang?', 'Ya, Buang', 'Kembali'))) return;
                this.show = false;
                this.$wire.batalForm();
            }
         }"
         x-on:beforeunload.window="if (show && $wire.diubah) { $event.preventDefault(); $event.returnValue = ''; }"
         x-on:livewire:navigate.window="if (show && $wire.diubah && !confirm('Ada isian yang belum disimpan. Tinggalkan halaman ini?')) $event.preventDefault()"
         x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-5xl my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">Tambah Order Barang</h3>
                    <p class="text-xs text-white/75 leading-tight">Tahap 1 dari 7 -- data pesanan dan jumlah barang</p>
                </div>
                <button type="button" @click="tutup()" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="store" class="flex flex-col max-h-[85vh]">
                <div class="p-6 overflow-y-auto">
                    {{-- RKA -- 1 BARIS PENUH (bukan di dalam kolom sempit),
                         supaya nama kegiatan yang panjang kelihatan utuh, gak
                         terpotong "..." (dikoreksi user 2026-08-15). Begitu
                         dipilih, tampilkan konteksnya LANGSUNG (kegiatan/PPTK/
                         sisa pagu) supaya operator yakin sudah pilih RKA yang
                         benar sebelum lanjut ke pemilihan barang. --}}
                    <div class="mb-5">
                        <label class="form-label">Rencana Kebutuhan Anggaran (RKA) *</label>
                        <div wire:key="order-rka-{{ $opdId }}-{{ $unitKerjaId }}-{{ $rencanaAnggaranId }}">
                            <x-searchable-select
                                wire-model="rencanaAnggaranId"
                                :options="$rkaTersedia"
                                placeholder="Pilih RKA yang masih ada sisa pagu"
                                :selected-label="$rkaTersedia->firstWhere('id', $rencanaAnggaranId)?->nama"
                                empty-text="Tidak ada RKA yang tersedia (draft/diproses dengan sisa pagu)." />
                        </div>
                        @error('rencanaAnggaranId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror

                        @if($rkaTerpilih)
                            <div class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50/60 px-4 py-3 flex flex-wrap items-end justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wide text-emerald-700/70 font-semibold">Rekening</p>
                                    <p class="text-sm font-medium text-slate-800">{{ $rkaTerpilih->kodeAnggaran?->nama }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">PPTK: {{ $namaPptk ?? '-' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-[11px] uppercase tracking-wide text-emerald-700/70 font-semibold">Sisa Pagu RKA</p>
                                    <p class="text-sm font-mono font-semibold text-emerald-700">Rp {{ number_format($sisaPaguTerpilih, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>

                {{-- Baris 1 -- kiri Rekanan, kanan Jenis/No Pesanan/Tanggal.
                     Barang yang Dipesan DIPINDAH ke baris terpisah di bawah
                     (bukan kolom kanan lagi) supaya melebar penuh -- nama
                     barang & tombol Tambah (sekarang icon "+" saja) gak
                     sempit lagi (dikoreksi user 2026-08-15). "Kegiatan" di
                     kotak info RKA di atas juga dihapus, sudah terwakili
                     label RKA terpilih sendiri -- gak perlu diulang. --}}
                <div class="mb-5">
                    <p class="text-[11px] uppercase tracking-wide text-slate-400 font-semibold mb-2">Detail Pesanan</p>
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label class="form-label">Rekanan *</label>
                                @if($this->izinkanRute('persediaan.rekanan.index', 'boleh_tambah'))
                                    <button type="button" wire:click="bukaRekanan" class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ Tambah rekanan</button>
                                @endif
                            </div>
                            <div wire:key="order-rekanan-{{ $rekananList->count() }}-{{ $rekananId }}">
                                <x-searchable-select
                                    wire-model="rekananId"
                                    :options="$rekananList"
                                    placeholder="Pilih Rekanan"
                                    :selected-label="$rekananList->firstWhere('id', $rekananId)?->nama"
                                    empty-text="Belum ada data Rekanan aktif." />
                            </div>
                            @error('rekananId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <div class="w-28 shrink-0">
                                <label class="form-label">Jenis *</label>
                                <select wire:model="jenis" class="form-input">
                                    <option value="barang">Barang</option>
                                    <option value="jasa">Jasa</option>
                                </select>
                            </div>
                            <div class="flex-1 min-w-[10rem]">
                                <label class="form-label">No Pesanan *</label>
                                <input type="text" wire:model="noPesanan" class="form-input" placeholder="cth. 020/SP/0252/2026">
                                @error('noPesanan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="w-36 shrink-0">
                                <label class="form-label">Tanggal *</label>
                                <input type="date" wire:model="tglPesanan" class="form-input">
                                @error('tglPesanan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Baris 2 -- semua barang RKA; user cukup mengubah jumlah. --}}
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <label class="form-label !mb-0">Barang yang Dipesan *</label>
                            @if($itemRka->isNotEmpty())
                                <div class="flex gap-2">
                                    <button type="button" wire:click="isiSemua(false)" class="btn-ghost !py-1.5 text-xs">Kosongkan</button>
                                    <button type="button" wire:click="isiSemua(true)" class="btn-ghost !py-1.5 text-xs">Isi semua sisa</button>
                                </div>
                            @endif
                        </div>

                        @if(! $rkaTerpilih)
                            <div class="rounded-lg border border-dashed border-bg-elevated bg-slate-50/60 py-10 text-center">
                                <p class="text-xs text-slate-500">Pilih RKA dulu di atas. Semua barang RKA akan langsung muncul di sini.</p>
                            </div>
                        @else
                            <p class="text-xs text-slate-500 mb-2">Jumlah 0 atau kosong = tidak ikut dipesan.</p>
                            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                                <table class="w-full text-sm">
                                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                        <tr>
                                            <th class="text-left px-3 py-2">Barang</th>
                                            <th class="text-right px-3 py-2">Sisa RKA</th>
                                            <th class="text-right px-3 py-2">Jumlah</th>
                                            <th class="text-right px-3 py-2">Harga Satuan</th>
                                            <th class="text-right px-3 py-2">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-bg-elevated">
                                        @foreach($itemRka as $d)
                                            @php
                                                $habis = $d->sisa_kuantitas <= 0;
                                                $q = is_numeric($jumlah[$d->id] ?? null) ? (float) $jumlah[$d->id] : 0;
                                                $h = is_numeric($hargaOrder[$d->id] ?? null) ? (float) $hargaOrder[$d->id] : 0;
                                                $lebih = $q < 0 || round($q - $d->sisa_kuantitas, 2) > 0;
                                            @endphp
                                            <tr wire:key="order-item-{{ $d->id }}" class="{{ $q == 0 ? 'bg-slate-50/60 text-slate-400' : 'text-slate-700' }}">
                                                <td class="px-3 py-2">
                                                    {{ $d->barang?->nama }}
                                                    @if((float) $d->barang?->harga === 0.0)<span class="block text-[11px] text-amber-600">harga belum ada di data import</span>@endif
                                                </td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ rtrim(rtrim(number_format($d->sisa_kuantitas, 2, ',', '.'), '0'), ',') }} {{ $d->barang?->satuan }}</td>
                                                <td class="px-3 py-2 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.blur="jumlah.{{ $d->id }}" @disabled($habis)
                                                        class="form-input !w-24 text-right ml-auto {{ $lebih ? '!border-red-400 !bg-red-50' : '' }}">
                                                    @if($lebih)<span class="text-[11px] text-red-500">maks {{ (float) $d->sisa_kuantitas }}</span>@endif
                                                </td>
                                                <td class="px-3 py-2 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.blur="hargaOrder.{{ $d->id }}" @disabled($habis) class="form-input !w-32 text-right ml-auto">
                                                </td>
                                                <td class="px-3 py-2 text-right font-mono whitespace-nowrap">{{ $q != 0 ? 'Rp ' . number_format($q * $h, 0, ',', '.') : '–' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($totalDipilih > $sisaPaguTerpilih)
                                <div class="mt-2 px-3 py-2 rounded-lg bg-red-50 border border-red-200 text-xs text-red-600">
                                    Melebihi sisa pagu RKA (Rp {{ number_format($sisaPaguTerpilih, 0, ',', '.') }}) -- kurangi jumlah/harga sebelum menyimpan.
                                </div>
                            @endif
                        @endif
                        @error('rencanaAnggaranId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                {{-- Footer: ringkasan SELALU tampak (di luar area gulir) + tombol --}}
                <div class="px-6 py-3 border-t border-bg-elevated flex flex-wrap items-center justify-between gap-3 bg-slate-50 rounded-b-xl">
                    <div class="text-sm flex flex-wrap items-center gap-x-4 gap-y-1">
                        @if($jumlahDipilih > 0)
                            <span class="font-semibold text-slate-700">{{ $jumlahDipilih }} barang</span>
                            <span class="text-slate-600">Total <span class="font-mono font-semibold {{ $totalDipilih > $sisaPaguTerpilih ? 'text-red-500' : 'text-slate-800' }}">Rp {{ number_format($totalDipilih, 0, ',', '.') }}</span></span>
                            <span class="text-slate-500 text-xs">Sisa pagu RKA Rp {{ number_format($sisaPaguTerpilih, 0, ',', '.') }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-700 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold">Belum disimpan</span>
                        @else
                            <span class="text-slate-400 text-xs">Belum ada barang dipilih</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="tutup()" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2 disabled:opacity-50" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ Modal kedua: Tambah Rekanan (saudara modal Order, bukan nested) ═══ --}}
    <div wire:key="pengadaan-rekanan-modal" x-data="{ show: @entangle('rekananModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <h3 class="text-base font-bold text-white leading-tight">Tambah Rekanan</h3>
                <p class="text-xs text-white/75 leading-tight">Tersimpan ke Data Rekanan dan langsung terpilih di order</p>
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
</div>
