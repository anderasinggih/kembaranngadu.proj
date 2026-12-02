<?php

namespace App\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        protected SlaService $slaService
    ) {}

    /**
     * Stream an XLSX report export for a filtered ticket collection.
     */
    public function exportTicketsXlsx(Collection $pengaduans): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $columns = [
            'Kode Tracking', 'Tanggal Masuk', 'Pelapor', 'Judul Laporan',
            'Kategori', 'Lokasi', 'Status', 'Prioritas', 'SLA Status', 'Rating IKM', 'Komentar Pelayanan',
        ];

        foreach ($columns as $i => $title) {
            $sheet->setCellValue([$i + 1, 1], $title);
        }

        foreach ($pengaduans as $rowIndex => $p) {
            $sla = $this->slaService->evaluate($p);

            $sheet->setCellValue([1, $rowIndex + 2], $p->kode_tracking);
            $sheet->setCellValue([2, $rowIndex + 2], $p->created_at->format('Y-m-d H:i'));
            $sheet->setCellValue([3, $rowIndex + 2], $p->user ? $p->user->name : ($p->guest_name ?? 'Anonim'));
            $sheet->setCellValue([4, $rowIndex + 2], $p->judul);
            $sheet->setCellValue([5, $rowIndex + 2], $p->kategori->nama ?? '-');
            $sheet->setCellValue([6, $rowIndex + 2], $p->lokasi_kejadian);
            $sheet->setCellValue([7, $rowIndex + 2], ucfirst($p->status));
            $sheet->setCellValue([8, $rowIndex + 2], ucfirst($p->prioritas ?? 'sedang'));
            $sheet->setCellValue([9, $rowIndex + 2], $sla['label']);
            $sheet->setCellValue([10, $rowIndex + 2], $p->rating ?? '-');
            $sheet->setCellValue([11, $rowIndex + 2], $p->rating_komentar ?? '-');
        }

        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFDEEAF6');

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan-pengaduan-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName);
    }
}
