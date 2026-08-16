<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Buku Pengeluaran</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Barang keluar gudang (Pemakaian terverifikasi), per baris barang</p>
            </div>
        </div>
        @if($opd)
            <div class="flex items-center gap-2">
                <select wire:model.live="tahun" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
                <button wire:click="exportExcel" class="rounded-lg bg-white/15 hover:bg-white/25 text-white text-sm font-medium px-3 py-2 flex items-center gap-2 transition-colors" wire:loading.attr="disabled" wire:target="exportExcel">
                    <x-spinner target="exportExcel" class="w-4 h-4" />
                    <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H8a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v11a2 2 0 01-2 2z"></path></svg>
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Mengekspor...</span>
                </button>
            </div>
        @endif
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
        <div class="card-simbape mt-4">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="cari" type="text" class="form-input pl-10" placeholder="Cari nama barang/ruangan...">
                </div>
                <p class="text-sm text-slate-600">Total: <span class="font-mono font-semibold text-slate-800">Rp {{ number_format($totalNilai, 0, ',', '.') }}</span></p>
            </div>

            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Urut</th>
                            <th>Nama Barang</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Jlh Harga</th>
                            <th>Untuk</th>
                            <th>Ket</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $it)
                            <tr>
                                <td class="text-slate-700 text-xs">{{ $it->pemakaian?->diverifikasi_pada?->format('d/m/Y') }}</td>
                                <td class="text-slate-700 text-xs font-mono">{{ $it->pemakaian?->no_transaksi }}</td>
                                <td class="text-slate-800 font-medium">{{ $it->barang?->nama }}</td>
                                <td class="text-right font-mono text-slate-700">{{ rtrim(rtrim(number_format($it->kuantitas, 2, ',', '.'), '0'), ',') }} {{ $it->barang?->satuan }}</td>
                                <td class="text-right font-mono text-slate-700">Rp {{ number_format($it->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                                <td class="text-slate-700 text-xs">{{ $it->pemakaian?->ruangan?->nama }}</td>
                                <td class="text-slate-500 text-xs">{{ $it->pemakaian?->keterangan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8 text-slate-500">Belum ada Pemakaian terverifikasi tahun {{ $tahun }} utk {{ $opd->nama }}{{ $unitKerjaTerpilih ? ' — UPT ' . $unitKerjaTerpilih->nama : '' }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
