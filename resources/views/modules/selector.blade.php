@extends('layouts.guest')
@section('title', 'Pilih Modul')

@section('content')
@php
    // Warna per modul (FSD §4.2 + §8 backlog #1) — dibaca dari kolom
    // `modul.warna` (migrasi 2026_08_08_090001), BUKAN mapping hardcode
    // per `kode` lagi. Modul baru dari Admin ▸ Modul Sistem otomatis
    // dapat warnanya sendiri tanpa perlu ubah Blade ini. Baris lama
    // sudah di-backfill migrasi dgn nilai hex yg sama persis dgn mapping
    // lama, jadi tidak ada perubahan visual.
    $defaultColor = '#64748b';
@endphp
<div class="min-h-screen flex flex-col items-center justify-center p-6 relative overflow-hidden" style="background:#0b1220;">

    {{-- Ambient glow, subtle --}}
    <div class="absolute inset-0 pointer-events-none" style="background:
        radial-gradient(circle at 15% 10%, rgba(249,115,22,0.10), transparent 35%),
        radial-gradient(circle at 85% 15%, rgba(59,130,246,0.10), transparent 35%),
        radial-gradient(circle at 50% 90%, rgba(20,184,166,0.08), transparent 40%);"></div>

    {{-- Header --}}
    <div class="mb-12 flex flex-col md:flex-row items-center md:items-start justify-between w-full max-w-5xl gap-6 relative z-10">
        <div>
            <div class="flex items-center gap-3 mb-6 justify-center md:justify-start">
                <img src="{{ asset('images/logo_simbape.png') }}" alt="SIMBAPE Logo" class="h-10">
                <span class="text-xl font-bold tracking-wider text-white">SIMBAPE</span>
            </div>

            <h1 class="text-3xl font-bold text-white mb-2 text-center md:text-left">Selamat Datang, {{ auth()->user()->pegawai->nama ?? auth()->user()->username }}</h1>
            <p class="text-slate-400 text-center md:text-left">Pilih modul yang ingin Anda gunakan</p>
        </div>

        <div class="flex items-center gap-3 bg-slate-800/70 border border-slate-700/60 rounded-full pl-2 pr-4 py-1.5 shadow-lg backdrop-blur">
            <div class="w-8 h-8 rounded-full bg-slate-700 overflow-hidden flex-shrink-0 flex items-center justify-center text-xs font-bold text-white">
                {{ substr(auth()->user()->pegawai->nama ?? auth()->user()->username, 0, 1) }}
            </div>
            <span class="text-sm font-medium text-slate-300">
                {{ auth()->user()->pegawai->opd->nama ?? 'Administrator' }} &bull; {{ auth()->user()->level->nama ?? 'Pengguna' }}
            </span>
        </div>
    </div>

    {{-- Cards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 w-full max-w-5xl relative z-10">

        @foreach($modules as $module)
            @php
                $hex = $module->warna ?: $defaultColor;
            @endphp

            @if($module->has_access)
                <a href="{{ route('modules.select', $module->kode) }}" class="block group">
                    <div class="h-full rounded-2xl p-6 transition-all duration-300 transform group-hover:-translate-y-1 relative overflow-hidden"
                         style="background: linear-gradient(160deg, rgba(30,41,59,0.9), rgba(15,23,42,0.9));
                                border: 2px solid {{ $hex }}4D;
                                box-shadow: 0 0 0 rgba(0,0,0,0);
                                transition: box-shadow .3s, border-color .3s, transform .3s;"
                         onmouseover="this.style.boxShadow='0 0 30px {{ $hex }}4D'; this.style.borderColor='{{ $hex }}CC';"
                         onmouseout="this.style.boxShadow='0 0 0 rgba(0,0,0,0)'; this.style.borderColor='{{ $hex }}4D';">

                        {{-- Icon --}}
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-6 relative z-10"
                             style="background: {{ $hex }}1A; border: 1px solid {{ $hex }}40;">
                            @if($module->kode == 'administrator')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            @elseif($module->kode == 'master_data')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                            @elseif($module->kode == 'anggaran')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            @elseif($module->kode == 'pengadaan')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.994-4.708 2.602-7.202.245-1.005-.44-1.983-1.464-2.005L7.5 5.25M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                            @elseif($module->kode == 'operasional')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            @elseif($module->kode == 'laporan')
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            @else
                                <svg class="w-7 h-7" style="color: {{ $hex }};" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            @endif
                        </div>

                        <h2 class="text-2xl font-bold text-white mb-1 relative z-10">{{ $module->nama }}</h2>
                        <p class="text-slate-400 text-sm relative z-10">{{ $module->menu_count }} menu tersedia</p>

                        @if($module->kode == 'administrator')
                            <div class="mt-8 relative z-10">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium"
                                      style="background: {{ $hex }}1A; color: {{ $hex }}; border: 1px solid {{ $hex }}40;">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    Terproteksi
                                </span>
                            </div>
                        @endif
                    </div>
                </a>
            @else
                <div class="h-full rounded-2xl p-6 flex flex-col items-center justify-center opacity-80 cursor-not-allowed" style="background: rgba(30,41,59,0.5); border: 2px solid rgba(51,65,85,0.6);">
                    <svg class="w-8 h-8 text-slate-500 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span class="text-slate-400 font-medium">Tidak ada akses</span>
                </div>
            @endif
        @endforeach

    </div>

    <div class="mt-12 text-slate-500 text-sm relative z-10 text-center">
        Dapat diubah kapan saja melalui tombol Ganti Modul di navbar
    </div>
</div>
@endsection
