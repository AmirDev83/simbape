@extends('layouts.guest')
@section('title', 'Beranda')

@section('content')
<div class="min-h-screen relative overflow-hidden bg-bg-primary">
    <div class="absolute inset-0 z-0 opacity-20 pointer-events-none">
        <svg class="absolute inset-0 w-full h-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid-pattern" width="60" height="60" patternUnits="userSpaceOnUse">
                    <path d="M 60 0 L 0 0 0 60" fill="none" stroke="currentColor" stroke-width="0.5" class="text-slate-500"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid-pattern)"/>
        </svg>
    </div>
    <div class="absolute bottom-0 left-0 right-0 h-[40vh] z-0 pointer-events-none overflow-hidden">
        <div class="absolute bottom-0 left-[-10%] right-[-10%] h-full bg-gradient-to-t from-primary/20 to-transparent rounded-[100%] blur-3xl translate-y-1/2"></div>
    </div>

    {{-- Nav --}}
    <nav class="relative z-10 flex items-center justify-between px-6 sm:px-10 py-5">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/simbape_logo_transparan.png') }}" alt="SIMBAPE" class="h-9 max-w-full object-contain">
        </div>
        @auth
            <a href="{{ route('modules.index') }}" class="btn-primary text-sm py-2 px-4">Ke Aplikasi</a>
        @else
            <a href="{{ route('login') }}" class="btn-primary text-sm py-2 px-4">Masuk</a>
        @endauth
    </nav>

    {{-- Hero --}}
    <div class="relative z-10 text-center px-6 pt-8 pb-16">
        <h1 class="text-3xl sm:text-4xl font-bold text-slate-800 mb-3">Sistem Informasi Manajemen Barang Persediaan</h1>
        <p class="text-slate-500 text-base sm:text-lg max-w-2xl mx-auto">Pemerintah Kabupaten Padang Lawas Utara</p>
    </div>

    <div class="relative z-10 max-w-5xl mx-auto px-6 pb-20 space-y-14">
        {{-- Pengumuman --}}
        <section>
            <div class="flex items-center gap-3 mb-5">
                <div class="w-9 h-9 rounded-lg bg-primary/10 flex items-center justify-center text-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                </div>
                <h2 class="text-xl font-bold text-slate-800">Pengumuman</h2>
            </div>

            @if($pengumuman->isEmpty())
                <div class="glass rounded-xl p-8 text-center text-slate-500 text-sm">Belum ada pengumuman.</div>
            @else
                <div class="grid sm:grid-cols-2 gap-4">
                    @foreach($pengumuman as $item)
                        <div class="glass rounded-xl overflow-hidden hover:-translate-y-0.5 transition-transform duration-200">
                            @if($item->gambar)
                                <img src="{{ Storage::url($item->gambar) }}" alt="" class="w-full h-36 object-cover">
                            @endif
                            <div class="p-4">
                                <div class="text-xs text-slate-500 mb-1">{{ \Carbon\Carbon::parse($item->dipublikasikan_pada ?? $item->created_at)->locale('id')->translatedFormat('d F Y') }}</div>
                                <h3 class="font-semibold text-slate-800 mb-1">{{ $item->judul }}</h3>
                                @if($item->konten)
                                    <p class="text-sm text-slate-500 line-clamp-3">{{ strip_tags($item->konten) }}</p>
                                @endif
                                @if($item->berkas)
                                    <a href="{{ Storage::url($item->berkas) }}" target="_blank" class="mt-3 inline-flex items-center gap-1.5 text-xs text-primary hover:underline">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        Lihat lampiran
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Regulasi --}}
        <section>
            <div class="flex items-center gap-3 mb-5">
                <div class="w-9 h-9 rounded-lg bg-emerald-500/10 flex items-center justify-center text-emerald-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <h2 class="text-xl font-bold text-slate-800">Regulasi & Peraturan</h2>
            </div>

            @if($regulasi->isEmpty())
                <div class="glass rounded-xl p-8 text-center text-slate-500 text-sm">Belum ada regulasi yang dipublikasikan.</div>
            @else
                <div class="glass rounded-xl divide-y divide-slate-200/60">
                    @foreach($regulasi as $item)
                        <div class="flex items-center justify-between gap-4 p-4">
                            <div class="min-w-0">
                                <div class="font-medium text-slate-800 truncate">{{ $item->judul }}</div>
                                @if($item->konten)
                                    <div class="text-xs text-slate-500 truncate">{{ $item->konten }}</div>
                                @endif
                            </div>
                            @if($item->berkas)
                                <a href="{{ route('pengumuman.unduh', $item->id) }}" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors text-xs font-medium">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    Unduh
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <footer class="relative z-10 text-center pb-10">
        <p class="text-xs text-slate-500">SIMBAPE &copy; {{ date('Y') }} Kab. Padang Lawas Utara</p>
    </footer>
</div>
@endsection
