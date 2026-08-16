<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Saldo Stok</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Saldo stok gudang persediaan terkini, per barang</p>
            </div>
        </div>
    </div>

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm mt-4">Pilih OPD dulu di atas.</div>
    @else
        <div class="grid sm:grid-cols-2 gap-3 mb-4 mt-4">
            <x-stat-card color="info" label="Jenis Barang" :value="(string) $jumlahJenisBarang" caption="Barang dengan saldo stok tercatat">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" label="Total Nilai Stok" :value="'Rp ' . number_format($totalNilai, 0, ',', '.')" caption="Akumulasi nilai seluruh barang">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="bg-gradient-to-br from-white/90 to-white/40 backdrop-blur-2xl border border-white/60 rounded-2xl p-3 shadow-[0_12px_40px_rgb(0,0,0,0.06)] relative overflow-hidden">
            <div class="px-2 pt-1 pb-3">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="cari" type="text" class="form-input pl-10" placeholder="Cari nama barang...">
                </div>
            </div>
            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="text-center">Satuan</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Sisa Stok</th>
                            <th class="text-right">Nilai Stok</th>
                            <th class="text-center">Periode Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $s)
                            <tr>
                                <td class="text-slate-800 font-medium">{{ $s->nama_barang }}</td>
                                <td class="text-slate-600 text-xs">{{ $s->jenis_barang ?: '-' }}</td>
                                <td class="text-center text-slate-600 text-xs">{{ $s->satuan }}</td>
                                <td class="text-right font-mono text-slate-700">Rp {{ number_format($s->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-right font-mono {{ $s->qty_akhir < 0 ? 'text-red-500 font-semibold' : 'text-slate-800 font-semibold' }}">{{ rtrim(rtrim(number_format($s->qty_akhir, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($s->nilai_akhir, 0, ',', '.') }}</td>
                                <td class="text-center text-slate-500 text-xs">{{ str_pad($s->bulan, 2, '0', STR_PAD_LEFT) }}/{{ $s->tahun_anggaran }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-500">Belum ada saldo stok tercatat utk {{ $opd->nama }}{{ $unitKerjaTerpilih ? ' — UPT ' . $unitKerjaTerpilih->nama : '' }}. Stok terisi otomatis begitu ada Pengadaan/Penerimaan Hibah yang diverifikasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
