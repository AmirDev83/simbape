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
 * Export Laporan Persediaan ke Excel -- kolom PERSIS tabel yg sudah tampil
 * di `livewire.persediaan.laporan-persediaan.index` (No | Nama Barang |
 * Satuan | Saldo Awal Januari [Jumlah,Nilai] | Masuk/Pembelian [Jumlah,Nilai]
 * | Keluar/Pemakaian [Jumlah,Nilai] | Saldo Akhir Desember [Jumlah,Nilai]),
 * BUKAN raw 4-sub-kolom `docs/LAPORAN PERSEDIAAN .xlsx` (template resminya
 * py Jumlah/Satuan/Harga Satuan/Nilai per blok -- disederhanakan pas
 * implementasi jadi 2 sub-kolom/blok + 1 kolom Satuan tunggal, lihat
 * memory session "laporan-persediaan-design"). Header 2 baris + cell
 * merge biar strukturnya tetap kebaca kayak buku besar resmi.
 */
class LaporanPersediaanExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithMapping
{
    private int $nomor = 0;

    public function __construct(
        private Collection $daftar,
        private string $namaOpd,
        private string $tahun,
    ) {
    }

    public function collection(): Collection
    {
        return $this->daftar;
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function map($s): array
    {
        $this->nomor++;

        return [
            $this->nomor,
            $s->nama_barang,
            $s->satuan,
            (float) $s->qty_awal,
            (float) $s->nilai_awal,
            (float) $s->qty_masuk,
            (float) $s->nilai_masuk,
            (float) $s->qty_keluar,
            (float) $s->nilai_keluar,
            (float) $s->qty_akhir,
            (float) $s->nilai_akhir,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'LAPORAN PERSEDIAAN TAHUN ' . $this->tahun);
                $sheet->mergeCells('A1:K1');
                $sheet->setCellValue('A2', $this->namaOpd);
                $sheet->mergeCells('A2:K2');

                // insertNewRowBefore(3,2) menyisipkan 2 baris KOSONG di posisi 3-4
                // (mendorong data yg sudah tertulis dari row3 turun ke row5) --
                // header tabel ganda WAJIB ditulis ke baris 3-4 yg baru kosong itu,
                // BUKAN 4-5 (off-by-one lama nimpa baris data pertama, sudah
                // dibuktikan lewat pembacaan ulang file .xlsx sungguhan).
                $sheet->insertNewRowBefore(3, 2);

                $sheet->setCellValue('A3', 'No');
                $sheet->setCellValue('B3', 'Nama Barang Pakai Habis');
                $sheet->setCellValue('C3', 'Satuan');
                $sheet->setCellValue('D3', 'Saldo Awal Januari');
                $sheet->setCellValue('F3', 'Masuk/Pembelian (Setahun)');
                $sheet->setCellValue('H3', 'Keluar/Pemakaian (Setahun)');
                $sheet->setCellValue('J3', 'Saldo Akhir Desember');

                foreach (['A', 'B', 'C'] as $col) {
                    $sheet->mergeCells("{$col}3:{$col}4");
                }
                foreach (['D' => 'E', 'F' => 'G', 'H' => 'I', 'J' => 'K'] as $start => $end) {
                    $sheet->mergeCells("{$start}3:{$end}3");
                }

                $sheet->setCellValue('D4', 'Jumlah');
                $sheet->setCellValue('E4', 'Nilai (Rp)');
                $sheet->setCellValue('F4', 'Jumlah');
                $sheet->setCellValue('G4', 'Nilai (Rp)');
                $sheet->setCellValue('H4', 'Jumlah');
                $sheet->setCellValue('I4', 'Nilai (Rp)');
                $sheet->setCellValue('J4', 'Jumlah');
                $sheet->setCellValue('K4', 'Nilai (Rp)');

                $headerRange = 'A3:K4';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
                $sheet->getStyle('A1:A2')->getFont()->setBold(true);
                $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $lastRow = $sheet->getHighestRow();
                $fullRange = "A4:K{$lastRow}";
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
