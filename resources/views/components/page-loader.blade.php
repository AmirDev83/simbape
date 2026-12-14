{{--
    Indikator loading transisi halaman, dipicu event navigasi Livewire
    (wire:navigate). 🔄 2026-08-14: DIROMBAK dari overlay full-halaman
    opaque ("Siklus Orbit" lama, blur+putih menutup total) jadi kartu
    kecil melayang di tengah layar (latar cuma diredupkan tipis
    `bg-slate-900/10`, halaman tetap terlihat di baliknya) -- dikonfirmasi
    user lebih pas untuk transisi rutin, gaya app profesional modern
    (non-blocking), bukan splash screen. `pointer-events-none` di backdrop
    supaya tidak memblokir interaksi sama sekali. Ditaruh di kedua layout
    (app & guest) supaya konsisten di semua transisi halaman, bukan cuma
    tombol per-aksi (itu tetap <x-spinner>).

    Livewire juga punya progress bar bawaan (`#nprogress`, garis tipis di
    atas halaman) yang otomatis aktif tanpa kode tambahan -- ini SENGAJA
    dimatikan total lewat CSS (`resources/css/app.css`, aturan
    `#nprogress { display: none !important; }`) supaya cuma ADA SATU
    indikator loading di app ini (komponen ini), bukan 2 animasi numpuk.

    Pakai `simbape_icon_transparan.png` (dipotong dari SimBape_Transparan.png
    yang dilampirkan user, latar transparan) -- BUKAN `logo_simbape.png`
    yang ada kotak putih membulat di belakangnya (kalau dipakai di sini,
    kotak putih itu keliatan kayak tempelan aneh nabrak cincin & background
    halaman, terutama di layar Login/Module Selector). Jangan tukar balik
    ke logo_simbape.png di komponen ini.

    `minMs`: durasi tampil MINIMAL, bukan cuma delay tampil. Halaman
    ringan (Modul/Menu/Hak Akses -- query `DB::table()` polos, tanpa
    join berat) selesai jauh di bawah 100ms lewat `wire:navigate`, jadi
    overlay ini sempat "show=true" lalu "show=false" lagi dalam waktu
    yang gak kepersepsi mata. Dipaksa nempel minimal `minMs` sejak
    `livewire:navigating`, baru boleh disembunyikan walau
    `livewire:navigated` sudah lebih dulu selesai.

    🔴 WAJIB dibungkus `@persist('page-loader')` -- `wire:navigate` MORPH
    SELURUH <body> tiap transisi, dan elemen ini nempel langsung di bawah
    <body> (lihat layouts/app.blade.php & layouts/guest.blade.php). TANPA
    `@persist`, elemen ini (beserta state Alpine `show`-nya) ikut
    dihancurkan & dibikin ulang di tengah navigasi yang sama yang harusnya
    dia tampilkan progressnya -- akibatnya overlay TIDAK PERNAH kelihatan
    sama sekali, walau request-nya makan waktu berdetik-detik (bug nyata
    dilaporkan user 2026-08-07, dites lewat access log request 2 detik yg
    spinnernya tetap gak nongol). `@persist` bikin Livewire lepas-pasang
    node ini utuh (termasuk state Alpine-nya) ke DOM baru, bukan
    hancur-bikin-ulang.
--}}
@persist('page-loader')
<div
    x-data="{ show: false, shownAt: 0, minMs: 400 }"
    x-on:livewire:navigating.window="show = true; shownAt = Date.now()"
    x-on:livewire:navigated.window="let sisa = minMs - (Date.now() - shownAt); setTimeout(() => show = false, Math.max(0, sisa))"
    x-show="show"
    x-cloak
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/10 pointer-events-none"
>
    <div class="flex items-center gap-3 bg-white rounded-2xl shadow-xl border border-slate-100 pl-3 pr-5 py-3">
        <div class="relative w-9 h-9 shrink-0">
            <svg class="absolute inset-0 w-full h-full animate-spin-slow" viewBox="0 0 100 100">
                <defs>
                    <linearGradient id="orbitGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#10b981"/>
                        <stop offset="55%" stop-color="#2563eb"/>
                        <stop offset="100%" stop-color="#f59e0b"/>
                    </linearGradient>
                </defs>
                <circle cx="50" cy="50" r="42" fill="none" stroke="url(#orbitGradient)" stroke-width="9" stroke-linecap="round" stroke-dasharray="80 200"/>
            </svg>
            <img src="{{ asset('images/simbape_icon_transparan.png') }}" alt="" class="absolute inset-0 w-full h-full object-contain p-1.5">
        </div>
        <p class="text-sm font-medium text-slate-600 whitespace-nowrap">Memuat halaman...</p>
    </div>
</div>
@endpersist

{{--
    Loading "memuat data" utk penyegaran tanpa klik tombol: ganti filter/OPD/tahun, ketik
    pencarian, pagination (property update / $set / gotoPage). Dipicu event window
    `simbape-data` dari `resources/js/app.js` (hook commit Livewire; sudah ditunda ~150ms supaya
    request kilat tidak berkedip, dan tidak muncul utk Simpan/aksi tombol yg punya spinner
    sendiri). Non-blocking (pointer-events-none), kartu sama dgn page-loader di atas.
    Wajib @persist juga, alasan sama (elemen nempel di <body>).
--}}
@persist('data-loader')
<div
    x-data="{ show: false }"
    x-on:simbape-data.window="show = $event.detail"
    x-show="show"
    x-cloak
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/10 pointer-events-none"
>
    <div class="flex items-center gap-3 bg-white rounded-2xl shadow-xl border border-slate-100 pl-3 pr-5 py-3">
        <div class="relative w-9 h-9 shrink-0">
            <svg class="absolute inset-0 w-full h-full animate-spin-slow" viewBox="0 0 100 100">
                <defs>
                    <linearGradient id="orbitData" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#10b981"/>
                        <stop offset="55%" stop-color="#2563eb"/>
                        <stop offset="100%" stop-color="#f59e0b"/>
                    </linearGradient>
                </defs>
                <circle cx="50" cy="50" r="42" fill="none" stroke="url(#orbitData)" stroke-width="9" stroke-linecap="round" stroke-dasharray="80 200"/>
            </svg>
            <img src="{{ asset('images/simbape_icon_transparan.png') }}" alt="" class="absolute inset-0 w-full h-full object-contain p-1.5">
        </div>
        <p class="text-sm font-medium text-slate-600 whitespace-nowrap">Memuat data...</p>
    </div>
</div>
@endpersist
