@php
    $scroll = "(\$el.closest('body') || document.querySelector('body')).scrollIntoView()";
    $nama = $paginator->getPageName();
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $kotak = 'px-3.5 py-2 text-sm border-l border-slate-200 first:border-l-0';
    $aktif = $kotak . ' bg-primary text-white font-semibold';
    $biasa = $kotak . ' bg-white text-slate-600 hover:bg-slate-50';
    $mati = $kotak . ' bg-white text-slate-400 cursor-default';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Halaman" class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Menampilkan {{ $angka($paginator->firstItem()) }} sampai {{ $angka($paginator->lastItem()) }} dari {{ $angka($paginator->total()) }} entri</p>

            <div class="inline-flex flex-wrap overflow-hidden rounded-lg border border-slate-200 shadow-sm">
                @if ($paginator->onFirstPage())
                    <span class="{{ $mati }}">Sebelumnya</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $nama }}')" x-on:click="{{ $scroll }}" class="{{ $biasa }}">Sebelumnya</button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="{{ $mati }}">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            <span wire:key="paginator-{{ $nama }}-page{{ $page }}" class="contents">
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="{{ $aktif }}">{{ $angka($page) }}</span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $nama }}')" x-on:click="{{ $scroll }}" class="{{ $biasa }}">{{ $angka($page) }}</button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $nama }}')" x-on:click="{{ $scroll }}" class="{{ $biasa }}">Selanjutnya</button>
                @else
                    <span class="{{ $mati }}">Selanjutnya</span>
                @endif
            </div>
        </nav>
    @endif
</div>
