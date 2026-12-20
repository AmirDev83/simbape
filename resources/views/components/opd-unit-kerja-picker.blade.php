@props([
    'istimewa',
    'opds',
    'opd',
    'unitKerjaList',
    'unitKerjaTerpilih',
    'wireModelOpd' => 'opdId',
    'wireModelUpt' => 'unitKerjaId',
    'resetMethod' => 'pilihUnitKerja',
])

{{--
    Picker OPD→UPT baku dipakai di semua halaman Konfigurasi Persediaan
    (Data Pejabat, Data Pengurus Pekerjaan, Panitia Penerima Barang, RKA).
    Diekstrak jadi komponen 2026-08-09 (sebelumnya markup identik
    diduplikasi 4x) sekalian 2 perbaikan UX dari feedback user:

    1. Operator/user scoped (`! $istimewa`) TIDAK PERNAH lihat kartu ini
       sama sekali -- sebelumnya ditampilkan sbg teks read-only "OPD Anda:
       X", dianggap user cuma noise (mereka sudah tau OPD/UPT sendiri dari
       konteks login). Baris "Menampilkan data: ..." di tiap halaman
       (di LUAR komponen ini) tetap ada sbg pengganti konteks singkat.
    2. UPT sekarang checkbox toggle "Filter berdasarkan UPT tertentu" (bukan
       dropdown polos yg langsung kelihatan) -- default TIDAK dicentang =
       data OPD langsung (BUKAN "semua UPT digabung", itu tetap dilarang
       keras spt sebelumnya, cuma soal saat toggle OFF artinya OPD-only).
       Kalau OPD yg dipilih TERNYATA gak punya UPT sama sekali, seksi UPT
       gak dirender APA PUN (dulu ada placeholder teks "OPD ini tidak
       punya UPT", sekarang bener2 hilang -- OPD tanpa UPT ya cuma OPD).
--}}
@if($istimewa)
    <div class="card-simbape mb-6">
        {{-- OPD selebar kartu (nama OPD panjang); pilihan UPT, bila ada, di bawahnya. --}}
        <div class="space-y-4">
            <div>
                <label class="form-label">OPD</label>
                <x-searchable-select
                    :wire-model="$wireModelOpd"
                    :options="$opds"
                    placeholder="Pilih OPD"
                    :selected-label="$opd?->nama"
                    empty-text="Belum ada data OPD." />
            </div>

            @if($opd && $unitKerjaList->isNotEmpty())
                <div x-data="{ filterUpt: @js((bool) $unitKerjaTerpilih) }">
                    <label class="flex items-center gap-2 cursor-pointer select-none mb-2">
                        <input type="checkbox" x-model="filterUpt"
                               @change="if (!filterUpt) $wire.call('{{ $resetMethod }}', null)"
                               class="rounded border-slate-300 text-primary focus:ring-primary">
                        <span class="text-sm font-medium text-slate-700">Filter berdasarkan UPT tertentu</span>
                    </label>
                    <div x-show="filterUpt" x-cloak>
                        <x-searchable-select
                            :wire-model="$wireModelUpt"
                            :options="$unitKerjaList"
                            placeholder="Pilih UPT"
                            :selected-label="$unitKerjaTerpilih?->nama"
                            empty-text="Tidak ada UPT." />
                    </div>
                    <p class="text-xs text-slate-500" x-show="!filterUpt">Menampilkan data OPD langsung (bukan UPT manapun).</p>
                </div>
            @endif
        </div>
    </div>
@endif
