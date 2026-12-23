@php
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $nama = $paginator->getPageName();
    $tombol = 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white';
@endphp

{{-- Cadangan untuk ->links() yang belum memakai <x-paginasi> (tanpa pilihan "Baris"). Gaya sama: "1–25 dari N · ‹ 1 / 13 ›". --}}
<div>
    @if ($paginator->total() > 0)
        <nav role="navigation" aria-label="Halaman" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3 text-sm text-slate-600">
            <p>{{ $angka($paginator->firstItem()) }}–{{ $angka($paginator->lastItem()) }} dari {{ $angka($paginator->total()) }} data</p>

            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousPage('{{ $nama }}')" @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya" class="{{ $tombol }}">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                </button>
                <span class="min-w-[4.5rem] text-center font-medium text-slate-800">{{ $angka($paginator->currentPage()) }} / {{ $angka($paginator->lastPage()) }}</span>
                <button type="button" wire:click="nextPage('{{ $nama }}')" @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya" class="{{ $tombol }}">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.3 14.7a1 1 0 0 1 0-1.4l3.3-3.3-3.3-3.3a1 1 0 0 1 1.4-1.4l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 0 1-1.4 0Z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </nav>
    @endif
</div>
