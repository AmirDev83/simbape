<?php

namespace App\Livewire\Concerns;

/**
 * Jumlah baris per halaman yang seragam di semua tabel (pasangan <x-paginasi>).
 * Dipakai bersama WithPagination: `use WithPagination, DenganPerPage;` lalu `->paginate($this->perPage)`.
 */
trait DenganPerPage
{
    public int $perPage = 25;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 25, 50, 100], true)) {
            $this->perPage = 25;
        }

        $this->resetPage();
    }
}
