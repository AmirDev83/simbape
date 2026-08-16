@extends('layouts.app')

@section('title', 'Dashboard')

@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Dashboard {{ session('active_module')->nama ?? '' }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>
</div>
@endsection

@section('content')
<div class="card-simbape flex flex-col items-center justify-center py-20">
    <svg class="w-16 h-16 text-slate-500 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
    <h2 class="text-xl font-bold text-slate-800 mb-2">Area Dashboard</h2>
    <p class="text-slate-500 max-w-md text-center">Silahkan pilih menu di sebelah kiri. Halaman dashboard khusus untuk modul ini akan dibangun pada iterasi berikutnya.</p>
</div>
@endsection
