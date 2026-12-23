@props(['wireModel', 'options', 'placeholder' => 'Pilih...', 'selectedLabel' => null, 'emptyText' => 'Tidak ada data.', 'fit' => false])

{{--
    Dropdown di-TELEPORT ke <body> (x-teleport Alpine) + posisi dihitung
    dari getBoundingClientRect() milik tombol trigger. Alasan teleport:
    `.card-simbape` pakai `backdrop-filter`, dan browser modern
    memperlakukannya sama spt `filter` -- ikut membentuk containing block
    baru utk descendant `position: fixed`, jadi dropdown `absolute`/`fixed`
    biasa tetap "terjebak"/terklip relatif ke kartu (bug ditemukan user
    2026-08-08). Teleport ke <body> lolos dari itu krn struktur DOM-nya
    sungguhan sudah keluar dari `.card-simbape`.

    ⚠️ GOTCHA PENTING (ditemukan user 2026-08-08 susulan): `$wire.set(...)`
    TIDAK BOLEH dipanggil langsung dari dalam markup yg di-`x-teleport` --
    magic `$wire` di Alpine/Livewire di-resolve dgn jalan ke atas DOM cari
    elemen `[wire:id]` terdekat (`closest()`), dan begitu elemen dipindah
    jadi anak `<body>`, dia lepas dari `[wire:id]` wrapper Livewire-nya,
    jadi `$wire` gagal ke-resolve -- dropdown KELIHATAN & BISA DIKLIK tapi
    NILAINYA TIDAK PERNAH TERSIMPAN (bug nyata: user login sbg Operator gak
    bisa pilih Pimpinan/Bendahara sama sekali walau dropdown-nya normal).
    Pola yang benar: klik di dalam teleport cuma set variabel Alpine lokal
    (`dipilih`), lalu `$wire.set(...)`-nya dipanggil dari `x-effect` di
    elemen ASLI (tidak diteleport, tetap child asli komponen Livewire).
--}}
<div x-data="{
        open: false,
        search: '',
        dipilih: null,
        pos: { top: 0, left: 0, width: 0 },
        bukaDropdown() {
            const r = this.$refs.tombol.getBoundingClientRect();
            this.pos = { top: r.bottom + 4, left: r.left, width: Math.max(r.width, {{ $fit ? 384 : 0 }}) };
            this.open = true;
            this.$nextTick(() => this.$refs.search.focus());
        },
     }"
     x-effect="if (dipilih !== null) { $wire.set('{{ $wireModel }}', dipilih); dipilih = null; }"
     class="relative" wire:key="searchable-{{ $wireModel }}">
    <button type="button" x-ref="tombol" @click="open ? (open = false) : bukaDropdown()" title="{{ $selectedLabel }}" class="w-full form-input flex items-center justify-between text-left gap-2">
        <span class="{{ $selectedLabel ? 'text-slate-800' : 'text-slate-500' }} truncate">{{ $selectedLabel ?: $placeholder }}</span>
        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-transition x-cloak @keydown.escape.window="open = false" @click.outside="open = false"
             :style="`position: fixed; top: ${pos.top}px; left: ${pos.left}px; width: ${pos.width}px;`"
             class="z-[9999] bg-white border border-slate-200 rounded-xl shadow-2xl p-2">
            <div class="relative mb-2">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input x-model="search" x-ref="search" @click.stop type="text" class="form-input pl-8 text-sm py-2" placeholder="Cari...">
            </div>
            <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 -mx-1">
                @forelse($options as $opt)
                    <button type="button"
                            x-show="@js(strtolower($opt->nama)).includes(search.toLowerCase())"
                            @click="dipilih = '{{ $opt->id }}'; open = false; search = ''"
                            class="w-full text-left px-3 py-2 text-sm rounded-lg hover:bg-slate-50 transition-colors text-slate-700">
                        {{ $opt->nama }}
                    </button>
                @empty
                    <div class="px-3 py-4 text-center text-xs text-slate-500">{{ $emptyText }}</div>
                @endforelse
            </div>
        </div>
    </template>
</div>
