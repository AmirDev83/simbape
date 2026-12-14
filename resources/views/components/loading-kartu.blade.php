{{--
    Kartu loading gaya app (sama dgn <x-page-loader>: logo SimBaPe + cincin gradasi hijau/biru/emas
    + teks), tapi untuk DI DALAM container `relative` (mis. modal) dan dipicu `wire:target`.
    Latar cuma diredupkan tipis & MEMBLOKIR klik di baliknya selama proses.
    Pakai: <x-loading-kartu target="a,b"> <span wire:loading wire:target="a">Teks A...</span> ... </x-loading-kartu>
    Gradient id unik (bukan `orbitGradient` milik page-loader) -- <defs> di dalam svg yg
    display:none bisa gagal ter-resolve di sebagian browser.
--}}
@props(['target'])
<div wire:loading.flex wire:target="{{ $target }}"
     class="absolute inset-0 z-10 items-center justify-center rounded-xl bg-slate-900/10">
    <div class="flex items-center gap-3 bg-white rounded-2xl shadow-xl border border-slate-100 pl-3 pr-5 py-3 max-w-[90%]">
        <div class="relative w-9 h-9 shrink-0">
            <svg class="absolute inset-0 w-full h-full animate-spin-slow" viewBox="0 0 100 100">
                <defs>
                    <linearGradient id="orbitKartu" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#10b981"/>
                        <stop offset="55%" stop-color="#2563eb"/>
                        <stop offset="100%" stop-color="#f59e0b"/>
                    </linearGradient>
                </defs>
                <circle cx="50" cy="50" r="42" fill="none" stroke="url(#orbitKartu)" stroke-width="9" stroke-linecap="round" stroke-dasharray="80 200"/>
            </svg>
            <img src="{{ asset('images/simbape_icon_transparan.png') }}" alt="" class="absolute inset-0 w-full h-full object-contain p-1.5">
        </div>
        <div class="text-sm font-medium text-slate-600">
            {{ $slot }}
        </div>
    </div>
</div>
