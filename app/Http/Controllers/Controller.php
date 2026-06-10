<?php

namespace App\Http\Controllers;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

abstract class Controller
{
    protected function addExcelApprovalStampFrame($sheet, string $startColumn, int $startRow = 1): void
    {
        $labels = ['社長', '総務','上長' ];
        $startIndex = Coordinate::columnIndexFromString($startColumn);
        $labelRow = $startRow;
        $stampStartRow = $startRow + 1;
        $stampEndRow = $startRow + 2;

        foreach ($labels as $offset => $label) {
            $columnIndex = $startIndex + $offset;
            $start = Coordinate::stringFromColumnIndex($columnIndex);
            $end = Coordinate::stringFromColumnIndex($columnIndex);
            $labelRange = "{$start}{$labelRow}:{$end}{$labelRow}";
            $stampRange = "{$start}{$stampStartRow}:{$end}{$stampEndRow}";

            $sheet->mergeCells($labelRange);
            $sheet->mergeCells($stampRange);
            $sheet->setCellValue("{$start}{$labelRow}", $label);

            $sheet->getStyle($labelRange)->applyFromArray([
                'font' => [
                    'bold' => true,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

            $sheet->getStyle($stampRange)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

            $sheet->getColumnDimension($start)->setWidth(4.5);
            $sheet->getColumnDimension($end)->setWidth(4.5);
        }
    }

    protected function configureExcelPrintLayout($sheet, string $lastColumn, int $lastRow): void
    {
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPageOrder(PageSetup::PAGEORDER_DOWN_THEN_OVER)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setVerticalCentered(false)
            ->setPrintArea("A1:{$lastColumn}{$lastRow}");

        $sheet->getPageMargins()
            ->setTop(0.35)
            ->setBottom(0.35)
            ->setLeft(0.1)
            ->setRight(0.1)
            ->setHeader(0.15)
            ->setFooter(0.15);
    }
}
