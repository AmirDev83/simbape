<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Stok Opname -- Tinjauan Super Admin</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Semua OPD/UPT yang pernah membuka Stok Opname, lintas OPD</p>
            </div>
        </div>
        <select wire:model.live="tahun" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
            @foreach($tahunList as $t)
                <option value="{{ $t }}">{{ $t }}</option>
            @endforeach
        </select>
    </div>

    <div class="card-simbape">
        <div class="mb-5" wire:key="filter-opd-{{ $filterOpdId }}">
            <label class="form-label">OPD</label>
            <x-searchable-select
                wire-model="filterOpdId"
                :options="collect([(object) ['id' => '', 'nama' => 'Semua OPD']])->concat($opds)"
                placeholder="Semua OPD"
                :selected-label="$opds->firstWhere('id', $filterOpdId)?->nama" />
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>OPD/UPT</th>
                        <th>Pengurus Barang</th>
                        <th class="text-center">Item</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Persetujuan</th>
                        <th class="text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftar as $s)
                        <tr>
                            <td class="text-slate-700 text-sm font-mono">{{ $s->no_transaksi }}</td>
                            <td class="text-slate-700 text-xs">{{ $s->opd?->nama }}{{ $s->unitKerja ? ' -- ' . $s->unitKerja->nama : '' }}</td>
                            <td class="text-slate-700 text-xs">{{ $s->pengurusBarang?->nama }}</td>
                            <td class="text-center text-slate-600 text-xs">{{ $s->item_count }}</td>
                            <td class="text-center">
                                @if($s->status === 'buka')
                                    <span class="badge-warning">Buka</span>
                                @else
                                    <span class="badge-success">Tutup</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($s->status_persetujuan === 'ditolak')
                                    <span class="badge-danger">Ditolak</span>
                                @else
                                    <span class="badge-status bg-slate-50 text-slate-600 border-slate-200">Disetujui</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button wire:click="lihatDetail({{ $s->id }})" class="btn-ghost !py-1.5 !px-2.5 text-xs">Detail</button>
                                    <button wire:click="exportExcel({{ $s->id }})" class="!py-1.5 !px-2.5 text-xs rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors font-medium" wire:loading.attr="disabled" wire:target="exportExcel({{ $s->id }})" title="Export Excel">
                                        <x-spinner target="exportExcel({{ $s->id }})" class="w-3.5 h-3.5" />
                                        <span wire:loading.remove wire:target="exportExcel({{ $s->id }})">Excel</span>
                                    </button>
                                    @if($s->status === 'tutup' && $s->status_persetujuan !== 'ditolak')
                                        <button wire:click="bukaTolak({{ $s->id }})" class="!py-1.5 !px-2.5 text-xs rounded-lg bg-red-500/10 text-red-500 hover:bg-red-500/20 transition-colors font-medium">Tolak</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-500 text-sm py-8">Belum ada OPD/UPT yang membuka Stok Opname tahun {{ $tahun }}. Stok Opname diisi oleh operator OPD/UPT: menu Laporan &gt; Stok Opname &gt; tombol Buka Stok Opname.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($daftar->hasPages())
            <div class="mt-3 px-1">{{ $daftar->links() }}</div>
        @endif
    </div>

    {{-- ═══ Modal Detail + Tolak ═══ --}}
    <div wire:key="stok-opname-detail-{{ $detailId ?? 'kosong' }}" x-data="{ show: @entangle('isDetailOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-5xl my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">Detail Stok Opname</h3>
                    <p class="text-xs text-white/75 leading-tight truncate">{{ $detail?->no_transaksi }} -- {{ $detail?->opd?->nama }}{{ $detail?->unitKerja ? ' -- ' . $detail->unitKerja->nama : '' }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            @if($detail)
                <div class="p-5 max-h-[65vh] overflow-y-auto">
                    <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                        <table class="table-simbape w-full text-xs">
                            <thead>
                                <tr>
                                    <th>Nama Barang</th>
                                    <th class="text-center">Satuan</th>
                                    <th class="text-right">Komputer</th>
                                    <th class="text-right">Fisik</th>
                                    <th class="text-right">Selisih</th>
                                    <th class="text-right">Harga Satuan</th>
                                    <th class="text-right">Harga Total</th>
                                    <th>Ket</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($detail->item as $it)
                                    <tr>
                                        <td class="text-slate-800 font-medium">{{ $it->barang?->nama }}</td>
                                        <td class="text-center text-slate-600">{{ $it->barang?->satuan }}</td>
                                        <td class="text-right font-mono">{{ rtrim(rtrim(number_format($it->sisa_buku, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="text-right font-mono">{{ rtrim(rtrim(number_format($it->sisa_fisik, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="text-right font-mono font-semibold {{ $it->selisih > 0 ? 'text-emerald-600' : ($it->selisih < 0 ? 'text-red-500' : 'text-slate-400') }}">{{ $it->selisih > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($it->selisih, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="text-right font-mono">{{ number_format($it->harga_satuan, 0, ',', '.') }}</td>
                                        <td class="text-right font-mono">{{ number_format($it->harga_total, 0, ',', '.') }}</td>
                                        <td class="text-slate-500">{{ $it->keterangan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($detail->status_persetujuan === 'ditolak')
                        <div class="mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-600">
                            <span class="font-semibold">Sudah pernah ditolak:</span> {{ $detail->alasan_penolakan }}
                            <span class="block text-xs text-red-500 mt-1">{{ $detail->ditolak_pada?->format('d/m/Y H:i') }} oleh {{ $detail->ditolakOleh?->username }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                <button type="button" @click="show = false" class="btn-ghost">Tutup</button>
            </div>
        </div>
    </div>

    {{-- ═══ Modal Tolak (terpisah, hanya alasan) ═══ --}}
    <div wire:key="stok-opname-tolak-{{ $tolakId ?? 'kosong' }}" x-data="{ show: @entangle('isTolakOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-md my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-red-500 to-red-600">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">Tolak Stok Opname</h3>
                    <p class="text-xs text-white/75 leading-tight truncate">{{ $tolakSesi?->no_transaksi }} -- {{ $tolakSesi?->opd?->nama }}{{ $tolakSesi?->unitKerja ? ' -- ' . $tolakSesi->unitKerja->nama : '' }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6">
                <label class="form-label">Alasan Penolakan <span class="text-xs text-slate-500 font-normal">(wajib diisi)</span></label>
                <textarea wire:model="alasanTolak" rows="3" class="form-input" placeholder="Jelaskan barang/bagian mana yang perlu direvisi..."></textarea>
                @error('alasanTolak') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                @if($tolakId)
                    <button type="button" wire:click="tolak({{ $tolakId }})" class="btn-primary !bg-red-500 hover:!bg-red-600 flex items-center gap-2" wire:loading.attr="disabled" wire:target="tolak({{ $tolakId }})">
                        <x-spinner target="tolak({{ $tolakId }})" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="tolak({{ $tolakId }})">Tolak</span>
                        <span wire:loading wire:target="tolak({{ $tolakId }})">Menolak...</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
