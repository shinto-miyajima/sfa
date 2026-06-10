<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProjectTallyMonthExport implements FromView, WithStyles
{
    protected $tally;
    protected $start;
    protected $end;
    protected $staffs;

    public function __construct($tally, $start, $end, $staffs)
    {
        $this->tally  = $tally;
        $this->start  = $start;
        $this->end    = $end;
        $this->staffs = $staffs;
    }

    public function view(): View
    {
        return view('pages.order.month_tally', [
            'month_tally'        => $this->tally,
            'month_tally_start'  => $this->start,
            'month_tally_end'    => $this->end,
            'sales_staffs'       => $this->staffs,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastColumn = $sheet->getHighestColumn();

        // 全セルの枠線
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
            ->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

        // 列幅
        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setWidth(20);
        }
        foreach (range('D', $lastColumn) as $col) {
            $sheet->getColumnDimension($col)->setWidth(15);
        }

        // 行の高さ
        for ($row = 1; $row <= $lastRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(25);
        }



        // ヘッダー太字
        $sheet->getStyle('A1:' . $lastColumn . '2')->getFont()->setBold(true); 
        // ← 行が2つ増えたので 1→3, 2→4 へ変更

        // フォントサイズ
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
            ->getFont()->setSize(14);

        // ▼ 色コード
        $gray  = 'cfcfcf';
        $green  = 'E2EEDB';
        $blue   = 'D6E3F8';
        $beige  = 'ECE7D0';
        $orange = 'F8DECF';

        // ▼ 列背景色の設定（全行に適用）
        $sheet->getStyle("E1")->applyFromArray([
            'font' => [
                'bold' => true,
            ]
        ]);
        $sheet->getStyle("A1:O2")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $gray]
            ]
        ]);
        $sheet->getStyle("H3:I{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $green]
            ]
        ]);

        $sheet->getStyle("J3:K{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $blue]
            ]
        ]);

        $sheet->getStyle("L3:M{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $beige]
            ]
        ]);

        $sheet->getStyle("N3:O{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $orange]
            ]
        ]);

        // ▼ 合計行を濃い青に（最終行が合計と仮定）
        $sheet->getStyle("A{$lastRow}:O{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => $gray]
            ],
            'font' => [
                'bold' => true,
            ]
        ]);

        // 中央揃え
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
            ->getAlignment()
            ->setHorizontal('center')
            ->setVertical('center');

            // ▼ 文字の折り返し（自動改行）を有効化
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
            ->getAlignment()
            ->setWrapText(true);

        return [];
    }


}
