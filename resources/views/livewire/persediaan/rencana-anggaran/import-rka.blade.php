<div
    data-tanpa-loader
    x-data="{ show: @entangle('terbuka') }"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
    <div class="relative bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">

        {{-- Indikator proses: tampil selama upload / baca Excel / simpan. Proses bisa makan waktu
             beberapa menit utk file besar, jadi user HARUS tahu sistem masih bekerja. --}}
        <x-loading-kartu target="fileImport,simulasiImport,jalankanImport">
            <p wire:loading wire:target="fileImport">Mengunggah file...</p>
            <p wire:loading wire:target="simulasiImport">Membaca file Excel &amp; menghitung simulasi...</p>
            <p wire:loading wire:target="jalankanImport">Menyimpan data RKA...</p>
            <p class="text-xs text-slate-400 font-normal mt-0.5">Bisa beberapa menit. Jangan tutup halaman ini.</p>
        </x-loading-kartu>

        <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-white leading-tight">Import RKA dari Excel</h3>
                <p class="text-xs text-white/75 leading-tight">Format export SIPD (contoh: RKA_2026.xlsx) — sheet data + sheet standar harga</p>
            </div>
            <button type="button" @click="show = false; $wire.tutup()" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>

        <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
            @if(! $importSelesai)
                <div>
                    <label class="flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-primary hover:bg-primary/5 bg-slate-50 px-4 py-6 cursor-pointer transition-colors text-center">
                        <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        @if($fileImport)
                            <span class="text-sm font-semibold text-slate-800 break-all">{{ $fileImport->getClientOriginalName() }}</span>
                            <span class="text-xs text-slate-500">Klik untuk mengganti file</span>
                        @else
                            <span class="text-sm font-semibold text-slate-700">Pilih file Excel (.xlsx)</span>
                            <span class="text-xs text-slate-500">Format export SIPD, maksimal 20 MB</span>
                        @endif
                        <input type="file" wire:model="fileImport" accept=".xlsx" class="hidden">
                    </label>
                    @error('fileImport') <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror

                    <p class="text-xs text-slate-500 mt-3">
                        Master (Urusan s/d Sub Kegiatan, Sumber Dana, Rekening, Barang) dibuat otomatis bila belum ada. OPD harus sudah ada dari sinkron apisimak;
                        sub unit SIPD (mis. RSUD) dicatat sebagai UPT dari OPD induknya.
                        RKA yang sudah ada dilewati, jadi aman diimpor ulang.
                    </p>
                </div>
            @endif

            @if($laporanImport)
                @php $lp = $laporanImport; @endphp
                <div class="rounded-lg border px-4 py-3 text-sm {{ $importSelesai ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
                    @if($importSelesai)
                        <strong>Import selesai.</strong> Data sudah tersimpan.
                    @else
                        <strong>Hasil simulasi</strong> — belum ada data yang tersimpan. Periksa ringkasan di bawah lalu klik “Jalankan Import”.
                    @endif
                </div>

                <div class="flex rounded-xl border border-slate-200 divide-x divide-slate-200 overflow-hidden text-center bg-white">
                    @foreach([
                        ['Baris dibaca', $lp['baris_total'], 'text-slate-800'],
                        ['Baris diproses', $lp['baris_diproses'], 'text-slate-800'],
                        ['RKA '.($importSelesai ? 'dibuat' : 'akan dibuat'), $lp['rka_dibuat'], 'text-emerald-600'],
                        ['RKA dilewati', $lp['rka_dilewati'], 'text-slate-500'],
                    ] as [$lbl, $val, $warna])
                        <div class="flex-1 px-2 py-3">
                            <div class="text-xl font-bold {{ $warna }}">{{ number_format($val, 0, ',', '.') }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $lbl }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-sm text-slate-700 space-y-1">
                    <div class="flex justify-between gap-3"><span>Baris barang</span><span class="font-semibold">{{ number_format($lp['detail_dibuat'], 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3"><span>Total pagu</span><span class="font-semibold">Rp {{ number_format($lp['total_pagu_dibuat'], 0, ',', '.') }}</span></div>
                    @if($lp['baris_di_luar_wewenang'] > 0)
                        <div class="flex justify-between gap-3 text-slate-500"><span>Di luar wewenang (diabaikan)</span><span>{{ number_format($lp['baris_di_luar_wewenang'], 0, ',', '.') }} baris</span></div>
                    @endif
                </div>

                @if(! empty($lp['ditolak']))
                    <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                        <div class="text-sm font-semibold text-red-700 mb-1">Tidak dapat diproses ({{ count($lp['ditolak']) }} OPD/UPT tidak cocok)</div>
                        <ul class="text-xs text-red-700 space-y-0.5 list-disc pl-4">
                            @foreach($lp['ditolak'] as $t)
                                <li>{{ $t['alasan'] }} — {{ $t['baris'] }} baris, Rp {{ number_format($t['pagu'], 0, ',', '.') }}</li>
                            @endforeach
                        </ul>
                        <p class="text-[11px] text-red-600 mt-1">Lengkapi OPD/UPT lewat sinkron apisimak, lalu impor ulang file yang sama (yang sudah masuk akan dilewati).</p>
                    </div>
                @endif

                @if(! empty($lp['upt_lokal_dibuat']))
                    <div class="text-xs text-slate-600">
                        <span class="font-semibold text-slate-700">UPT lokal {{ $importSelesai ? 'dibuat' : 'akan dibuat' }}:</span>
                        {{ implode(', ', $lp['upt_lokal_dibuat']) }}
                    </div>
                @endif

                @if(! empty($lp['master_baru']))
                    <div>
                        <div class="text-xs font-semibold text-slate-700 mb-1.5">Master data {{ $importSelesai ? 'dibuat' : 'akan dibuat' }}</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($lp['master_baru'] as $nama => $n)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600">{{ $nama }} <strong class="text-slate-800">{{ number_format($n, 0, ',', '.') }}</strong></span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($lp['rka_tanpa_ppk'] > 0)
                    <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2.5">
                        {{ number_format($lp['rka_tanpa_ppk'], 0, ',', '.') }} RKA belum punya PPTK karena PPK OPD/UPT-nya belum ditetapkan di Data Pengurus Pekerjaan. Lengkapi sebelum dipakai di Pengadaan.
                    </div>
                @endif

                @if($lp['tanpa_harga_jumlah'] > 0)
                    <details class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                        <summary class="text-sm font-semibold text-amber-800 cursor-pointer">{{ $lp['tanpa_harga_jumlah'] }} baris tanpa harga satuan di sheet standar harga — perlu dilengkapi</summary>
                        <p class="text-[11px] text-amber-700 mt-1">Dicatat sebagai kuantitas 1 × harga = pagu; harga barang di master diisi 0. Perbaiki di Master Barang / ubah baris detail RKA.</p>
                        <div class="max-h-48 overflow-y-auto mt-2">
                            <table class="w-full text-[11px]">
                                <tbody>
                                @foreach($lp['tanpa_harga'] as $b)
                                    <tr class="border-t border-amber-200">
                                        <td class="py-1 pr-2 font-mono text-slate-600">{{ $b['kode'] }}</td>
                                        <td class="py-1 pr-2 text-slate-700">{{ $b['nama'] }}</td>
                                        <td class="py-1 text-right text-slate-700">Rp {{ number_format($b['pagu'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            @if($lp['tanpa_harga_jumlah'] > count($lp['tanpa_harga']))
                                <p class="text-[11px] text-amber-700 mt-1">…dan {{ $lp['tanpa_harga_jumlah'] - count($lp['tanpa_harga']) }} baris lainnya.</p>
                            @endif
                        </div>
                    </details>
                @endif
            @endif
        </div>

        <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-2 bg-slate-50 rounded-b-xl">
            <button type="button" @click="show = false; $wire.tutup()" class="btn-ghost">{{ $importSelesai ? 'Tutup' : 'Batal' }}</button>
            @if(! $importSelesai)
                {{-- Jangan pakai @disabled / wire:target="fileImport" di sini: di server live tombol
                     tertinggal disabled setelah upload selesai. Selama upload sudah ditutup x-loading-kartu. --}}
                @if($fileImport)
                    <button type="button" wire:click="simulasiImport" class="btn-secondary" wire:loading.attr="disabled" wire:target="simulasiImport,jalankanImport">
                        Simulasi
                    </button>
                @endif
                @if($importSimulasi && $laporanImport && $laporanImport['rka_dibuat'] > 0)
                    <button type="button" wire:click="jalankanImport" class="btn-primary" wire:loading.attr="disabled" wire:target="simulasiImport,jalankanImport">
                        Jalankan Import
                    </button>
                @endif
            @endif
        </div>
    </div>
</div>
