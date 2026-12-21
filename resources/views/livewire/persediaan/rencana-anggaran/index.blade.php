<div>
    {{-- Banner header -- gabung judul halaman + (kalau OPD sudah kepilih)
         filter Tahun + tombol aksi jadi 1 baris (2026-08-10, susulan),
         gantikan 2 blok terpisah (judul + baris filter/tombol) yg makan
         tempat vertikal lebih banyak. Warna SENGAJA biru `primary` (SAMA
         dgn header modal di halaman ini), BUKAN teal -- teal dikunci cuma
         buat sidebar (aturan lama), biar konsisten dgn modal Tambah/Edit &
         Detail Barang yg udah lebih dulu pakai banner biru ini.

         Hack margin negatif `-mt-*` yg dulu di sini (v3.52, scope RKA doang)
         SUDAH DIHAPUS (v3.53) -- jarak ke topbar sekarang dirapikan GLOBAL
         lewat padding-atas `<main>` (`layouts/app.blade.php`), jadi gak
         perlu lagi override lokal di sini. Backlog §8 #22 ditutup. --}}
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Rencana Kebutuhan Anggaran</h2>
                <p class="text-xs text-white/75 leading-tight truncate">RKA per OPD/UPT, per tahun anggaran</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if($opd && $bolehTetapkanPptk)
                <button type="button" wire:click="bukaPptk" class="rounded-lg bg-white text-primary hover:bg-white/90 text-sm font-semibold px-3.5 py-2 shrink-0 shadow-sm">Tetapkan PPTK</button>
            @endif
            @if($opd || $isPptk)
                <select wire:model.live="tahunAnggaran" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            @endif
            @if($opd || $isPptk)
                @if($this->izinkan('boleh_ekspor'))
                    <button wire:click="exportExcel" class="rounded-lg bg-white/15 hover:bg-white/25 text-white text-sm font-semibold px-3.5 py-2 flex items-center gap-2 shrink-0 transition-colors" wire:loading.attr="disabled" wire:target="exportExcel">
                        <x-spinner target="exportExcel" class="w-4 h-4 text-white" />
                        <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2-9H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-6-6z"></path></svg>
                        Export Excel
                    </button>
                @endif
            @endif
        </div>
    </div>

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd && ! $isPptk)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm mt-4">Pilih OPD dulu di atas.</div>
    @else
        {{-- Kartu statistik -- pakai komponen reusable <x-stat-card> (2026-08-10,
             v3.54, FSD §8 #21 ditutup) alih2 markup+warna hardcode per kartu.
             4 kartu simetris: Pagu (baseline, info/biru), Rincian (%realisasi
             thd Pagu, success/hijau), Sisa Pagu (%sisa thd Pagu, warning/amber
             -- ganti danger/merah kalau KELEBIHAN pagu, v3.55 susulan: baris
             tabel udah lama highlight merah kalau over-budget, tapi kartu
             statistiknya sendiri kelewat, ketauan pas dievaluasi ulang),
             Jumlah Kegiatan (hitung Sub Kegiatan unik th ini, accent/ungu). --}}
        @php
            $sisaPagu = $totalPaguAnggaran - $totalRincianSemua;
            $overBudget = $sisaPagu < 0;
            $persenRealisasi = $totalPaguAnggaran > 0 ? min(100, round($totalRincianSemua / $totalPaguAnggaran * 100, 1)) : 0;
            $persenSisa = $totalPaguAnggaran > 0 ? round(abs($sisaPagu) / $totalPaguAnggaran * 100, 1) : 0;
        @endphp
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <x-stat-card color="info" :label="'Total Pagu Anggaran ' . $tahunAnggaran" :value="'Rp ' . number_format($totalPaguAnggaran, 0, ',', '.')" :caption="$jumlahBarisRka . ' baris RKA'">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" :label="'Total Rincian Barang ' . $tahunAnggaran" :value="'Rp ' . number_format($totalRincianSemua, 0, ',', '.')" :percent="$persenRealisasi" percent-label="Realisasi thd Pagu">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card :color="$overBudget ? 'danger' : 'warning'" :label="'Sisa Pagu ' . $tahunAnggaran" :value="'Rp ' . number_format($sisaPagu, 0, ',', '.')" :percent="$persenSisa" :percent-label="$overBudget ? 'Kelebihan dari Pagu' : 'Sisa thd Pagu'">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V6m0 2v8m0 0v2m0-2c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="accent" :label="'Jumlah Kegiatan ' . $tahunAnggaran" :value="$jumlahKegiatan . ' Kegiatan'" :caption="$jumlahBarisRka . ' baris RKA total'">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="bg-gradient-to-br from-white/90 to-white/40 backdrop-blur-2xl border border-white/60 rounded-2xl p-3 shadow-[0_12px_40px_rgb(0,0,0,0.06)] relative overflow-hidden">
            {{-- Pencarian -- pola SAMA persis dgn modul lain yg udah pakai
                 pagination (mis. Data Rekanan), biar konsisten se-app, BUKAN
                 pola "Tampilkan X entri" dari referensi CI luar. --}}
            <div class="px-2 pt-1 pb-3">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.500ms="cari" type="text" class="form-input pl-10" placeholder="Cari No RKA/dokumen, kegiatan, rekening, sumber dana...">
                </div>
            </div>
            @if($opd && ! $ppkAda)
                <div class="mb-4 px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800 flex flex-wrap items-center justify-between gap-2">
                    <span><strong>PPTK belum ada</strong> untuk OPD/UPT ini, jadi Order Barang belum bisa dibuat.</span>
                    <a href="{{ route('persediaan.data-pengurus-pekerjaan.index', array_filter(['opdId' => $opdId, 'unitKerjaId' => $unitKerjaId])) }}" wire:navigate class="font-semibold underline">Isi di Data Pengurus Pekerjaan</a>
                </div>
            @elseif($jumlahTanpaPptk > 0)
                <div class="mb-4 px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
                    <strong>{{ $jumlahTanpaPptk }} sub kegiatan</strong> belum punya PPTK.@if($bolehTetapkanPptk) Klik <strong>Tetapkan PPTK</strong> di atas.@endif
                </div>
            @endif

            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>No RKA</th>
                            <th>Nama Kegiatan</th>
                            <th>Rekening</th>
                            <th>Sumber Dana</th>
                            <th>Item Barang</th>
                            <th class="text-right">Pagu / Rincian</th>
                            <th class="text-center">Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $rka)
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-slate-700">
                                    <span class="font-mono text-xs font-medium">{{ $rka->no_rka }}</span>
                                    @if($rka->no_dokumen)<br><span class="text-xs text-slate-500">{{ $rka->no_dokumen }}</span>@endif
                                </td>
                                <td class="text-slate-700">
                                    <span class="font-mono text-xs">{{ $rka->subKegiatan?->kode }}</span><br>
                                    <span class="text-xs">{{ $rka->subKegiatan?->nama }}</span>
                                    @if($isPptk)
                                        <span class="block text-xs text-slate-500 mt-0.5">{{ $rka->opd?->nama }}</span>
                                    @else
                                        <span class="block text-xs mt-0.5 {{ $rka->pptk ? 'text-slate-500' : 'text-amber-600' }}">PPTK: {{ $rka->pptk?->nama ?? 'belum ditetapkan' }}</span>
                                    @endif
                                </td>
                                <td class="text-slate-700">
                                    <span class="font-mono text-xs">{{ $rka->kodeAnggaran?->kode }}</span><br>
                                    <span class="text-xs">{{ $rka->kodeAnggaran?->nama }}</span>
                                </td>
                                <td class="text-slate-700 text-xs">{{ $rka->sumberDana?->nama }}</td>
                                <td>
                                    <button wire:click="bukaDetail({{ $rka->id }})" class="text-left w-full transition-colors" title="Rincian Barang">
                                        @if($rka->detail_count > 0)
                                            <span class="badge-status bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100">{{ $rka->detail_count }} Item</span>
                                        @else
                                            <span class="badge-warning hover:bg-amber-100">⚠ Belum ada barang</span>
                                        @endif
                                    </button>
                                </td>
                                <td class="text-right whitespace-nowrap font-mono">
                                    <span class="text-slate-800">Rp {{ number_format($rka->pagu_anggaran, 0, ',', '.') }}</span><br>
                                    <span class="text-xs {{ $rka->total_rincian > $rka->pagu_anggaran ? 'text-red-500' : 'text-slate-500' }}">Rp {{ number_format($rka->total_rincian, 0, ',', '.') }}</span>
                                </td>
                                <td class="text-center">
                                    @if($rka->status === 'draft')
                                        <span class="badge-warning whitespace-nowrap">{{ \App\Models\RencanaAnggaran::STATUS_LABEL['draft'] }}</span>
                                    @else
                                        <span class="badge-status bg-blue-50 text-blue-600 border-blue-200 whitespace-nowrap">{{ \App\Models\RencanaAnggaran::STATUS_LABEL[$rka->status] ?? $rka->status }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-col items-stretch gap-1.5 w-32 ml-auto">
                                        @if($bolehOrder && in_array($rka->status, ['draft', 'diproses'], true) && $rka->detail_count > 0)
                                            <button type="button" wire:click="$dispatch('buka-order', { rkaId: {{ $rka->id }} })" class="btn-primary !py-1.5 !px-3 text-xs justify-center disabled:opacity-50 disabled:cursor-not-allowed" @disabled(! $rka->pptk_id) title="{{ $rka->pptk_id ? 'Buat Order' : 'Tetapkan PPTK dulu' }}">Order</button>
                                        @endif
                                        @if($n = $jumlahOrder->get($rka->id))
                                            <button type="button" wire:click="bukaOrderRka({{ $rka->id }})" class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-primary hover:bg-blue-100 whitespace-nowrap">Lihat Order ({{ $n }})</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-slate-500 text-sm py-8">Belum ada RKA di tahun {{ $tahunAnggaran }}. RKA dimasukkan lewat menu Import RKA.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($daftar->hasPages())
                <div class="mt-3 px-1">{{ $daftar->links() }}</div>
            @endif
        </div>
    @endif

    {{-- Daftar Order milik 1 RKA --}}
    <div x-data="{ show: @entangle('orderModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-3xl animate-fade-in flex flex-col max-h-[88vh]">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-white leading-tight">Order dari RKA {{ $orderRka?->no_rka }}</h3>
                    <p class="text-xs text-white/75 leading-tight">{{ $orderRka?->subKegiatan?->nama }} — {{ $orderRka?->kodeAnggaran?->nama }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
            </div>
            <div class="overflow-y-auto p-5 space-y-4">
                @foreach($daftarOrder as $o)
                    <div class="rounded-lg border border-bg-elevated" wire:key="order-rka-{{ $o->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 bg-slate-50 rounded-t-lg">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800">No Pesanan {{ $o->no_pesanan }} <span class="font-mono text-xs text-slate-500">({{ $o->no_order }})</span></p>
                                <p class="text-xs text-slate-500">{{ $o->tgl_pesanan?->format('d/m/Y') }} · {{ $o->rekanan?->nama_perusahaan ?? '-' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="badge-status {{ $o->status === 'dibatalkan' ? 'bg-red-50 text-red-600 border-red-200' : 'bg-blue-50 text-blue-600 border-blue-200' }}">{{ $o->status === 'dibatalkan' ? 'Dibatalkan' : (\App\Models\PesananBarang::STATUS_LABEL[$o->status] ?? $o->status) }}</span>
                                @if($bolehProses)
                                    <button type="button" wire:click="$dispatch('lihat-order', { id: {{ $o->id }} })" class="btn-primary !py-1.5 !px-3 text-xs">Buka</button>
                                @endif
                            </div>
                        </div>
                        <table class="w-full text-xs">
                            @foreach($o->item as $item)
                                <tr class="border-t border-bg-elevated">
                                    <td class="px-4 py-1.5 text-slate-700">{{ $item->barang?->nama }}</td>
                                    <td class="px-2 py-1.5 text-right whitespace-nowrap text-slate-600">{{ $item->kuantitas + 0 }} {{ $item->barang?->satuan }} × {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-1.5 text-right whitespace-nowrap font-mono text-slate-800">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr class="border-t border-bg-elevated font-semibold">
                                <td class="px-4 py-2" colspan="2">Total</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap font-mono">Rp {{ number_format($o->item->sum('subtotal'), 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tetapkan PPTK per sub kegiatan --}}
    <div x-data="{ show: @entangle('pptkModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-3xl animate-fade-in flex flex-col max-h-[88vh]">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <h3 class="text-base font-bold text-white leading-tight">Tetapkan PPTK</h3>
                <p class="text-xs text-white/75 leading-tight">Per sub kegiatan, tahun {{ $tahunAnggaran }}. Semua baris rekening di bawahnya ikut terisi.</p>
            </div>
            <div class="px-5 py-3 border-b border-bg-elevated flex flex-wrap items-center gap-2 text-sm">
                <span class="text-slate-600">Isi semua yang masih kosong dengan</span>
                <select wire:model.live="isiSemuaPptk" class="form-input w-auto !py-1.5">
                    <option value="">-- pilih --</option>
                    @foreach($daftarPptk as $p)
                        <option value="{{ $p->pegawai_id }}">{{ $p->pegawai?->nama }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="kosongkanPptk" class="ml-auto rounded-lg bg-red-500/10 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-500/20">Kosongkan semua</button>
            </div>
            <div class="overflow-y-auto divide-y divide-bg-elevated">
                @foreach($subKegiatanList as $sub)
                    <div class="px-5 py-2.5 grid sm:grid-cols-[1fr_16rem] gap-2 items-center" wire:key="pptk-sub-{{ $sub->id }}">
                        <div class="min-w-0">
                            <p class="font-mono text-xs text-slate-500">{{ $sub->kode }}</p>
                            <p class="text-sm text-slate-800">{{ $sub->nama }}</p>
                        </div>
                        <select wire:model="pilihanPptk.{{ $sub->id }}" class="form-input !py-1.5 text-sm">
                            <option value="">Belum ditetapkan</option>
                            @if($lama = $pptkKeluar->get($pptkAwal[$sub->id] ?? ''))
                                <option value="{{ $pptkAwal[$sub->id] }}">{{ $lama }} (tidak lagi di daftar)</option>
                            @endif
                            @foreach($daftarPptk as $p)
                                <option value="{{ $p->pegawai_id }}">{{ $p->pegawai?->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <div class="px-6 py-3 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                <button type="button" wire:click="simpanPptk" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanPptk">
                    <x-spinner target="simpanPptk" />
                    Simpan
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Kelola Detail Barang --}}
    <div x-data="{ show: @entangle('detailModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">Detail Barang</h3>
                    <p class="text-xs text-white/75 leading-tight truncate">{{ $detailRka?->no_rka }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            @if($detailRka)
                <div class="px-6 pt-4 grid sm:grid-cols-2 gap-x-6 gap-y-1 text-xs text-slate-600 bg-slate-50 border-b border-bg-elevated pb-4">
                    <p>Nama Kegiatan: <span class="font-medium text-slate-800">{{ $detailRka->subKegiatan?->nama }}</span></p>
                    <p>Sumber Dana: <span class="font-medium text-slate-800">{{ $detailRka->sumberDana?->nama }}</span></p>
                    <p>Pagu Anggaran: <span class="font-mono font-medium text-slate-800">Rp {{ number_format($detailRka->pagu_anggaran, 0, ',', '.') }}</span></p>
                    <p>Sisa Pagu: <span class="font-mono font-medium {{ ($detailRka->pagu_anggaran - $detailRka->total_rincian) > 0 ? 'text-emerald-600' : 'text-red-500' }}">Rp {{ number_format($detailRka->pagu_anggaran - $detailRka->total_rincian, 0, ',', '.') }}</span></p>
                </div>
            @endif

            <div class="p-6 space-y-4">
                @if($detailRka && $detailRka->status !== 'draft')
                    <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20 text-sm text-amber-700">RKA ini sudah tidak berstatus Draft — detail tidak dapat diubah lagi.</div>
                @elseif(! $detailRka || ! $this->bolehKoreksi())
                    {{-- Rincian hasil import hanya bisa dikoreksi Super Admin; lainnya read-only. --}}
                @elseif(! $editDetailId && ($detailRka->pagu_anggaran - $detailRka->total_rincian) <= 0)
                    <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/20 text-sm text-amber-700">Pagu sudah terpakai seluruhnya. Untuk menambah barang lain, kurangi atau hapus barang yang ada dulu.</div>
                @else
                    <div class="border border-bg-elevated rounded-lg p-3 space-y-3">
                        <div>
                            <label class="form-label">Barang</label>
                            <x-searchable-select
                                wire-model="barangId"
                                :options="$barangList"
                                placeholder="Pilih Barang"
                                :selected-label="$barangList->firstWhere('id', $barangId)?->nama"
                                empty-text="Belum ada data Barang." />
                            @error('barangId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="w-24">
                                <label class="form-label">Kuantitas</label>
                                <input type="number" step="0.01" wire:model="kuantitas" class="form-input">
                                @error('kuantitas') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="w-36">
                                <label class="form-label">Satuan</label>
                                <input type="text" value="{{ $barangList->firstWhere('id', $barangId)?->satuan }}" disabled class="form-input bg-slate-100 text-slate-500">
                            </div>
                            <div class="flex-1 min-w-[10rem]">
                                <label class="form-label">Harga Satuan</label>
                                <x-input-rupiah model="hargaSatuan" />
                                @error('hargaSatuan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @if($editDetailId)
                                <button type="button" wire:click="batalEditDetail" class="btn-ghost shrink-0">Batal</button>
                            @endif
                            <button wire:click="tambahDetail" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="tambahDetail">
                                <x-spinner target="tambahDetail" class="w-4 h-4" />
                                <span wire:loading.remove wire:target="tambahDetail">{{ $editDetailId ? 'Simpan Perubahan' : 'Tambah' }}</span>
                            </button>
                        </div>
                    </div>
                @endif

                <div class="divide-y divide-bg-elevated rounded-lg border border-bg-elevated">
                    @forelse($detailList as $d)
                        <div class="p-3">
                            <p class="text-sm font-medium text-slate-800 truncate" title="{{ $d->barang?->nama }}">{{ $d->barang?->nama }}</p>
                            <div class="flex items-center justify-between gap-3 mt-1">
                                <p class="text-xs text-slate-500">
                                    {{ $d->barang?->satuan }} ·
                                    {{ rtrim(rtrim(number_format($d->kuantitas, 2, ',', '.'), '0'), ',') }} × Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}
                                    = <span class="font-mono font-medium text-slate-700">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                                </p>
                                @if($detailRka && $detailRka->status === 'draft' && $this->bolehKoreksi())
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button wire:click="editDetail({{ $d->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <button @click="confirmHapus('Hapus baris ' + @js($d->barang?->nama) + '?').then(ok => ok && $wire.call('hapusDetail', {{ $d->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-slate-500 text-sm py-6">Belum ada baris detail.</div>
                    @endforelse
                    @if($detailList->isNotEmpty())
                        <div class="p-3 flex justify-between items-center bg-slate-50">
                            <span class="text-sm font-semibold text-slate-700">Total Rincian</span>
                            <span class="text-sm font-mono font-semibold text-slate-800">Rp {{ number_format($detailRka?->total_rincian ?? 0, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-6 py-4 border-t border-bg-elevated flex justify-end bg-slate-50 rounded-b-xl">
                <button type="button" @click="show = false" class="btn-ghost">Tutup</button>
            </div>
        </div>
    </div>


    @if($bolehOrder)
        <livewire:persediaan.pengadaan.form-order />
    @endif
    @if($bolehProses)
        <livewire:persediaan.pengadaan.index :hanya-modal="true" />
    @endif
</div>
