<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Export Buku Penerimaan ke Excel -- kolom PERSIS tabel yg sudah tampil di
 * `livewire.persediaan.buku-penerimaan.index`, cocok `docs/BUKU PENERIMAAN
 * .xlsx` (Dokumen Faktur & Bukti Penerimaan B.A. masing2 grup 2 sub-kolom
 * Nomor/Tanggal, lihat memory session "laporan-persediaan-design"). Sumber
 * `$daftar` sudah UNION Pengadaan+Hibah level item dari komponen (object
 * seragam), export ini murni format ulang, tidak query ulang.
 */
class BukuPenerimaanExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithMapping
{
    private int $nomor = 0;

    public function __construct(
        private Collection $daftar,
        private string $namaOpd,
        private string $tahun,
        private float $totalNilai,
    ) {
    }

    public function collection(): Collection
    {
        return $this->daftar;
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function map($r): array
    {
        $this->nomor++;

        return [
            $this->nomor,
            $r->tanggal?->format('d/m/Y'),
            $r->dari,
            $r->no_dokumen,
            $r->tgl_dokumen?->format('d/m/Y'),
            $r->nama_barang,
            (float) $r->kuantitas,
            $r->satuan,
            (float) $r->harga_satuan,
            (float) $r->subtotal,
            $r->no_bap,
            $r->tgl_bap?->format('d/m/Y'),
            $r->keterangan,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'BUKU PENERIMAAN TAHUN ' . $this->tahun);
                $sheet->mergeCells('A1:M1');
                $sheet->setCellValue('A2', $this->namaOpd);
                $sheet->mergeCells('A2:M2');
                $sheet->getStyle('A1:A2')->getFont()->setBold(true);
                $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue('A3', 'No');
                $sheet->setCellValue('B3', 'Tanggal');
                $sheet->setCellValue('C3', 'Dari');
                $sheet->setCellValue('D3', 'Dokumen Faktur');
                $sheet->setCellValue('F3', 'Nama Barang');
                $sheet->setCellValue('G3', 'Banyaknya');
                $sheet->setCellValue('H3', 'Satuan');
                $sheet->setCellValue('I3', 'Harga Satuan');
                $sheet->setCellValue('J3', 'Jumlah Harga');
                $sheet->setCellValue('K3', 'Bukti Penerimaan B.A. Penerimaan');
                $sheet->setCellValue('M3', 'Ket');

                foreach (['A', 'B', 'C', 'F', 'G', 'H', 'I', 'J', 'M'] as $col) {
                    $sheet->mergeCells("{$col}3:{$col}4");
                }
                $sheet->mergeCells('D3:E3');
                $sheet->mergeCells('K3:L3');

                $sheet->setCellValue('D4', 'Nomor');
                $sheet->setCellValue('E4', 'Tanggal');
                $sheet->setCellValue('K4', 'Nomor');
                $sheet->setCellValue('L4', 'Tanggal');

                $headerRange = 'A3:M4';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle("A3:M{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                $sheet->setCellValue('I' . ($lastRow + 1), 'Total');
                $sheet->mergeCells('A' . ($lastRow + 1) . ':I' . ($lastRow + 1));
                $sheet->setCellValue('J' . ($lastRow + 1), $this->totalNilai);
                $sheet->getStyle('A' . ($lastRow + 1) . ':J' . ($lastRow + 1))->getFont()->setBold(true);
            },
        ];
    }
}
