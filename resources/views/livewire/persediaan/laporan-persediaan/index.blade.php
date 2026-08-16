<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Laporan Persediaan</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Mutasi tahunan: Saldo Awal &rarr; Masuk &rarr; Keluar &rarr; Saldo Akhir, per barang</p>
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
            <div class="mb-5">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="cari" type="text" class="form-input pl-10" placeholder="Cari nama barang...">
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full text-xs">
                    <thead>
                        <tr>
                            <th rowspan="2" class="align-bottom">Nama Barang</th>
                            <th rowspan="2" class="align-bottom text-center">Satuan</th>
                            <th colspan="2" class="text-center border-l border-bg-elevated">Saldo Awal Januari</th>
                            <th colspan="2" class="text-center border-l border-bg-elevated">Masuk/Pembelian (setahun)</th>
                            <th colspan="2" class="text-center border-l border-bg-elevated">Keluar/Pemakaian (setahun)</th>
                            <th colspan="2" class="text-center border-l border-bg-elevated">Saldo Akhir Desember</th>
                        </tr>
                        <tr>
                            <th class="text-right border-l border-bg-elevated">Qty</th>
                            <th class="text-right">Nilai (Rp)</th>
                            <th class="text-right border-l border-bg-elevated">Qty</th>
                            <th class="text-right">Nilai (Rp)</th>
                            <th class="text-right border-l border-bg-elevated">Qty</th>
                            <th class="text-right">Nilai (Rp)</th>
                            <th class="text-right border-l border-bg-elevated">Qty</th>
                            <th class="text-right">Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $s)
                            <tr>
                                <td class="text-slate-800 font-medium">{{ $s->nama_barang }}</td>
                                <td class="text-center text-slate-600">{{ $s->satuan }}</td>
                                <td class="text-right font-mono border-l border-bg-elevated">{{ rtrim(rtrim(number_format($s->qty_awal, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right font-mono">{{ number_format($s->nilai_awal, 0, ',', '.') }}</td>
                                <td class="text-right font-mono border-l border-bg-elevated text-emerald-600">{{ rtrim(rtrim(number_format($s->qty_masuk, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right font-mono text-emerald-600">{{ number_format($s->nilai_masuk, 0, ',', '.') }}</td>
                                <td class="text-right font-mono border-l border-bg-elevated text-red-500">{{ rtrim(rtrim(number_format($s->qty_keluar, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right font-mono text-red-500">{{ number_format($s->nilai_keluar, 0, ',', '.') }}</td>
                                <td class="text-right font-mono border-l border-bg-elevated font-semibold text-slate-800">{{ rtrim(rtrim(number_format($s->qty_akhir, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right font-mono font-semibold text-slate-800">{{ number_format($s->nilai_akhir, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-8 text-slate-500">Belum ada mutasi persediaan tahun {{ $tahun }} utk {{ $opd->nama }}{{ $unitKerjaTerpilih ? ' — UPT ' . $unitKerjaTerpilih->nama : '' }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
