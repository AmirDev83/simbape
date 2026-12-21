<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export RKA ke Excel (2026-08-10, v3.55) -- pertama kali `maatwebsite/excel`
 * (sudah terpasang lama tapi belum pernah dipakai di app manapun) dipakai
 * beneran. Query dikirim SUDAH JADI dari `RencanaAnggaran\Index::exportExcel()`
 * (OPD/UPT/Tahun + filter pencarian aktif kalau ada -- SAMA persis dgn yg
 * lagi ditampilkan di tabel, minus pagination), bukan dibangun ulang di sini.
 */
class RencanaAnggaranExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private Builder $query)
    {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'No RKA', 'No Dokumen', 'Sub Kegiatan', 'Rekening', 'Sumber Dana',
            'PPTK', 'Pagu Anggaran', 'Total Rincian', 'Sisa Pagu', 'Status',
        ];
    }

    public function map($rka): array
    {
        return [
            $rka->no_rka,
            $rka->no_dokumen,
            trim(($rka->subKegiatan?->kode ?? '') . ' ' . ($rka->subKegiatan?->nama ?? '')),
            trim(($rka->kodeAnggaran?->kode ?? '') . ' ' . ($rka->kodeAnggaran?->nama ?? '')),
            $rka->sumberDana?->nama,
            $rka->pptk?->nama,
            (float) $rka->pagu_anggaran,
            (float) $rka->total_rincian,
            (float) $rka->pagu_anggaran - (float) $rka->total_rincian,
            \App\Models\RencanaAnggaran::STATUS_LABEL[$rka->status] ?? $rka->status,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
