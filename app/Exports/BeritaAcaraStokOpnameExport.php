<?php

namespace App\Exports;

use App\Models\StokOpnameFisik;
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
 * Export "Berita Acara Stok Opname Persediaan BMD" ke Excel -- kolom PERSIS
 * `docs/STOCK OPNAME.xlsx` (No | Nama Barang | Satuan | Sisa Menurut Buku
 * Persediaan | Sisa Menurut Stok Opname | Selisih [Lebih/Kurang, DIPECAH 2
 * kolom spt grid kerja di layar, bukan 1 kolom gabung] | Harga Satuan |
 * Harga Total | Ket), PLUS blok tanda tangan Pengurus Barang (Nama +
 * Pangkat/Golongan) di bawah tabel -- bagian yg TIDAK ADA di export 3
 * Laporan sebelumnya (itu laporan baca-doang, ini dokumen formal BAP).
 * Lihat memory session "laporan-persediaan-design" bagian "Berita Acara
 * Stok Opname" utk pemetaan kolom resmi.
 */
class BeritaAcaraStokOpnameExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithMapping
{
    private int $nomor = 0;

    public function __construct(private StokOpnameFisik $sesi)
    {
    }

    public function collection(): Collection
    {
        return $this->sesi->item;
    }

    public function startCell(): string
    {
        // Header (judul+info 2 baris kosong+header tabel 2-baris) berakhir
        // di row9 -- data WAJIB mulai row10, PERSIS 1 baris sesudahnya,
        // BUKAN row8 (pernah salah, header nimpa baris data pertama, kelas
        // bug yg sama persis spt di 3 export Laporan sebelumnya -- selalu
        // re-verify posisi baris via PhpSpreadsheet re-read, jangan percaya
        // hitungan manual doang).
        return 'A10';
    }

    public function map($it): array
    {
        $this->nomor++;

        $selisih = $it->selisih;

        return [
            $this->nomor,
            $it->barang?->nama,
            $it->barang?->satuan,
            (float) $it->sisa_buku,
            (float) $it->sisa_fisik,
            $selisih > 0 ? $selisih : null,
            $selisih < 0 ? abs($selisih) : null,
            (float) $it->harga_satuan,
            (float) $it->harga_total,
            $it->keterangan,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sesi = $this->sesi;

                $sheet->setCellValue('A1', 'BERITA ACARA STOK OPNAME PERSEDIAAN BMD');
                $sheet->mergeCells('A1:J1');
                $sheet->setCellValue('A2', $sesi->opd?->nama . ($sesi->unitKerja ? ' -- UPT ' . $sesi->unitKerja->nama : ''));
                $sheet->mergeCells('A2:J2');
                $sheet->getStyle('A1:A2')->getFont()->setBold(true);
                $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue('A4', 'No Transaksi');
                $sheet->setCellValue('C4', ': ' . $sesi->no_transaksi);
                $sheet->setCellValue('A5', 'Tanggal Opname');
                $sheet->setCellValue('C5', ': ' . $sesi->tgl_opname?->format('d/m/Y'));
                $sheet->setCellValue('A6', 'Status');
                $sheet->setCellValue('C6', ': ' . ($sesi->status === 'tutup' ? 'Tutup -- Disetujui' : 'Buka'));

                $sheet->setCellValue('A8', 'No');
                $sheet->setCellValue('B8', 'Nama Barang');
                $sheet->setCellValue('C8', 'Satuan');
                $sheet->setCellValue('D8', 'Sisa Menurut Buku Persediaan');
                $sheet->setCellValue('E8', 'Sisa Menurut Stok Opname');
                $sheet->setCellValue('F8', 'Selisih');
                $sheet->setCellValue('H8', 'Harga Satuan');
                $sheet->setCellValue('I8', 'Harga Total');
                $sheet->setCellValue('J8', 'Ket');

                foreach (['A', 'B', 'C', 'D', 'E', 'H', 'I', 'J'] as $col) {
                    $sheet->mergeCells("{$col}8:{$col}9");
                }
                $sheet->mergeCells('F8:G8');
                $sheet->setCellValue('F9', 'Lebih');
                $sheet->setCellValue('G9', 'Kurang');

                $headerRange = 'A8:J9';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle("A8:J{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                $totalRow = $lastRow + 1;
                $sheet->setCellValue("H{$totalRow}", 'Total');
                $sheet->mergeCells("A{$totalRow}:H{$totalRow}");
                $sheet->setCellValue("I{$totalRow}", (float) $this->sesi->item->sum(fn ($it) => $it->harga_total));
                $sheet->getStyle("A{$totalRow}:I{$totalRow}")->getFont()->setBold(true);

                // Blok tanda tangan Pengurus Barang -- SATU-SATUNYA bagian
                // yg beda dari export 3 Laporan (itu laporan baca-doang,
                // ini dokumen formal siap tanda tangan).
                $ttdRow = $totalRow + 3;
                $sheet->setCellValue("F{$ttdRow}", 'Mengetahui,');
                $sheet->setCellValue("F" . ($ttdRow + 1), 'Pengurus Barang');
                $sheet->setCellValue("F" . ($ttdRow + 5), $sesi->pengurusBarang?->nama);
                $sheet->getStyle("F" . ($ttdRow + 5))->getFont()->setBold(true)->setUnderline(true);
                $sheet->setCellValue("F" . ($ttdRow + 6), $sesi->pangkat_golongan);
                $sheet->mergeCells("F{$ttdRow}:J{$ttdRow}");
                $sheet->mergeCells("F" . ($ttdRow + 1) . ":J" . ($ttdRow + 1));
                $sheet->mergeCells("F" . ($ttdRow + 5) . ":J" . ($ttdRow + 5));
                $sheet->mergeCells("F" . ($ttdRow + 6) . ":J" . ($ttdRow + 6));
                $sheet->getStyle("F{$ttdRow}:J" . ($ttdRow + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F" . ($ttdRow + 5) . ":J" . ($ttdRow + 6))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}
