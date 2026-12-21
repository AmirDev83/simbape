<div>
    @if(! $hanyaModal)
    {{-- Banner header -- pola sama persis RKA (biru primary, bukan teal). --}}
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17h6m-6-4h6m-6-4h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Pengadaan</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Order Barang &amp; rantai dokumen serah terima, per OPD/UPT</p>
            </div>
        </div>
        @if($opd)
            <div class="flex items-center gap-2 flex-wrap">
                <select wire:model.live="tahunAnggaran" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
                @if($this->izinkan('boleh_tambah'))
                    <button wire:click="$dispatch('buka-order', { opdId: {{ (int) $opd->id }}, unitKerjaId: {{ $unitKerjaId ? (int) $unitKerjaId : 'null' }} })" class="rounded-lg bg-white text-primary hover:bg-white/90 text-sm font-semibold px-3.5 py-2 flex items-center gap-2 shrink-0 transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed" @disabled(! $ppkAda)>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Order Barang
                    </button>
                @endif
            </div>
        @endif
    </div>

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if($opd && ! $ppkAda)
        <div class="mb-4 px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800 flex flex-wrap items-center justify-between gap-2">
            <span><strong>PPTK belum ditetapkan</strong> untuk OPD/UPT ini, jadi Order Barang belum bisa dibuat.</span>
            <a href="{{ route('persediaan.data-pengurus-pekerjaan.index', array_filter(['opdId' => $opdId, 'unitKerjaId' => $unitKerjaId])) }}" wire:navigate class="font-semibold underline">Isi di Data Pengurus Pekerjaan</a>
        </div>
    @endif

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm mt-4">Pilih OPD dulu di atas.</div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4 mt-4">
            <x-stat-card color="info" :label="'Total Order ' . $tahunAnggaran" :value="(string) $jumlahTotal" caption="Seluruh Order tahun ini">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17h6m-6-4h6m-6-4h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="warning" label="Sedang Berjalan" :value="(string) $jumlahBerjalan" caption="Belum sampai tahap 7">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" label="Selesai" :value="(string) $jumlahSelesai" caption="BAP Penyerahan Barang kelar">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="danger" label="Dibatalkan" :value="(string) $jumlahDibatalkan" caption="Tidak dihitung ke sisa pagu">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="bg-gradient-to-br from-white/90 to-white/40 backdrop-blur-2xl border border-white/60 rounded-2xl p-3 shadow-[0_12px_40px_rgb(0,0,0,0.06)] relative overflow-hidden">
            <div class="px-2 pt-1 pb-3 flex flex-wrap items-stretch gap-3">
                <div class="relative flex-1 min-w-[16rem]">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.500ms="cari" type="text" class="form-input pl-10" placeholder="Cari No Order/Pesanan, rekanan, kegiatan...">
                </div>
                <select wire:model.live="statusFilter" class="form-input w-auto">
                    <option value="">Semua Status</option>
                    @foreach($statusLabel as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                @if($opd && $this->izinkan('boleh_ekspor'))
                    <button type="button" wire:click="exportExcel" class="inline-flex items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-100" wire:loading.attr="disabled" wire:target="exportExcel">
                        <x-spinner target="exportExcel" class="w-4 h-4" />
                        <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M5 19h14"></path></svg>
                        Export Excel
                    </button>
                @endif
            </div>
            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>No Pesanan</th>
                            <th>RKA / Kegiatan</th>
                            <th>Rekanan</th>
                            <th class="text-center">Item</th>
                            <th class="text-right">Nilai</th>
                            <th class="text-center">Status</th>
                            <th class="text-center w-35">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $p)
                            @php
                                $nilaiOrder = $p->item->sum('subtotal') ?? 0;
                                $badgeClass = match($p->status) {
                                    'selesai' => 'badge-success',
                                    'dibatalkan' => 'badge-danger',
                                    default => 'badge-info',
                                };
                                $tahapLanjut = $p->tahapBerikutnya();
                            @endphp
                            {{-- BUKAN lagi wire:click di <tr> -- klik sembarang di
                                 baris dulu langsung buka modal, dikoreksi user
                                 2026-08-15 (bandingkan dgn RKA yg per-kolom).
                                 Sekarang cuma kolom Item/Status/Aksi yg bisa
                                 dibuka, kolom lain (No Pesanan/RKA/Rekanan/Nilai)
                                 murni teks. --}}
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-slate-700">
                                    <span class="text-sm font-medium">{{ $p->no_pesanan }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $p->tgl_pesanan?->format('d/m/Y') }}</span>
                                </td>
                                <td class="text-slate-700 text-xs">
                                    <span class="font-mono">{{ $p->rencanaAnggaran?->no_rka }}</span><br>
                                    {{ $p->rencanaAnggaran?->subKegiatan?->nama }}
                                </td>
                                <td class="text-slate-700 text-xs">{{ $p->rekanan?->nama_perusahaan }}</td>
                                <td class="text-center">
                                    <button type="button" wire:click="lihatDetail({{ $p->id }})" class="badge-status bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100" title="Lihat rincian barang">{{ $p->item->count() }} Item</button>
                                </td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($nilaiOrder, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    {{-- Selesai = tahap 7 kelar, terkunci total (gak
                                         ada lagi yg bisa diproses/diubah) -- cukup
                                         icon gembok, teks panjang "BAP Penyerahan
                                         Barang (Selesai)" berlebihan (dikoreksi user
                                         2026-08-15). Status lain tetap teks. --}}
                                    @if($p->status === 'selesai')
                                        <button type="button" wire:click="lihatDetail({{ $p->id }})" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200 hover:bg-emerald-100 transition-colors" title="Selesai -- terkunci">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                            Selesai
                                        </button>
                                    @else
                                        <button type="button" wire:click="lihatDetail({{ $p->id }})" class="{{ $badgeClass }}" title="Lihat detail proses">{{ $statusLabel[$p->status] ?? $p->status }}</button>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($tahapLanjut)
                                            <button wire:click="bukaTahapForm({{ $p->id }})" class="btn-primary !py-1.5 !px-2.5 text-xs flex items-center gap-1" wire:loading.attr="disabled" wire:target="bukaTahapForm({{ $p->id }})" title="Lanjut ke {{ $statusLabel[$tahapLanjut] }}">
                                                <x-spinner target="bukaTahapForm({{ $p->id }})" class="w-3.5 h-3.5" />
                                                <span wire:loading.remove wire:target="bukaTahapForm({{ $p->id }})">Proses</span>
                                            </button>
                                            @if($this->izinkan('boleh_hapus'))
                                                <button @click="confirmHapus('Batalkan Order ' + @js($p->no_order) + '? Kuantitas yang sudah dipesan akan dikembalikan ke RKA.').then(ok => ok && $wire.call('batalkan', {{ $p->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Batalkan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </button>
                                            @endif
                                        @elseif($p->status === 'selesai')
                                            @if($this->izinkan('boleh_ubah'))
                                                <button type="button" @click="konfirmasi(@js('Buka kunci Order ' . $p->no_pesanan . '? Order kembali ke tahap sebelum BAP Penyerahan. Stok tidak berubah.'), 'Ya, Buka Kunci', 'Batal').then(ok => ok && $wire.call('bukaKunci', {{ $p->id }}))" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded text-xs font-semibold whitespace-nowrap bg-amber-500/10 text-amber-600 hover:bg-amber-500/20 transition-colors" title="Buka kunci bila ada kesalahan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"></path></svg>
                                                    Buka Kunci
                                                </button>
                                            @endif
                                        @else
                                            <button wire:click="lihatDetail({{ $p->id }})" class="btn-ghost !py-1.5 !px-2.5 text-xs">Lihat</button>
                                        @endif
                                        @if($p->status !== 'dibatalkan')
                                            <button type="button" wire:click="bukaCetak({{ $p->id }})" class="p-1.5 rounded bg-primary/10 text-primary hover:bg-primary/20 transition-colors" title="Cetak dokumen">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-slate-500 text-sm py-8">Belum ada Order Barang di tahun {{ $tahunAnggaran }}. Klik "Tambah Order Barang" utk mulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($daftar->hasPages())
                <div class="mt-3 px-1">{{ $daftar->links() }}</div>
            @endif
        </div>
    @endif

    <livewire:persediaan.pengadaan.form-order />
    @endif

    {{-- ═══ Modal Detail (rekap 6 tahap + tombol Proses Selanjutnya) ═══ --}}
    <div wire:key="pengadaan-detail-modal" x-data="{ show: @entangle('detailModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-5xl my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight truncate">{{ $selected?->rencanaAnggaran?->subKegiatan?->nama ?? $selected?->rencanaAnggaran?->no_rka }}</h3>
                    <p class="text-xs text-white/75 leading-tight truncate">{{ $selected?->no_pesanan }} · {{ $selected?->tgl_pesanan?->format('d/m/Y') }} <span class="font-mono">({{ $selected?->no_order }})</span></p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            @if($selected)
                {{-- 2 kolom -- kiri progress 7 tahap (fokus utama panel ini),
                     kanan konteks+rincian barang -- pola sama dgn modal
                     Tambah, supaya gak numpuk 1 kolom panjang begitu barang
                     atau tahapnya banyak (dikoreksi user 2026-08-15). --}}
                <div class="p-6 grid md:grid-cols-2 gap-6 max-h-[70vh] overflow-y-auto">
                    {{-- Kolom kiri: konteks + rincian barang --}}
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-600 bg-slate-50 border border-bg-elevated rounded-lg p-3">
                            <p>Rekanan: <span class="font-medium text-slate-800">{{ $selected->rekanan?->nama_perusahaan }}</span></p>
                            <p>PPTK: <span class="font-medium text-slate-800">{{ $selected->pptk?->nama }}</span></p>
                            <p>Jenis: <span class="font-medium text-slate-800">{{ ucfirst($selected->jenis) }}</span></p>
                            <p>Nilai: <span class="font-mono font-medium text-slate-800">Rp {{ number_format($selected->item->sum('subtotal'), 0, ',', '.') }}</span></p>
                        </div>

                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400 font-semibold mb-1.5">Rincian Barang</p>
                            <div class="border border-bg-elevated rounded-lg divide-y divide-bg-elevated max-h-80 overflow-y-auto">
                                @foreach($selected->item as $it)
                                    <div class="p-2.5">
                                        <p class="text-sm text-slate-700">{{ $it->barang?->nama }}</p>
                                        <p class="text-xs text-slate-500">{{ rtrim(rtrim(number_format($it->kuantitas, 2, ',', '.'), '0'), ',') }} {{ $it->barang?->satuan }} × Rp {{ number_format($it->harga_satuan, 0, ',', '.') }} = <span class="font-mono font-medium text-slate-700">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</span></p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Kolom kanan: checklist 7 tahap -- SEJAJAR tombol "Proses
                         Selanjutnya" di footer (kolom kanan juga), dikoreksi
                         user 2026-08-15. Pola checklist mengikuti referensi
                         "Rincian Proses Pesanan Barang". --}}
                    <div>
                        @php
                            $urutanTahap = \App\Models\PesananBarang::STATUS_URUTAN;
                            $indeksSekarang = array_search($selected->status, $urutanTahap, true);
                            if ($selected->status === 'dibatalkan') { $indeksSekarang = -1; }
                            $tahapBolehDiedit = ['rekanan', 'pembelian', 'surat_tugas', 'bap_hasil', 'bap_serah_terima'];
                        @endphp
                        <div class="border border-bg-elevated rounded-lg overflow-hidden">
                            @foreach($urutanTahap as $i => $tahapKey)
                                @php $selesai = $indeksSekarang !== false && $i <= $indeksSekarang; @endphp
                                <div class="p-3 flex items-start gap-3 {{ $i > 0 ? 'border-t border-bg-elevated' : '' }} {{ $selesai ? 'bg-white' : 'bg-slate-50/60' }}">
                                    <div class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 {{ $selesai ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-400' }}">
                                        @if($selesai)
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                        @else
                                            <span class="text-[10px] font-bold">{{ $i + 1 }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium {{ $selesai ? 'text-slate-800' : 'text-slate-400' }}">{{ $statusLabel[$tahapKey] }}</p>
                                        @if($selesai)
                                            <p class="text-xs text-slate-500">
                                                @switch($tahapKey)
                                                    @case('dipesan') No {{ $selected->no_pesanan }} -- {{ $selected->tgl_pesanan?->format('d/m/Y') }} @break
                                                    @case('rekanan') No {{ $selected->no_spmk }} -- {{ $selected->tgl_spmk?->format('d/m/Y') }} @break
                                                    @case('pembelian') No {{ $selected->no_pembelian }} -- {{ $selected->tgl_pembelian?->format('d/m/Y') }} @break
                                                    @case('surat_tugas') No {{ $selected->no_surat_tugas }} -- {{ $selected->tgl_surat_tugas?->format('d/m/Y') }} @break
                                                    @case('bap_hasil') No {{ $selected->no_baphp }} -- {{ $selected->tgl_baphp?->format('d/m/Y') }} @break
                                                    @case('bap_serah_terima') No {{ $selected->no_bastb }} -- {{ $selected->tgl_bastb?->format('d/m/Y') }} @break
                                                    @case('selesai') No {{ $selected->no_bapeb }} -- {{ $selected->tgl_bapeb?->format('d/m/Y') }} -- diserahkan ke {{ $selected->pptk?->nama }} (PPTK) @break
                                                @endswitch
                                            </p>
                                        @endif
                                    </div>
                                    {{-- Koreksi tahap 2-6 -- MURNI administratif (nomor
                                         surat+tanggal), tidak menyentuh guard pagu/
                                         kuantitas, dikonfirmasi user 2026-08-15.
                                         Tahap 1 & 7 SENGAJA tidak dapat tombol ini,
                                         tetap terkunci total. --}}
                                    {{-- Cetak & Ubah sebaris di kanan; lebar kolom Ubah tetap supaya "Cetak" rata. --}}
                                    @if($selesai)
                                        <div class="flex items-center justify-end gap-3 shrink-0">
                                            @foreach(\App\Support\DokumenPengadaan::DAFTAR as $kode => [$namaDok, $tahapDok])
                                                @if($tahapDok === $tahapKey)
                                                    <a href="{{ route('persediaan.pengadaan.cetak', [$selected->id, $kode]) }}" target="_blank" title="Cetak {{ $namaDok }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors whitespace-nowrap">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                                        {{ ['bap-hasil' => 'BA', 'surat-tugas-penyerahan' => 'Surat Tugas'][$kode] ?? 'Cetak' }}
                                                    </a>
                                                @endif
                                            @endforeach
                                            <span class="w-8 text-right">
                                                @if(in_array($tahapKey, $tahapBolehDiedit, true))
                                                    <button type="button" wire:click="bukaEditTahap({{ $selected->id }}, '{{ $tahapKey }}')" class="text-xs text-primary hover:text-primary-hover font-medium" wire:loading.attr="disabled" wire:target="bukaEditTahap({{ $selected->id }}, '{{ $tahapKey }}')">Ubah</button>
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if($selected->status === 'dibatalkan')
                            <div class="mt-3 p-3 rounded-lg bg-red-500/10 border border-red-500/20 text-sm text-red-600">Order ini dibatalkan pada {{ $selected->dibatalkan_pada?->format('d/m/Y H:i') }} oleh {{ $selected->dibatalkanOleh?->username }}.</div>
                        @endif
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-bg-elevated flex flex-wrap justify-between items-center gap-3 bg-slate-50 rounded-b-xl">
                    <div class="flex items-center gap-2">
                        {{-- Cetak & Kwitansi disembunyikan utk Order `dibatalkan` --
                             tidak ada dokumen sah utk dicetak/dibayar dari Order
                             yang sudah batal (dikoreksi user 2026-08-15). --}}
                        @unless($selected->status === 'dibatalkan')
                            <a href="{{ route('persediaan.pengadaan.cetak', [$selected->id, 'semua']) }}" target="_blank" class="px-3 py-2 text-sm font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors flex items-center gap-1.5" title="Semua dokumen yang sudah diproses, 1 file">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                Cetak Semua
                            </a>
                            @if($this->izinkan('boleh_ubah'))
                                <button type="button" wire:click="bukaKwitansi({{ $selected->id }})" class="px-3 py-2 text-sm font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                    Cetak Kwitansi
                                </button>
                            @else
                                <a href="{{ route('persediaan.pengadaan.cetak', [$selected->id, 'kwitansi']) }}" target="_blank" class="px-3 py-2 text-sm font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                    Cetak Kwitansi
                                </a>
                            @endif
                                                    @endunless
                        @if(! in_array($selected->status, ['selesai', 'dibatalkan']) && $this->izinkan('boleh_hapus'))
                            <button type="button" @click="confirmHapus('Batalkan Order ' + @js($selected->no_order) + '? Kuantitas yang sudah dipesan akan dikembalikan ke RKA.').then(ok => ok && $wire.call('batalkan', {{ $selected->id }}))" class="btn-ghost text-sm text-red-500 hover:text-red-600">Batalkan</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="show = false" class="btn-ghost">Tutup</button>
                        @if($selected->tahapBerikutnya())
                            <button type="button" wire:click="bukaTahapForm({{ $selected->id }})" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="bukaTahapForm({{ $selected->id }})">
                                <x-spinner target="bukaTahapForm({{ $selected->id }})" class="w-4 h-4" />
                                Proses Selanjutnya
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ Modul cetak dokumen ═══ --}}
    <div x-data="{ show: @entangle('cetakModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg animate-fade-in flex flex-col max-h-[88vh]">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-white leading-tight">Cetak Dokumen</h3>
                    <p class="text-xs text-white/75 leading-tight">No Pesanan {{ $pesananCetak?->no_pesanan }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
            </div>
            @if($pesananCetak)
                <div class="overflow-y-auto divide-y divide-bg-elevated">
                    @foreach(\App\Support\DokumenPengadaan::DAFTAR as $kode => [$namaDok, $tahapDok])
                        <div class="px-5 py-2.5 flex items-center justify-between gap-3">
                            @if(\App\Support\DokumenPengadaan::tersedia($pesananCetak, $kode))
                                <span class="text-sm text-slate-800">{{ $loop->iteration }}. {{ $namaDok }}</span>
                                <a href="{{ route('persediaan.pengadaan.cetak', [$pesananCetak->id, $kode]) }}" target="_blank" class="py-1 px-2.5 text-xs font-medium rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                    Cetak
                                </a>
                            @else
                                <span class="text-sm text-slate-400">{{ $loop->iteration }}. {{ $namaDok }}</span>
                                <span class="text-xs text-slate-400">{{ $kode === 'kwitansi' ? 'tidak tersedia' : 'belum diproses' }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="px-5 py-3 border-t border-bg-elevated bg-slate-50 rounded-b-xl flex justify-end gap-3">
                    <button type="button" @click="show = false" class="btn-ghost">Tutup</button>
                    <a href="{{ route('persediaan.pengadaan.cetak', [$pesananCetak->id, 'semua']) }}" target="_blank" class="btn-primary inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Cetak Semua (1 file)
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ Modal tahap 2-7 (kontekstual, 1 modal isinya beda2 sesuai $tahapAktif) ═══ --}}
    <div wire:key="pengadaan-tahap-modal-{{ $tahapAktif }}" x-data="{ show: @entangle('tahapModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">{{ $editMode ? 'Ubah' : '' }} {{ $statusLabel[$tahapAktif] ?? '' }}</h3>
                    {{-- No Pesanan + Tanggal (manual, dari tahap 1) -- BUKAN No
                         Order (auto-generate sistem, murni internal), dikoreksi
                         user 2026-08-15. Berlaku sama utk semua tahap 2-7 krn
                         1 header dipakai bareng via $tahapAktif. --}}
                    <p class="text-xs text-white/75 leading-tight">{{ $editMode ? 'Koreksi data -- ' : '' }}No Pesanan {{ $selected?->no_pesanan }} · {{ $selected?->tgl_pesanan?->format('d/m/Y') }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="simpanTahap">
                <div class="p-6 space-y-4">
                    @switch($tahapAktif)
                        @case('rekanan')
                            <div class="p-3 rounded-lg bg-slate-50 border border-bg-elevated text-sm text-slate-600">
                                Rekanan: <span class="font-medium text-slate-800">{{ $selected?->rekanan?->nama_perusahaan }}</span><br>
                                Direktur: <span class="font-medium text-slate-800">{{ $selected?->rekanan?->nama_direktur }}</span><br>
                                Alamat: <span class="font-medium text-slate-800">{{ $selected?->rekanan?->alamat }}</span>
                            </div>
                            <div>
                                <label class="form-label">No SPMK *</label>
                                <input type="text" wire:model="noSpmk" class="form-input">
                                @error('noSpmk') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Tanggal SPMK *</label>
                                <input type="date" wire:model="tglSpmk" class="form-input">
                                @error('tglSpmk') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break

                        @case('pembelian')
                            <div>
                                <label class="form-label">No Pembelian *</label>
                                <input type="text" wire:model="noPembelian" class="form-input">
                                @error('noPembelian') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                <p class="text-xs text-slate-500 mt-1">Nomor ini jadi rujukan "Dokumen Faktur" di laporan Buku Penerimaan Barang.</p>
                            </div>
                            <div>
                                <label class="form-label">Tanggal Pembelian *</label>
                                <input type="date" wire:model="tglPembelian" class="form-input">
                                @error('tglPembelian') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break

                        @case('surat_tugas')
                            <div class="p-3 rounded-lg bg-slate-50 border border-bg-elevated">
                                <p class="text-xs text-slate-500 mb-2">Panitia Penerima Barang </p>
                                @forelse($panitiaAktif?->anggota ?? [] as $a)
                                    <p class="text-sm text-slate-700">{{ ucfirst($a->jabatan_panitia) }}: <span class="font-medium">{{ $a->pegawai?->nama }}</span></p>
                                @empty
                                    <p class="text-sm text-amber-600">Panitia belum ditetapkan.</p>
                                @endforelse
                            </div>
                            <div>
                                <label class="form-label">No Surat Tugas *</label>
                                <input type="text" wire:model="noSuratTugas" class="form-input">
                                @error('noSuratTugas') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Tanggal Surat Tugas *</label>
                                <input type="date" wire:model="tglSuratTugas" class="form-input">
                                @error('tglSuratTugas') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break

                        @case('bap_hasil')
                            <div>
                                <label class="form-label">No BAPHP *</label>
                                <input type="text" wire:model="noBaphp" class="form-input">
                                @error('noBaphp') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Tanggal BAPHP *</label>
                                <input type="date" wire:model="tglBaphp" class="form-input">
                                @error('tglBaphp') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">No Surat Tugas Penyerahan</label>
                                <input type="text" wire:model="noSuratTugasPenyerahan" class="form-input">
                                @error('noSuratTugasPenyerahan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break

                        @case('bap_serah_terima')
                            <div>
                                <label class="form-label">No BASTB *</label>
                                <input type="text" wire:model="noBastb" class="form-input">
                                @error('noBastb') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Tanggal BASTB *</label>
                                <input type="date" wire:model="tglBastb" class="form-input">
                                @error('tglBastb') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break

                        @case('selesai')
                            <div class="p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-sm text-emerald-700">Tahap terakhir -- kelengkapan administrasi. Stok gudang sudah bertambah sejak Order disimpan.</div>
                            {{-- Penerima = PPTK order; yang menyerahkan = Pengurus Barang.
                                 Keduanya otomatis. --}}
                            <div>
                                <label class="form-label">Diserahkan Kepada (Penerima)</label>
                                <div class="p-3 rounded-lg border border-bg-elevated bg-slate-50">
                                    <p class="text-xs text-slate-500">PPTK (otomatis)</p>
                                    <p class="text-sm font-medium text-slate-800">{{ $selected?->pptk?->nama ?? '⚠ Order ini belum punya PPTK' }}</p>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Yang Menyerahkan *</label>
                                <div class="flex items-center gap-3 p-3 rounded-lg border {{ $pengurusBarangAktif ? 'border-bg-elevated bg-slate-50' : 'border-amber-500/30 bg-amber-500/10' }}">
                                    <div class="w-9 h-9 rounded-full {{ $pengurusBarangAktif ? 'bg-primary/10 text-primary' : 'bg-amber-500/20 text-amber-600' }} flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs text-slate-500">Pengurus Barang <span class="text-slate-500">(otomatis)</span></p>
                                        @if($pengurusBarangAktif)
                                            <p class="text-sm font-medium text-slate-800 truncate">{{ $pengurusBarangAktif->pegawai?->nama }}</p>
                                        @else
                                            <p class="text-sm font-medium text-amber-700">⚠ Belum ditetapkan</p>
                                        @endif
                                    </div>
                                </div>
                                @error('penerimaPegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                @if($bolehTetapkanPengurus)
                                    @if(! $isiPengurus)
                                        <button type="button" wire:click="$set('isiPengurus', true)" class="mt-2 text-xs font-semibold text-primary hover:underline">{{ $pengurusBarangAktif ? 'Ganti Pengurus Barang' : '+ Tetapkan Pengurus Barang' }}</button>
                                    @else
                                        <div class="mt-2 p-3 rounded-lg border border-bg-elevated bg-slate-50 space-y-2">
                                            <div wire:key="pengurus-pilih-{{ $pegawaiPengurusList->count() }}-{{ $pengurusPegawaiId }}">
                                                <x-searchable-select wire-model="pengurusPegawaiId" :options="$pegawaiPengurusList" placeholder="Pilih pegawai"
                                                    :selected-label="optional($pegawaiPengurusList->firstWhere('id', (int) $pengurusPegawaiId))->nama"
                                                    empty-text="Belum ada pegawai di OPD/UPT ini." />
                                            </div>
                                            @error('pengurusPegawaiId') <span class="text-xs text-red-400 block">{{ $message }}</span> @enderror
                                            @if($pegawaiKeySeq && $selected)
                                                <livewire:shared.pilih-pegawai-opd.index :awal-opd-id="$selected->opd_id" :awal-unit-kerja-id="$selected->unit_kerja_id" wire:key="pengurus-pegawai-baru-{{ $pegawaiKeySeq }}" />
                                            @elseif($bolehTambahPegawai)
                                                <button type="button" wire:click="bukaPegawaiBaru" class="text-xs text-primary hover:underline">Belum ada di daftar? Tambah pegawai</button>
                                            @endif
                                            <div class="flex justify-end gap-2">
                                                <button type="button" wire:click="$set('isiPengurus', false)" class="btn-ghost !py-1.5 text-xs">Batal</button>
                                                <button type="button" wire:click="tetapkanPengurus" class="btn-primary !py-1.5 !px-3 text-xs" wire:loading.attr="disabled" wire:target="tetapkanPengurus">Tetapkan</button>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                            <div>
                                <label class="form-label">No BAPEB *</label>
                                <input type="text" wire:model="noBapeb" class="form-input">
                                @error('noBapeb') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Tanggal BAPEB *</label>
                                <input type="date" wire:model="tglBapeb" class="form-input">
                                @error('tglBapeb') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @break
                    @endswitch
                </div>
                <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanTahap">
                        <x-spinner target="simpanTahap" />
                        <span wire:loading.remove wire:target="simpanTahap">Simpan</span>
                        <span wire:loading wire:target="simpanTahap">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ Modal Kwitansi (paralel, tidak menggerbang status) ═══ --}}
    <div wire:key="pengadaan-kwitansi-modal" x-data="{ show: @entangle('kwitansiModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-md my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 9V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-2M9 3v18"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">Kwitansi</h3>
                    <p class="text-xs text-white/75 leading-tight">No BKU boleh dikosongkan</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            {{-- Tab dibuka dulu (saat klik) supaya tidak diblokir browser, alamat PDF diisi setelah tersimpan. --}}
            <form data-url="{{ $selectedId ? route('persediaan.pengadaan.cetak', [$selectedId, 'kwitansi']) : '' }}"
                @submit.prevent="const url = $el.dataset.url, tab = window.open('', '_blank'); $wire.simpanKwitansi().then(ok => { if (ok !== true) { tab?.close(); return; } if (tab) { tab.location = url } else { window.location = url } })">
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500">Kode Rekening, Diketahui/Dibayarkan Oleh, dan Yang Menerima otomatis ditarik dari RKA, Data Pejabat, dan Rekanan Order ini saat dicetak -- tidak perlu diisi ulang di sini. No BKU diisi bagian keuangan: isi bila sudah ada, atau langsung klik Cetak.</p>
                    <div>
                        <label class="form-label">No BKU <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" wire:model="noBku" class="form-input">
                        @error('noBku') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Tanggal BKU <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="date" wire:model="tglBku" class="form-input">
                        @error('tglBku') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanKwitansi">
                        <x-spinner target="simpanKwitansi" />
                        <span wire:loading.remove wire:target="simpanKwitansi">Cetak</span>
                        <span wire:loading wire:target="simpanKwitansi">Menyiapkan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
