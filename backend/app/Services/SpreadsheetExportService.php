<?php

namespace App\Services;

use App\Helpers\Qs;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SpreadsheetExportService
{
    public static function downloadXlsx(string $filename, string $sheetTitle, array $headers, iterable $rows)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $safeTitle = preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $sheetTitle) ?: 'Export';
        $sheet->setTitle(mb_substr(trim($safeTitle), 0, 31));

        $col = 1;
        foreach ($headers as $h) {
            $sheet->setCellValue([$col, 1], (string) $h);
            $col++;
        }

        if (count($headers) > 0) {
            $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A1:{$lastColLetter}1")->getFont()->setBold(true);
            $sheet->getStyle("A1:{$lastColLetter}1")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF1F5F9');
        }

        $rowNum = 2;
        foreach ($rows as $row) {
            $col = 1;
            foreach ($row as $cell) {
                $value = is_numeric($cell) ? $cell : Qs::sanitizeCsvValue((string) ($cell ?? ''));
                $sheet->setCellValue([$col, $rowNum], $value);
                $col++;
            }
            $rowNum++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'lumora_xlsx_');
        $xlsxPath = $tempPath . '.xlsx';
        @rename($tempPath, $xlsxPath);

        $writer = new Xlsx($spreadsheet);
        $writer->save($xlsxPath);

        $downloadName = str_ends_with(strtolower($filename), '.xlsx') ? $filename : ($filename . '.xlsx');

        return response()->download($xlsxPath, $downloadName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public static function downloadCsv(string $filename, array $headers, iterable $rows)
    {
        $downloadName = str_ends_with(strtolower($filename), '.csv') ? $filename : ($filename . '.csv');

        return response()->stream(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                $safe = [];
                foreach ($row as $cell) {
                    $safe[] = is_numeric($cell) ? $cell : Qs::sanitizeCsvValue((string) ($cell ?? ''));
                }
                fputcsv($handle, $safe);
            }
            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
        ]);
    }
}
