@props([
    'paginator',          // LengthAwarePaginator dari komponen Livewire yang memakai WithPagination
    'satuan' => 'data',   // "tarif", "pegawai", dst
    'opsi' => [10, 25, 50, 100],
])

{{--
    Footer tabel: "1–25 dari 12.294 tarif · Baris [25] · ‹ 1 / 492 ›".
    Komponen induk wajib punya `public int $perPage` (dan paginate($this->perPage)); ganti jumlah baris
    memanggil resetPage() di induk (updatedPerPage).
--}}
@php $nama = $paginator->getPageName(); $angka = fn ($n) => number_format((int) $n, 0, ',', '.'); @endphp

@if ($paginator->total() > 0)
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3 text-sm text-slate-600">
        <p>{{ $angka($paginator->firstItem()) }}–{{ $angka($paginator->lastItem()) }} dari {{ $angka($paginator->total()) }} {{ $satuan }}</p>

        <div class="flex items-center gap-4">
            <label class="flex items-center gap-2">
                <span>Baris</span>
                <select wire:model.live="perPage" class="rounded-lg border border-slate-300 bg-white py-1.5 pl-3 pr-8 text-sm text-slate-900 focus:border-primary focus:ring-primary">
                    @foreach ($opsi as $n)
                        <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                </select>
            </label>

            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousPage('{{ $nama }}')" @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.7 5.3a1 1 0 0 1 0 1.4L9.4 10l3.3 3.3a1 1 0 1 1-1.4 1.4l-4-4a1 1 0 0 1 0-1.4l4-4a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                </button>
                <span class="min-w-[4.5rem] text-center font-medium text-slate-800">{{ $angka($paginator->currentPage()) }} / {{ $angka($paginator->lastPage()) }}</span>
                <button type="button" wire:click="nextPage('{{ $nama }}')" @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.3 14.7a1 1 0 0 1 0-1.4l3.3-3.3-3.3-3.3a1 1 0 0 1 1.4-1.4l4 4a1 1 0 0 1 0 1.4l-4 4a1 1 0 0 1-1.4 0Z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </div>
    </div>
@endif
