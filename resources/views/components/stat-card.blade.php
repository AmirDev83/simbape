{{--
    Kartu statistik reusable -- gaya ikon kotak solid + angka + bar proporsi
    opsional (2026-08-10, v3.54). Diekstrak dari 4 kartu statistik RKA
    (FSD §9 v3.49) supaya modul lain bisa pakai pola yg sama tanpa
    hardcode warna per halaman -- lihat backlog FSD §8 #21 (ditutup).

    Props:
    - color: 'info' (default, biru) | 'success' (hijau) | 'warning' (amber) | 'danger' (merah) | 'accent' (ungu)
    - label: judul kecil di atas angka
    - value: angka besar (string sudah diformat, mis. "Rp 1.000.000")
    - caption: teks kecil opsional di bawah angka (dipakai kalau `percent` null)
    - percent + percentLabel: kalau diisi, tampilkan bar proporsi + label alih2 `caption`

    Slot:
    - icon: SVG ikon (24x24 viewBox, currentColor) buat kotak ikon kiri
--}}
@props(['color' => 'info', 'label', 'value', 'caption' => null, 'percent' => null, 'percentLabel' => null])
@php
    $palet = match ($color) {
        'success' => ['border' => 'border-success', 'bg' => 'bg-success', 'text' => 'text-success'],
        'warning' => ['border' => 'border-warning', 'bg' => 'bg-warning', 'text' => 'text-warning'],
        'danger'  => ['border' => 'border-danger', 'bg' => 'bg-danger', 'text' => 'text-danger'],
        'accent'  => ['border' => 'border-accent', 'bg' => 'bg-accent', 'text' => 'text-accent'],
        default   => ['border' => 'border-info', 'bg' => 'bg-info', 'text' => 'text-info'],
    };
@endphp
<div class="rounded-xl border-t-4 {{ $palet['border'] }} bg-white shadow-sm p-4">
    <div class="flex items-center gap-2.5 mb-2">
        <div class="w-9 h-9 rounded-lg {{ $palet['bg'] }} text-white flex items-center justify-center shrink-0">
            {{ $icon ?? '' }}
        </div>
        <p class="text-xs text-slate-500 font-medium">{{ $label }}</p>
    </div>
    <p class="text-xl font-bold font-mono text-slate-800 truncate">{{ $value }}</p>
    @if($percent !== null)
        <div class="flex items-center justify-between text-xs text-slate-500 mt-1">
            <span>{{ $percentLabel }}</span><span class="font-semibold {{ $palet['text'] }}">{{ $percent }}%</span>
        </div>
        <div class="h-1.5 rounded-full bg-slate-100 mt-1 overflow-hidden"><div class="h-full {{ $palet['bg'] }} rounded-full" style="width: {{ $percent }}%"></div></div>
    @elseif($caption)
        <p class="text-xs text-slate-500 mt-0.5">{{ $caption }}</p>
    @endif
</div>
