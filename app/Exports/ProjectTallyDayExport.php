<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;


class ProjectTallyDayExport implements FromView, WithStyles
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
        return view('pages.order.day_tally', [
            'day_tally'       => $this->tally,
            'day_tally_start' => $this->start,
            'day_tally_end'   => $this->end,
            'sales_staffs'    => $this->staffs,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        // シート全体中央寄せ
        $sheet->getStyle('A:K')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A:K')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // フォントサイズを 12pt に
        $sheet->getStyle('A:K')->getFont()->setSize(12);

                // 列幅
        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setWidth(20);
        }
        foreach (range('D', 'H') as $col) {
            $sheet->getColumnDimension($col)->setWidth(15);
        }



        // 行の高さを統一
        foreach (range(1, 200) as $row) {
            $sheet->getRowDimension($row)->setRowHeight(24);
        }

        // 罫線（枠線）を全体につける
        $sheet->getStyle('A2:H49')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ]
        ]);

        $sheet->getStyle("A1:H1")->applyFromArray([
            'font' => [
                'bold' => true,
            ]
        ]);
        $sheet->getStyle("A2:G3")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => 'e6f0fb']
            ]
        ]);

        foreach (range(1, 100) as $row) {
            foreach (range('A', 'H') as $col) {
                $cell = $sheet->getCell("{$col}{$row}");
                $value = $cell->getValue();

                // 値が空ならスキップ
                if ($value === null || $value === '') {
                    continue;
                }

                // セルが数値で日付シリアルになっている場合（Excel内部日付）
                if (is_numeric($value) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                    $isDate = true;
                } else {
                    // 値を文字列化・全角→半角変換・前後空白除去
                    $v = trim(mb_convert_kana((string)$value, 'nar')); // n:全角数字->半角, a:r:アルファ等
                    $isDate = false;

                    // 1) ISO系やスラッシュ・ハイフン形式 例: 2025/12/01, 2025-12-01
                    if (preg_match('/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/', $v)) {
                        try {
                            Carbon::parse($v);
                            $isDate = true;
                        } catch (\Exception $e) { $isDate = false; }
                    }

                    // 2) 月日形式（例: 11月1日, 11/1, 11-1, 11.1）
                    if (! $isDate && preg_match('/^\d{1,2}\s*月\s*\d{1,2}\s*日$/u', $v)) {
                        $isDate = true;
                    }
                    if (! $isDate && preg_match('/^\d{1,2}[\/\-\.\s]\d{1,2}$/', $v)) {
                        // 年がない月日だけなら日付扱い（当年で解釈可）
                        $isDate = true;
                    }

                    // 3) 英語表記や他の parseable な場合は Carbon で試す（例: Dec 1, 2025）
                    if (! $isDate) {
                        try {
                            Carbon::parse($v);
                            $isDate = true;
                        } catch (\Exception $e) { $isDate = false; }
                    }
                }

                if ($isDate) {
                    $sheet->getStyle("{$col}{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color' => ['rgb' => 'e6f0fb'],
                        ]
                    ]);
                }
            }
        }
        foreach (range(12, 100) as $row) {
            foreach (range('B', 'H') as $col) {

                $cell = $sheet->getCell("{$col}{$row}");
                $value = $cell->getValue();

                // 数値判定（数値かつ 1以上）
                if (is_numeric($value) && floatval($value) >= 1) {

                    // 薄い青背景を設定
                    $sheet->getStyle("{$col}{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color' => ['rgb' => 'CCFFFF'], // 薄い青
                        ]
                    ]);
                }
            }
        }

        
        // A列が「合計」の行 → A〜H を対象にする
        foreach (range(1, 200) as $row) {

            $aValue = $sheet->getCell("A{$row}")->getValue();

            if ($aValue === "合計") {

                // A〜H 列を個別チェック
                foreach (range('A', 'H') as $col) {

                    $value = $sheet->getCell("{$col}{$row}")->getValue();

                    // 空白なら色を付けない
                    if ($value === null || $value === "") {
                        continue;
                    }

                    // 値が入っているセルだけ背景色を付ける
                    $sheet->getStyle("{$col}{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color'    => ['rgb' => 'e6f0fb'], // 薄い灰色
                        ]
                    ]);
                }
            }
        }




        return [];
    }

}
