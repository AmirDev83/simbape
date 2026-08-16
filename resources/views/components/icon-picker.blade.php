@props(['wireModel', 'selected' => null])

@php
    $iconList = ['home', 'cog-6-tooth', 'users', 'building-office', 'building-office-2', 'document-text', 'megaphone', 'clipboard-document-list', 'adjustments-horizontal', 'squares-2x2', 'bars-3', 'lock-closed', 'shield-check', 'user-circle', 'user-group', 'chart-bar', 'chart-pie', 'document-duplicate', 'arrow-path', 'exclamation-circle', 'folder', 'calendar', 'bell', 'inbox', 'key', 'lock-open', 'photo', 'paper-clip', 'arrow-down-tray', 'hand-thumb-up', 'newspaper', 'envelope', 'star', 'flag', 'shield-exclamation', 'scissors'];
@endphp

<div x-data="{ open: false, search: '' }" class="relative" wire:key="icon-picker-{{ $wireModel }}">
    <button type="button" @click="open = !open" @click.outside="open = false" class="w-full form-input flex items-center justify-between bg-black/5 hover:bg-black/10">
        <div class="flex items-center gap-2">
            @if($selected)
                <div class="w-5 h-5 text-primary">@include('components.icon', ['name' => $selected, 'class' => 'w-5 h-5'])</div>
                <span class="text-slate-800">{{ $selected }}</span>
            @else
                <span class="text-slate-500">Pilih Ikon...</span>
            @endif
        </div>
        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </button>

    <div x-show="open" x-transition x-cloak class="absolute z-50 left-0 bottom-full mb-1 w-[340px] bg-white border border-slate-200 rounded-xl shadow-2xl p-3">
        <input x-model="search" type="text" class="form-input mb-3 text-sm py-2" placeholder="Cari ikon...">
        <div class="grid grid-cols-5 gap-2 max-h-56 overflow-y-auto custom-scrollbar p-1">
            @foreach($iconList as $ic)
                <button type="button"
                        x-show="'{{ $ic }}'.includes(search.toLowerCase())"
                        @click="$wire.set('{{ $wireModel }}', '{{ $ic }}'); open = false"
                        class="w-12 h-12 flex items-center justify-center rounded-xl border transition-colors"
                        :class="$wire.{{ $wireModel }} === '{{ $ic }}' ? 'border-primary bg-primary/10 text-primary' : 'border-slate-200 text-slate-500 hover:text-slate-800 hover:border-slate-400 hover:bg-slate-50'"
                        title="{{ $ic }}">
                    @include('components.icon', ['name' => $ic, 'class' => 'w-6 h-6'])
                </button>
            @endforeach
        </div>
    </div>
</div>
