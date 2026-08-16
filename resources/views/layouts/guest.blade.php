<!DOCTYPE html>
<html lang="id" data-theme="simbape">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMBAPE') &mdash; Sistem Informasi Manajemen Barang Persediaan</title>
    <meta name="description" content="Sistem Informasi Manajemen Barang Persediaan - Pemerintah Kabupaten Padang Lawas Utara">
    <link rel="icon" type="image/png" href="{{ asset('images/logo_simbape.png') }}">

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Livewire Styles --}}
    @livewireStyles
</head>
<body class="bg-bg-primary text-slate-800 min-h-screen" x-data>

    <x-page-loader />

    @yield('content')
    {{ isset($slot) ? $slot : '' }}

    {{-- Livewire Scripts --}}
    @livewireScripts
    {{-- Toast dipicu via Livewire::dispatch('notify', ...), lihat catatan
         di layouts/app.blade.php -- blok <script> lama dihapus 2026-08-09. --}}

    @stack('scripts')
</body>
</html>
