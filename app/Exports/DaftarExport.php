<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Ekspor daftar transaksi (1 baris per barang) sesuai filter yang sedang tampil. */
class DaftarExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private array $judul, private array $baris)
    {
    }

    public function headings(): array
    {
        return $this->judul;
    }

    public function array(): array
    {
        return $this->baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
