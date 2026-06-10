<?php

namespace App\Exports;

use App\Models\Project;
use Carbon\Carbon;
//use Maatwebsite\Excel\Concerns\FromArray;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class ProjectRowExport implements WithStyles,WithColumnWidths,WithEvents
{
    /**
    * @return \Illuminate\Support\Collection
    */
    private $projectId;

    public function __construct($projectId)
    {
        // return Project::all();
        $this->projectId = $projectId;
    }

    public function collection()
    {
        $project = Project::findOrFail($this->projectId);  // 正しいIDを渡す
        return collect([$project]);
    }

    // public function array(): array
    // {
    //     $project = $this->collection()->first();
    //     return[
    //         ['No.','見積No.','得意先名','案件名','営業担当者','受注金額','受注日','納期','進行状況','登録日','更新日'],
    //         [
    //             $project->id,
    //             $project->estimate_no,
    //             $project->customer_name,
    //             $project->project_name,
    //             $project->project_staffs->first()?->user?->last_name ?? 'N/A',
    //             $project->estimate_money,
    //             $project->order_date,
    //             $project->scheduled_delivery,
    //             $project->state,
    //             $project->created_at,
    //             $project->updated_at,
    //         ],
    //     ];
    // }

    public function styles(Worksheet $sheet)
    {
        for ($i = 1; $i <= 31; $i++){
            $sheet->getRowDimension($i)->setRowHeight(22.5);
        }
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(24);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getRowDimension(5)->setRowHeight(21);
        $sheet->getRowDimension(6)->setRowHeight(12.75);
        $sheet->getRowDimension(7)->setRowHeight(12.75);
        $sheet->getRowDimension(22)->setRowHeight(18);
        $sheet->getRowDimension(23)->setRowHeight(18);
        $sheet->getRowDimension(28)->setRowHeight(18.75);
        $sheet->getRowDimension(29)->setRowHeight(18);
        $sheet->getRowDimension(30)->setRowHeight(25.5);
        $sheet->getRowDimension(31)->setRowHeight(12.75);

        return[
            1 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            2 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            3 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            4 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            5 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            6 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            7 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            8 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            9 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            10 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            11 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            12 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            13 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            14 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            15 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            16 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            16 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            17 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            18 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            19 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            20 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            21 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
            22 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            23 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            24 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            25 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            26 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            27 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ],
            29 => [
                'font' => ['bold' => false],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return[
            'A'=> 2.38,
            'B'=> 20.38,
            'C'=> 7.88,
            'D'=> 7.88,
            'E'=> 7.88,
            'F'=> 7.88,
            'G'=> 7.88,
            'H'=> 7.88,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $cellStraightline = [
                    'F1:H1',
                    'F2:H2',
                    'A3:H3',
                    'A14:H14',
                    'A24:H24',
                    'A27:H27',
                    'A28:H28',
                    'A31:H31'
                ];
                foreach ($cellStraightline as $straightline){
                    $event->sheet->getDelegate()->getStyle($straightline)->applyFromArray([
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                    ]);
                }
                

                $cellDashedline = [
                    'B4:H4',
                    'B7:H7',
                    'B8:H8',
                    'B9:H9',
                    'C10:H10',
                    'B13:H13',
                    'C15:H15',
                    'B18:H18',
                    'B19:H19',
                    'B21:H21',
                    'B22:H22',
                    'B23:H23',
                    'B25:H25',
                    'B26:H26'
                ];
                foreach ($cellDashedline as $dashedline){
                    $event->sheet->getDelegate()->getStyle($dashedline)->applyFromArray([
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DASHED,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                    ]);
                }

                $cellStraightverticalline = [
                    'A4:A27',
                    'H4:H27',
                    'H29:H31'
                ];
                foreach ($cellStraightverticalline as $straightverticalline){
                    $event->sheet->getDelegate()->getStyle($straightverticalline)->applyFromArray([
                        'borders' => [
                            'right' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                    ]);
                }

                $event->sheet->getDelegate()->getStyle('B4:B27')->applyFromArray([
                    'borders' => [
                        'right' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DOUBLE,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);

                $project = Project::find($this->projectId);
                
                $event->sheet->setCellValue('A1', '受注管理表');
                $event->sheet->getStyle('A1')->applyFromArray([
                    'font' =>[
                        'size' => 16,
                        'name' => '游ゴシック',
                    ],
                ]);

                $event->sheet->setCellValue('F1', '見積No.');
                $event->sheet->getStyle('F1')->applyFromArray([
                    'font' =>[
                        'size' => 9,
                        'name' => '游ゴシック',
                    ],
                ]);

                
                if($project) {
                    $event->sheet->setCellValue('G1', $project->estimate_no,);
                    $event->sheet->getStyle('G1')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                    ]);
                }

                $event->sheet->setCellValue('A2', '★見積書を添付すること');
                $event->sheet->getStyle('A2')->applyFromArray([
                    'font' =>[
                        'bold' => false,
                        'size' => 11,
                        'name' => '游ゴシック',
                    ],
                ]);

                $event->sheet->setCellValue('F2', '作成日');
                $event->sheet->getStyle('F2')->applyFromArray([
                    'font' =>[
                        'size' => 9,
                        'name' => '游ゴシック',
                    ],
                ]);

                if($project) {
                    $formattedDate = Carbon::parse($project->created_at)->format('Y年m月d日');
                    $event->sheet->setCellValue('G2', $formattedDate,);
                    $event->sheet->getStyle('G2')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                    ]);
                }

                $event->sheet->setCellValue('B3', '納期厳守');
                $event->sheet->getStyle('B3')->applyFromArray([
                    'font' =>[
                        'bold' => true,
                        'size' => 11,
                        'name' => '游ゴシック',
                    ],
                ]);

                $event->sheet->setCellValue('E3', '営業担当');
                $event->sheet->getStyle('E3')->applyFromArray([
                    'font' =>[
                        'bold' => false,
                        'size' => 9,
                        'name' => '游ゴシック',
                    ],
                ]);

                $event->sheet->setCellValue('H3', '㊞');
                $event->sheet->getStyle('H3')->applyFromArray([
                    'font' =>[
                        'bold' => false,
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'bottom'],
                ]);

                $event->sheet->mergeCells('A4:A14');

                $event->sheet->setCellValue('A4', '営業部');
                $event->sheet->getStyle('A4')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center','wrapText' => true,],
                ]);

                $event->sheet->mergeCells('A15:A24');

                $event->sheet->setCellValue('A15', '技術部');
                $event->sheet->getStyle('A15')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center','wrapText' => true,],
                ]);

                $event->sheet->mergeCells('A25:A27');

                $event->sheet->setCellValue('A25', '営業部');
                $event->sheet->getStyle('A25')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center','wrapText' => true,],
                ]);

                $event->sheet->setCellValue('B4', '顧客№　/　顧客名');
                $event->sheet->getStyle('B4')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('C4', 'No.');
                $event->sheet->getStyle('C4')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project) {
                    $event->sheet->setCellValue('D4', $project->customer_no,);
                    $event->sheet->getStyle('D4')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('E4', '顧客名');
                $event->sheet->getStyle('E4')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project) {
                    $event->sheet->setCellValue('F4', $project->customer_name,);
                    $event->sheet->getStyle('F4')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('B5', '見積金額　/　作業割合');
                $event->sheet->getStyle('B5')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('C5', '￥');
                $event->sheet->getStyle('C5')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                        'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    ],
                ]);

                if($project) {
                    $event->sheet->setCellValue('D5', $project->estimate_money,);
                    $event->sheet->getStyle('D5')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('C6', '作業割合');
                $event->sheet->getStyle('C6')->applyFromArray([
                    'font' =>[
                        'size' => 9,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D6', '営業部');
                $event->sheet->getStyle('D6')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E6', '￥');
                $event->sheet->getStyle('E6')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                        'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    ],
                ]);

                if($project) {
                    $event->sheet->setCellValue('F6', $project->sales_money,);
                    $event->sheet->getStyle('F6')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('D7', '技術部');
                $event->sheet->getStyle('D7')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E7', '￥');
                $event->sheet->getStyle('E7')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                        'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    ],
                ]);

                if($project) {
                    $event->sheet->setCellValue('F7', $project->tech_money,);
                    $event->sheet->getStyle('F7')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('B8', '案件名');
                $event->sheet->getStyle('B8')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                ]);

                if($project) {
                    $event->sheet->setCellValue('C8', $project->project_name,);
                    $event->sheet->getStyle('C8')->applyFromArray([
                        'font' =>[
                            'size' => 9,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                    ]);
                }

                $event->sheet->setCellValue('B9', '受注日');
                $event->sheet->getStyle('B9')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->order_date) {
                    $year = \Carbon\Carbon::parse($project->order_date)->year;
                    $event->sheet->setCellValue('D9', $year.'年');
                }
                else {
                    $event->sheet->setCellValue('D9', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D9')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->order_date) {
                    $month = \Carbon\Carbon::parse($project->order_date)->month;
                    $event->sheet->setCellValue('E9', $month.'月');
                }
                else {
                    $event->sheet->setCellValue('E9', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E9')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->order_date) {
                    $day = \Carbon\Carbon::parse($project->order_date)->day;
                    $event->sheet->setCellValue('F9', $day.'日');
                }
                else {
                    $event->sheet->setCellValue('F9', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F9')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->mergeCells('B10:B13');

                $event->sheet->setCellValue('B10', '納期');
                $event->sheet->getStyle('B10')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->scheduled_delivery) {
                    $year = \Carbon\Carbon::parse($project->scheduled_delivery)->year;
                    $event->sheet->setCellValue('D10', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D10', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D10')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->scheduled_delivery) {
                    $month = \Carbon\Carbon::parse($project->scheduled_delivery)->month;
                    $event->sheet->setCellValue('E10', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E10', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E10')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->scheduled_delivery) {
                    $day = \Carbon\Carbon::parse($project->scheduled_delivery)->day;
                    $event->sheet->setCellValue('F10', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F10', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F10')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('C11', '変更時使用');
                $event->sheet->getStyle('C11')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                        'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    ],
                ]);

                $event->sheet->setCellValue('D11', '年');
                $event->sheet->getStyle('D11')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E11', '月');
                $event->sheet->getStyle('E11')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F11', '日');
                $event->sheet->getStyle('F11')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G11', '営業確認印');
                $event->sheet->getStyle('G11')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H11', '技術確認印');
                $event->sheet->getStyle('H11')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D12', '年');
                $event->sheet->getStyle('D12')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E12', '月');
                $event->sheet->getStyle('E12')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F12', '日');
                $event->sheet->getStyle('F12')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G12', '営業確認印');
                $event->sheet->getStyle('G12')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H12', '技術確認印');
                $event->sheet->getStyle('H12')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D13', '年');
                $event->sheet->getStyle('D13')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E13', '月');
                $event->sheet->getStyle('E13')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F13', '日');
                $event->sheet->getStyle('F13')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G13', '営業確認印');
                $event->sheet->getStyle('G13')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H13', '技術確認印');
                $event->sheet->getStyle('H13')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B14', '請求予定月');
                $event->sheet->getStyle('B14')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->scheduled_billing) {
                    $year = \Carbon\Carbon::parse($project->scheduled_billing)->year;
                    $event->sheet->setCellValue('D14', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D14', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D14')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->scheduled_billing) {
                    $month = \Carbon\Carbon::parse($project->scheduled_billing)->month;
                    $event->sheet->setCellValue('E14', $month.'月');
                }
                else {
                    $event->sheet->setCellValue('E14', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E14')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->mergeCells('B15:B18');

                $event->sheet->setCellValue('B15', '社内納期');
                $event->sheet->getStyle('B15')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->own_deadline) {
                    $year = \Carbon\Carbon::parse($project->own_deadline)->year;
                    $event->sheet->setCellValue('D15', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D15', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D15')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->own_deadline) {
                    $month = \Carbon\Carbon::parse($project->own_deadline)->month;
                    $event->sheet->setCellValue('E15', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E15', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E15')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->own_deadline) {
                    $day = \Carbon\Carbon::parse($project->own_deadline)->day;
                    $event->sheet->setCellValue('F15', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F15', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F15')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('C16', '変更時使用');
                $event->sheet->getStyle('C16')->applyFromArray([
                    'font' =>[
                        'size' => 8,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D16', '年');
                $event->sheet->getStyle('D16')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E16', '月');
                $event->sheet->getStyle('E16')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F16', '日');
                $event->sheet->getStyle('F16')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G16', '営業確認印');
                $event->sheet->getStyle('G16')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H16', '技術確認印');
                $event->sheet->getStyle('H16')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D17', '年');
                $event->sheet->getStyle('D17')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E17', '月');
                $event->sheet->getStyle('E17')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F17', '日');
                $event->sheet->getStyle('F17')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G17', '営業確認印');
                $event->sheet->getStyle('G17')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H17', '技術確認印');
                $event->sheet->getStyle('H17')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('D18', '年');
                $event->sheet->getStyle('D18')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('E18', '月');
                $event->sheet->getStyle('E18')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('F18', '日');
                $event->sheet->getStyle('F18')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('G18', '営業確認印');
                $event->sheet->getStyle('G18')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('H18', '技術確認印');
                $event->sheet->getStyle('H18')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B19', '受注管理表受理日');
                $event->sheet->getStyle('B19')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->order_sheet_received) {
                    $year = \Carbon\Carbon::parse($project->order_sheet_received)->year;
                    $event->sheet->setCellValue('D19', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D19', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D19')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->order_sheet_received) {
                    $month = \Carbon\Carbon::parse($project->order_sheet_received)->month;
                    $event->sheet->setCellValue('E19', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E19', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E19')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->order_sheet_received) {
                    $day = \Carbon\Carbon::parse($project->order_sheet_received)->day;
                    $event->sheet->setCellValue('F19', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F19', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F19')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H19', '㊞');
                $event->sheet->getStyle('H19')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->mergeCells('B20:B21');

                $event->sheet->setCellValue('B20', '技術担当者');
                $event->sheet->getStyle('B20')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B22', '作業開始日');
                $event->sheet->getStyle('B22')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->tech_start) {
                    $year = \Carbon\Carbon::parse($project->tech_start)->year;
                    $event->sheet->setCellValue('D22', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D22', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D22')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_start) {
                    $month = \Carbon\Carbon::parse($project->tech_start)->month;
                    $event->sheet->setCellValue('E22', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E22', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E22')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_start) {
                    $day = \Carbon\Carbon::parse($project->tech_start)->day;
                    $event->sheet->setCellValue('F22', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F22', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F22')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H22', '㊞');
                $event->sheet->getStyle('H22')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B23', '作業終了日');
                $event->sheet->getStyle('B23')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->tech_end) {
                    $year = \Carbon\Carbon::parse($project->tech_end)->year;
                    $event->sheet->setCellValue('D23', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D23', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D23')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_end) {
                    $month = \Carbon\Carbon::parse($project->tech_end)->month;
                    $event->sheet->setCellValue('E23', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E23', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E23')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_end) {
                    $day = \Carbon\Carbon::parse($project->tech_end)->day;
                    $event->sheet->setCellValue('F23', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F23', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F23')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H23', '㊞');
                $event->sheet->getStyle('H23')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B24', '最終品質確認日(完成日)');
                $event->sheet->getStyle('B24')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                if($project && $project->tech_check_date) {
                    $year = \Carbon\Carbon::parse($project->tech_check_date)->year;
                    $event->sheet->setCellValue('D24', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D24', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D24')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_check_date) {
                    $month = \Carbon\Carbon::parse($project->tech_check_date)->month;
                    $event->sheet->setCellValue('E24', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E24', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E24')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->tech_check_date) {
                    $day = \Carbon\Carbon::parse($project->tech_check_date)->day;
                    $event->sheet->setCellValue('F24', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F24', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F24')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H24', '㊞');
                $event->sheet->getStyle('H24')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B25', '品質確認日');
                $event->sheet->getStyle('B25')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->sales_check_date) {
                    $year = \Carbon\Carbon::parse($project->sales_check_date)->year;
                    $event->sheet->setCellValue('D25', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D25', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D25')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->sales_check_date) {
                    $month = \Carbon\Carbon::parse($project->sales_check_date)->month;
                    $event->sheet->setCellValue('E25', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E25', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E25')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->sales_check_date) {
                    $day = \Carbon\Carbon::parse($project->sales_check_date)->day;
                    $event->sheet->setCellValue('F25', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F25', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F25')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H25', '㊞');
                $event->sheet->getStyle('H25')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B26', '納品日');
                $event->sheet->getStyle('B26')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->delivery_date) {
                    $year = \Carbon\Carbon::parse($project->delivery_date)->year;
                    $event->sheet->setCellValue('D26', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D26', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D26')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->delivery_date) {
                    $month = \Carbon\Carbon::parse($project->delivery_date)->month;
                    $event->sheet->setCellValue('E26', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E26', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E26')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->delivery_date) {
                    $day = \Carbon\Carbon::parse($project->delivery_date)->day;
                    $event->sheet->setCellValue('F26', $day.'日');
                }    
                else {
                    $event->sheet->setCellValue('F26', '日'); // 空欄を出力
                }
                    $event->sheet->getStyle('F26')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H26', '㊞');
                $event->sheet->getStyle('H26')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('B27', '請求月');
                $event->sheet->getStyle('B27')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if($project && $project->billing_date) {
                    $year = \Carbon\Carbon::parse($project->billing_date)->year;
                    $event->sheet->setCellValue('D27', $year.'年');
                }    
                else {
                    $event->sheet->setCellValue('D27', '年'); // 空欄を出力
                }
                    $event->sheet->getStyle('D27')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                if($project && $project->billing_date) {
                    $month = \Carbon\Carbon::parse($project->billing_date)->month;
                    $event->sheet->setCellValue('E27', $month.'月');
                }    
                else {
                    $event->sheet->setCellValue('E27', '月'); // 空欄を出力
                }
                    $event->sheet->getStyle('E27')->applyFromArray([
                        'font' =>[
                            'size' => 10,
                            'name' => '游ゴシック',
                        ],
                        'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                    ]);
                

                $event->sheet->setCellValue('H27', '㊞');
                $event->sheet->getStyle('H27')->applyFromArray([
                    'font' =>[
                        'size' => 6,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);

                $event->sheet->setCellValue('A29', '備　考');
                $event->sheet->getStyle('A29')->applyFromArray([
                    'font' =>[
                        'size' => 10,
                        'name' => '游ゴシック',
                    ],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);

                if ($project && $project->assignee) {
                    $assigneeUser = \DB::table('users')
                        ->where('id', $project->assignee)
                        ->select('last_name', 'first_name')
                        ->first();

                    if ($assigneeUser) {
                        $event->sheet->setCellValue('F3', $assigneeUser->last_name);
                        $event->sheet->getStyle('F3')->applyFromArray([
                            'font' => [
                                'size' => 10,
                                'name' => '游ゴシック',
                            ],
                            'alignment' => ['horizontal' => 'center', 'vertical' => 'bottom'],
                        ]);

                        $event->sheet->setCellValue('G3', $assigneeUser->first_name);
                        $event->sheet->getStyle('G3')->applyFromArray([
                            'font' => [
                                'size' => 10,
                                'name' => '游ゴシック',
                            ],
                            'alignment' => ['horizontal' => 'center', 'vertical' => 'bottom'],
                        ]);
                    }
                }

                if($project){

                    $projectStaffs = \DB::table('project_staffs')
                    ->join('users', 'project_staffs.user_id', '=', 'users.id')
                    ->where('project_staffs.project_id', $this->projectId)
                    ->where('users.department_id', 2)
                    ->whereNull('project_staffs.deleted_at')
                    ->select('users.last_name', 'users.first_name')
                    ->get();

                    $startColumn = 'C';
                    $startRow = 20;
                    $endColumn = 'H';
                    $endRow = 21;

                    $cells = []; // 空配列を初期化
                    $staffIndex = 0;

                    for ($row = $startRow; $row <= $endRow; $row++) {
                        for ($col = $startColumn; $col <= $endColumn; $col++) {
                            if ($staffIndex < count($projectStaffs)){
                                $cells[] = $col . $row;
                                $staffIndex++;
                            }
                        }
                    }

                    foreach ($cells as $index => $cell) {
                        if (isset($projectStaffs[$index])) {
                            $staff = $projectStaffs[$index];
                            $fullName = $staff->last_name . ' ' . $staff->first_name;
                
                            $event->sheet->setCellValue($cell, $fullName);
                            $event->sheet->getStyle($cell)->applyFromArray([
                                'font' => [
                                    'size' => 8,
                                    'name' => '游ゴシック',
                                ],
                                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                            ]);
                        } else {
                            $event->sheet->setCellValue($cell, '');
                        }
                    }
                    
                }

                $event->sheet->getStyle('A15:B24')->applyFromArray([
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'E6E6E6'],  // 黄色に変更（16進コードで指定）
                    ],
                ]);

            },
        ];
    }
}
