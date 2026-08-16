<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Beranda Persediaan</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Ringkasan RKA, Pengadaan, Penerimaan Hibah, Pemakaian & Stok</p>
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

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm mt-4">Pilih OPD dulu di atas.</div>
    @else
        {{-- RKA --}}
        <div class="mt-4">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Rencana Kebutuhan Anggaran</h3>
                <a href="{{ route('persediaan.rencana-anggaran.index') }}" wire:navigate class="text-xs text-primary hover:underline font-medium">Buka RKA &rarr;</a>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <x-stat-card color="info" label="Jumlah RKA" :value="(string) $rka['jumlah']" :caption="'Tahun ' . $tahun">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="success" label="Total Pagu" :value="'Rp ' . number_format($rka['pagu'], 0, ',', '.')" caption="Anggaran resmi">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="warning" label="Total Rincian" :value="'Rp ' . number_format($rka['rincian'], 0, ',', '.')" caption="Barang yang sudah direncanakan">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17h6m-6-4h6m-6-4h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
        </div>

        {{-- Pengadaan --}}
        <div class="mt-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Pengadaan</h3>
                <a href="{{ route('persediaan.pengadaan.index') }}" wire:navigate class="text-xs text-primary hover:underline font-medium">Buka Pengadaan &rarr;</a>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <x-stat-card color="info" label="Total Order" :value="(string) $pengadaan['total']" :caption="'Tahun ' . $tahun">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17h6m-6-4h6m-6-4h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="warning" label="Sedang Berjalan" :value="(string) $pengadaan['berjalan']" caption="Belum sampai tahap 7">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="success" label="Selesai" :value="(string) $pengadaan['selesai']" caption="BAP Penyerahan Barang kelar">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
        </div>

        {{-- Penerimaan Hibah --}}
        <div class="mt-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Penerimaan Hibah</h3>
                <a href="{{ route('persediaan.penerimaan-hibah.index') }}" wire:navigate class="text-xs text-primary hover:underline font-medium">Buka Penerimaan Hibah &rarr;</a>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <x-stat-card color="info" label="Total Penerimaan" :value="(string) $hibah['total']" :caption="'Tahun ' . $tahun">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="warning" label="Draft" :value="(string) $hibah['draft']" caption="Belum diverifikasi">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="success" label="Terverifikasi" :value="(string) $hibah['terverifikasi']" caption="Stok sudah bertambah">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
        </div>

        {{-- Pemakaian --}}
        <div class="mt-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Pemakaian Barang</h3>
                <a href="{{ route('persediaan.pemakaian-barang.index') }}" wire:navigate class="text-xs text-primary hover:underline font-medium">Buka Pemakaian Barang &rarr;</a>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <x-stat-card color="info" label="Total Pemakaian" :value="(string) $pemakaian['total']" :caption="'Tahun ' . $tahun">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="warning" label="Draft" :value="(string) $pemakaian['draft']" caption="Belum diverifikasi">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="success" label="Terverifikasi" :value="(string) $pemakaian['terverifikasi']" caption="Stok sudah berkurang">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
        </div>

        {{-- Stok --}}
        <div class="mt-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Stok Gudang</h3>
                <a href="{{ route('persediaan.stok-opname.index') }}" wire:navigate class="text-xs text-primary hover:underline font-medium">Buka Saldo Stok &rarr;</a>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <x-stat-card color="info" label="Jenis Barang" :value="(string) $stok['jenisBarang']" caption="Barang dengan saldo stok tercatat">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
                <x-stat-card color="success" label="Total Nilai Stok" :value="'Rp ' . number_format($stok['nilai'], 0, ',', '.')" caption="Akumulasi nilai seluruh barang">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>
        </div>
    @endif
</div>
