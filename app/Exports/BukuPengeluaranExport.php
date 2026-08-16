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
 * Export Buku Pengeluaran ke Excel -- kolom PERSIS tabel yg sudah tampil di
 * `livewire.persediaan.buku-pengeluaran.index`, cocok 1:1 dgn
 * `docs/BUKU PENGELUARAN .xlsx` (0 gap kolom, lihat memory session
 * "laporan-persediaan-design").
 */
class BukuPengeluaranExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithMapping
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
        return 'A4';
    }

    public function map($it): array
    {
        $this->nomor++;

        return [
            $this->nomor,
            $it->pemakaian?->diverifikasi_pada?->format('d/m/Y'),
            $it->pemakaian?->no_transaksi,
            $it->barang?->nama,
            (float) $it->kuantitas,
            (float) $it->harga_satuan,
            (float) $it->subtotal,
            $it->pemakaian?->ruangan?->nama,
            $it->pemakaian?->keterangan,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'BUKU PENGELUARAN TAHUN ' . $this->tahun);
                $sheet->mergeCells('A1:I1');
                $sheet->setCellValue('A2', $this->namaOpd);
                $sheet->mergeCells('A2:I2');

                $sheet->getStyle('A1:A2')->getFont()->setBold(true);
                $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $headings = ['No', 'Tanggal', 'Nomor Urut', 'Nama Barang', 'Banyaknya', 'Harga Satuan', 'Jumlah Harga', 'Untuk', 'Ket'];
                foreach ($headings as $i => $label) {
                    $sheet->setCellValueByColumnAndRow($i + 1, 3, $label);
                }

                $sheet->getStyle('A3:I3')->getFont()->setBold(true);
                $sheet->getStyle('A3:I3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);

                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle("A3:I{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                $sheet->setCellValue("F" . ($lastRow + 1), 'Total');
                $sheet->mergeCells("A" . ($lastRow + 1) . ":F" . ($lastRow + 1));
                $sheet->setCellValue("G" . ($lastRow + 1), $this->totalNilai);
                $sheet->getStyle("A" . ($lastRow + 1) . ":G" . ($lastRow + 1))->getFont()->setBold(true);
            },
        ];
    }
}
