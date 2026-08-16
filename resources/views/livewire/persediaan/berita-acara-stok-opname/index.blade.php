<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Stok Opname</h2>
                <p class="text-xs text-white/75 leading-tight truncate">{{ $opd?->nama }}{{ auth()->user()->unitKerjaScopeId() ? ' (UPT)' : '' }} -- Hitung fisik gudang vs sistem</p>
            </div>
        </div>
        @if($opd)
            <select wire:model.live="tahun" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                @foreach($tahunList as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm">Data OPD tidak ditemukan.</div>
    @elseif($sesi && $sesi->status_persetujuan === 'ditolak')
        {{-- Banner alasan penolakan -- MENONJOL, dikonfirmasi user harus jelas kelihatan. --}}
        <div class="rounded-xl border border-red-300 bg-red-50 px-5 py-4 mb-4 flex items-start gap-3">
            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <div class="min-w-0">
                <p class="text-sm font-bold text-red-700">Stok Opname Ditolak Super Admin -- Perlu Direvisi</p>
                <p class="text-sm text-red-600 mt-0.5">{{ $sesi->alasan_penolakan }}</p>
                <p class="text-xs text-red-500 mt-1">Ditolak {{ $sesi->ditolak_pada?->format('d/m/Y H:i') }} oleh {{ $sesi->ditolakOleh?->username }} -- silakan koreksi data Fisik yang bersangkutan, lalu Tutup kembali.</p>
            </div>
        </div>
    @endif

    @if($opd)
        @if(! $sesi)
            @if($periode['aktif'])
                <div class="card-simbape p-8 text-center">
                    <svg class="w-10 h-10 text-primary mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4"></path></svg>
                    <h3 class="text-base font-bold text-slate-800 mb-1">Belum Ada Stok Opname Tahun {{ $tahun }}</h3>
                    <p class="text-sm text-slate-500 max-w-md mx-auto mb-4">Klik tombol di bawah utk membuka -- semua barang yang bertransaksi tahun {{ $tahun }} akan tampil otomatis, siap diisi kolom Fisik. Pengurus Barang + Pangkat/Golongan diambil otomatis dari Data Pengurus Pekerjaan (sinkron apisimak).</p>
                    <button wire:click="bukaStokOpname" class="btn-primary px-6 flex items-center gap-2 mx-auto" wire:loading.attr="disabled" wire:target="bukaStokOpname">
                        <x-spinner target="bukaStokOpname" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="bukaStokOpname">Buka Stok Opname</span>
                        <span wire:loading wire:target="bukaStokOpname">Membuka...</span>
                    </button>
                </div>
            @else
                {{-- Banner Terkunci -- gaya sama persis contoh user (ikon gembok + amber). --}}
                <div class="rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-amber-800">Stok Opname Terkunci:</p>
                        @if($periode['alasan'] === 'belum_diatur')
                            <p class="text-sm text-amber-700">Periode Stok Opname tahun {{ $tahun }} belum diatur Super Admin.</p>
                        @elseif($periode['alasan'] === 'ditutup_manual')
                            <p class="text-sm text-amber-700">Periode Stok Opname tahun {{ $tahun }} ditutup manual oleh Super Admin.</p>
                        @elseif($periode['alasan'] === 'belum_mulai')
                            <p class="text-sm text-amber-700">Periode Stok Opname tahun {{ $tahun }} akan dibuka tanggal {{ \Carbon\Carbon::parse($periode['mulai'])->format('d/m/Y') }}.</p>
                        @else
                            <p class="text-sm text-amber-700">Batas waktu Stok Opname tahun {{ $tahun }} sudah berakhir pada tanggal {{ \Carbon\Carbon::parse($periode['selesai'])->format('d/m/Y') }} 23:59.</p>
                        @endif
                    </div>
                </div>
            @endif
        @else
            @php $editable = $sesi->status === 'buka'; @endphp
            <div class="card-simbape mb-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-slate-500">No Transaksi</p>
                        <p class="text-sm font-mono font-semibold text-slate-800">{{ $sesi->no_transaksi }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Tanggal Opname</p>
                        <p class="text-sm font-medium text-slate-800">{{ $sesi->tgl_opname?->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Pengurus Barang</p>
                        <p class="text-sm font-medium text-slate-800">{{ $sesi->pengurusBarang?->nama }}</p>
                        @if($sesi->pangkat_golongan)
                            <p class="text-xs text-slate-500">{{ $sesi->pangkat_golongan }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Status</p>
                        @if($editable)
                            <span class="badge-warning">Buka</span>
                        @else
                            <span class="badge-success">Tutup -- Disetujui</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="exportExcel({{ $sesi->id }})" class="btn-ghost flex items-center gap-2" wire:loading.attr="disabled" wire:target="exportExcel({{ $sesi->id }})">
                            <x-spinner target="exportExcel({{ $sesi->id }})" class="w-4 h-4" />
                            <svg wire:loading.remove wire:target="exportExcel({{ $sesi->id }})" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H8a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v11a2 2 0 01-2 2z"></path></svg>
                            <span wire:loading.remove wire:target="exportExcel({{ $sesi->id }})">Export Excel</span>
                            <span wire:loading wire:target="exportExcel({{ $sesi->id }})">Mengekspor...</span>
                        </button>
                        @if($editable)
                            <button type="button" @click="confirmHapus('Tutup Stok Opname ini? Stok gudang akan disesuaikan mengikuti hasil fisik.').then(ok => ok && $wire.call('tutup', {{ $sesi->id }}))" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="tutup({{ $sesi->id }})">
                                <x-spinner target="tutup({{ $sesi->id }})" class="w-4 h-4" />
                                <span wire:loading.remove wire:target="tutup({{ $sesi->id }})">Tutup</span>
                                <span wire:loading wire:target="tutup({{ $sesi->id }})">Menutup...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-simbape">
                <div class="overflow-x-auto rounded-lg border border-bg-elevated max-h-[65vh] overflow-y-auto">
                    <table class="table-simbape w-full text-xs">
                        <thead class="sticky top-0 bg-white z-10">
                            <tr>
                                <th>Jenis</th>
                                <th>Nama Barang</th>
                                <th class="text-center">Satuan</th>
                                <th class="text-right">Komputer</th>
                                <th class="text-right w-28">Fisik</th>
                                <th class="text-right">Lebih</th>
                                <th class="text-right">Kurang</th>
                                <th class="text-right">Harga Satuan</th>
                                <th class="text-right">Jumlah Harga</th>
                                <th>Keterangan</th>
                                @if($editable)<th class="text-center w-16">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sesi->item as $it)
                                @php
                                    $fisik = (float) ($fisikValues[$it->id] ?? 0);
                                    $buku = (float) $it->sisa_buku;
                                    $lebih = max(0, $fisik - $buku);
                                    $kurang = max(0, $buku - $fisik);
                                @endphp
                                <tr>
                                    <td class="text-slate-600">{{ $it->barang?->jenisBarang?->nama }}</td>
                                    <td class="text-slate-800 font-medium">{{ $it->barang?->nama }}</td>
                                    <td class="text-center text-slate-600">{{ $it->barang?->satuan }}</td>
                                    <td class="text-right font-mono text-slate-700">{{ rtrim(rtrim(number_format($buku, 2, ',', '.'), '0'), ',') }}</td>
                                    <td class="text-right">
                                        @if($editable)
                                            <input type="number" step="0.01" wire:model="fisikValues.{{ $it->id }}" class="form-input !py-1 text-right font-mono">
                                        @else
                                            <span class="font-mono">{{ rtrim(rtrim(number_format($fisik, 2, ',', '.'), '0'), ',') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono {{ $lebih > 0 ? 'text-emerald-600 font-semibold' : 'text-slate-400' }}">{{ $lebih > 0 ? rtrim(rtrim(number_format($lebih, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                    <td class="text-right font-mono {{ $kurang > 0 ? 'text-red-500 font-semibold' : 'text-slate-400' }}">{{ $kurang > 0 ? rtrim(rtrim(number_format($kurang, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                    <td class="text-right font-mono text-slate-700">{{ number_format($it->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="text-right font-mono text-slate-800">{{ number_format($fisik * $it->harga_satuan, 0, ',', '.') }}</td>
                                    <td>
                                        @if($editable)
                                            <input type="text" wire:model="keteranganValues.{{ $it->id }}" class="form-input !py-1">
                                        @else
                                            <span class="text-slate-500">{{ $it->keterangan }}</span>
                                        @endif
                                    </td>
                                    @if($editable)
                                        <td class="text-center">
                                            {{-- Tombol Simpan eksplisit per baris -- dikoreksi user
                                                 2026-08-16 ("baiknya pake tombol aja; lebih pasti"),
                                                 ganti dari autosave debounce. --}}
                                            <button type="button" wire:click="simpanBaris({{ $it->id }})" class="p-1.5 rounded bg-primary/10 text-primary hover:bg-primary/20 transition-colors" wire:loading.attr="disabled" wire:target="simpanBaris({{ $it->id }})" title="Simpan baris ini">
                                                <x-spinner target="simpanBaris({{ $it->id }})" class="w-4 h-4" />
                                                <svg wire:loading.remove wire:target="simpanBaris({{ $it->id }})" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center py-8 text-slate-500">Tidak ada barang.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>
