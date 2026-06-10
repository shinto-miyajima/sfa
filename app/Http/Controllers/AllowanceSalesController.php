<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AllowanceSalesController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildAllowanceSalesData($request);

        return view('pages.admin.allowance.allowance', [
            'activeTab' => 'sales',
        ] + $data);
    }

    public function export(Request $request)
    {
        $selectedUserIds = $this->extractSelectedUserIds($request);
        $month = $this->resolveSalesMonth($request);
        $spreadsheet = new Spreadsheet();

        $exportUserIds = !empty($selectedUserIds) ? $selectedUserIds : [null];
        $usedSheetTitles = [];

        foreach ($exportUserIds as $index => $selectedUserId) {
            $data = $selectedUserId !== null
                ? $this->buildAllowanceSalesData($request, [(int) $selectedUserId])
                : $this->buildAllowanceSalesData($request);

            $sheet = $index === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();

            $sheet->setTitle($this->buildAllowanceSalesSheetTitle($data['selectedUserNames'], $usedSheetTitles));
            $this->writeAllowanceSalesExcel($sheet, $data);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $exportDir = storage_path('app/tmp');
        File::ensureDirectoryExists($exportDir);

        $fileName = 'allowance_sales_' . $month . '.xlsx';
        $filePath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        (new Xlsx($spreadsheet))->save($filePath);

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }

    private function buildAllowanceSalesData(Request $request, array $selectedUserIds = []): array
    {
        $month = $this->resolveSalesMonth($request);
        $selectedUserId = $request->input('user_id');
        [$salesStart, $salesEnd] = $this->resolveSalesPeriod($month);
        [$salaryStart, $salaryEnd] = $this->resolveSalaryPeriod($month);

        $users = DB::table('users')
            ->whereNull('deleted_at')
            ->where('auth_project', 1)
            ->where('is_active', 1)
            ->whereNull('resignation_date')
            ->orderByRaw('department_id = 1 DESC')
            ->orderBy('id')
            ->get();

        $allowanceSales = DB::table('allowance_sales')
            ->where('id', '!=', 5)
            ->orderByDesc('payment')
            ->get();

        $baseProjectsQuery = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->whereNull('projects.deleted_at')
            ->where('projects.accept', 1)
            ->whereBetween('projects.order_date', [
                $salesStart->toDateString(),
                $salesEnd->toDateString(),
            ])
            ->select('projects.*', DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name"));

        $selectedUserIds = array_values(array_filter(array_map('intval', $selectedUserIds), static fn ($value) => $value > 0));
        $allProjects = (clone $baseProjectsQuery)->get();
        $projectsQuery = clone $baseProjectsQuery;

        if (!empty($selectedUserIds)) {
            $projectsQuery->whereIn('projects.assignee', $selectedUserIds);
        } elseif ($selectedUserId !== null && $selectedUserId !== '') {
            $projectsQuery->where('projects.assignee', $selectedUserId);
            $selectedUserIds = [(int) $selectedUserId];
        }

        $projects = $projectsQuery->get();
        $isAllUsersSelected = empty($selectedUserIds) && ($selectedUserId === null || $selectedUserId === '');

        $totalEstimate = $projects->sum('estimate_money');
        $totalOtherExpenses = $projects->sum('other_expenses');
        $totalOutsourcingCost = $projects->sum('outsourcing_cost');
        $totalProfit = $totalEstimate - $totalOtherExpenses - $totalOutsourcingCost;
        $profitMargin = $totalEstimate > 0
            ? $totalProfit / $totalEstimate * 100
            : 0;

        $selectedUserSummary = $this->buildAllowanceSalesSummary($projects, $allowanceSales);
        $selectedUserIsTrialPeriod = false;
        if (!$isAllUsersSelected && count($selectedUserIds) === 1) {
            $selectedUser = $users->firstWhere('id', $selectedUserIds[0]);
            $selectedUserIsTrialPeriod = (bool) ($selectedUser->trial_period ?? false);
        }

        $matchedRule = $isAllUsersSelected
            ? (object) ['kubun' => '-', 'payment' => null]
            : ($selectedUserIsTrialPeriod ? (object) ['kubun' => '-', 'payment' => null] : $selectedUserSummary->matchedRule);
        $selectedUserSummary->matchedRule = $matchedRule;
        $selectedUserSummary->is_trial_period = $selectedUserIsTrialPeriod;
        $userSummaries = $this->buildAllowanceSalesUserSummaries($users, $allProjects, $allowanceSales);

        $selectedUserNames = collect($selectedUserIds)
            ->map(function ($userId) use ($users) {
                $user = $users->firstWhere('id', $userId);
                return $user ? trim($user->last_name . ' ' . $user->first_name) : null;
            })
            ->filter()
            ->values();

        return [
            'allowance_sales' => $allowanceSales,
            'totalEstimate' => $totalEstimate,
            'totalProfit' => $totalProfit,
            'profit_margin' => $profitMargin,
            'projects' => $projects,
            'matchedRule' => $matchedRule,
            'selectedUserSummary' => $selectedUserSummary,
            'userSummaries' => $userSummaries,
            'users' => $users,
            'salesStart' => $salesStart,
            'salesEnd' => $salesEnd,
            'salaryStart' => $salaryStart,
            'salaryEnd' => $salaryEnd,
            'month' => $month,
            'selectedUserId' => $selectedUserId,
            'selectedUserIds' => $selectedUserIds,
            'selectedUserNames' => $selectedUserNames,
            'selectedUserIsTrialPeriod' => $selectedUserIsTrialPeriod,
            'isAllUsersSelected' => $isAllUsersSelected,
        ];
    }

    private function resolveSalesMonth(Request $request): string
    {
        $month = $request->input('month');

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            return $month;
        }

        $today = now();

        return $today->day >= 16
            ? $today->copy()->addMonthNoOverflow()->format('Y-m')
            : $today->format('Y-m');
    }

    private function resolveSalesPeriod(string $month): array
    {
        $salesMonth = Carbon::createFromFormat('!Y-m', $month);

        $salesStart = $salesMonth->copy()->startOfMonth();
        $salesEnd = $salesMonth->copy()->endOfMonth();

        return [$salesStart, $salesEnd];
    }

    private function resolveSalaryPeriod(string $month): array
    {
        $targetMonth = Carbon::createFromFormat('!Y-m', $month);

        $salaryStart = $targetMonth->copy()->startOfMonth()->addDays(15);
        $salaryEnd = $salaryStart->copy()->addMonth()->subDay();

        return [$salaryStart, $salaryEnd];
    }

    private function buildAllowanceSalesSheetTitle($selectedUserNames, array &$usedSheetTitles): string
    {
        $baseTitle = $selectedUserNames->isNotEmpty()
            ? (string) $selectedUserNames->first()
            : '全ユーザー';

        $baseTitle = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '', $baseTitle) ?: '営業手当';
        $baseTitle = Str::limit($baseTitle, 28, '');

        $title = $baseTitle;
        $suffix = 2;

        while (in_array($title, $usedSheetTitles, true)) {
            $suffixText = '(' . $suffix . ')';
            $title = Str::limit($baseTitle, 31 - mb_strlen($suffixText), '') . $suffixText;
            $suffix++;
        }

        $usedSheetTitles[] = $title;

        return $title;
    }

    private function resolveAllowanceSalesRule($allowanceSales, float|int $totalEstimate, float $profitMargin): object
    {
        $matchedRule = $allowanceSales
            ->reject(fn ($row) => (int) $row->id === 5)
            ->first(function ($row) use ($totalEstimate, $profitMargin) {
                return
                    (is_null($row->amount) || $totalEstimate >= ((float) $row->amount * 10000)) &&
                    (is_null($row->profit_rate) || $profitMargin >= (float) $row->profit_rate);
            });

        if (!$matchedRule) {
            return (object) [
                'kubun' => '-',
                'payment' => null,
            ];
        }

        $matchedRule->payment = (int) ($matchedRule->payment ?? 0);

        return $matchedRule;
    }

    private function buildAllowanceSalesSummary($projects, $allowanceSales, ?string $userName = null): object
    {
        $projects = collect($projects);
        $totalEstimate = (float) $projects->sum('estimate_money');
        $totalOtherExpenses = (float) $projects->sum('other_expenses');
        $totalOutsourcingCost = (float) $projects->sum('outsourcing_cost');
        $totalProfit = $totalEstimate - $totalOtherExpenses - $totalOutsourcingCost;
        $profitMargin = $totalEstimate > 0
            ? $totalProfit / $totalEstimate * 100
            : 0;

        $matchedRule = $projects->isEmpty()
            ? (object) ['kubun' => '-', 'payment' => null]
            : $this->resolveAllowanceSalesRule($allowanceSales, $totalEstimate, $profitMargin);

        return (object) [
            'user_name' => $userName,
            'totalEstimate' => $totalEstimate,
            'totalProfit' => $totalProfit,
            'profit_margin' => $profitMargin,
            'matchedRule' => $matchedRule,
            'project_count' => $projects->count(),
        ];
    }

    private function buildAllowanceSalesUserSummaries($users, $projects, $allowanceSales)
    {
        $projectGroups = collect($projects)->groupBy(function ($project) {
            return (int) $project->assignee;
        });

        return collect($users)->map(function ($user) use ($projectGroups, $allowanceSales) {
            $userProjects = $projectGroups->get((int) $user->id, collect());
            $summary = $this->buildAllowanceSalesSummary(
                $userProjects,
                $allowanceSales,
                trim($user->last_name . ' ' . $user->first_name)
            );

            $isTrialPeriod = (bool) ($user->trial_period ?? false);

            return (object) [
                'user_id' => $user->id,
                'user_name' => trim($user->last_name . ' ' . $user->first_name),
                'is_trial_period' => $isTrialPeriod,
                'totalEstimate' => $summary->totalEstimate,
                'totalProfit' => $summary->totalProfit,
                'profit_margin' => $summary->profit_margin,
                'matchedRule' => $isTrialPeriod ? (object) ['kubun' => '-', 'payment' => null] : $summary->matchedRule,
                'project_count' => $summary->project_count,
            ];
        });
    }

    private function extractSelectedUserIds(Request $request): array
    {
        $selectedUserIds = $request->input('select_user', []);
        if (!is_array($selectedUserIds)) {
            $selectedUserIds = [$selectedUserIds];
        }

        $selectedUserIds = array_values(array_filter(array_map('intval', $selectedUserIds), static fn ($value) => $value > 0));

        if (empty($selectedUserIds) && $request->filled('user_id')) {
            $selectedUserIds = [(int) $request->input('user_id')];
        }

        return $selectedUserIds;
    }

    private function writeAllowanceSalesExcel($sheet, array $data): void
    {
        $allowanceSales = $data['allowance_sales'];
        $totalEstimate = $data['totalEstimate'];
        $profitMargin = $data['profit_margin'];
        $projects = $data['projects'];
        $matchedRule = $data['matchedRule'];
        $salesStart = $data['salesStart'];
        $salesEnd = $data['salesEnd'];
        $salaryStart = $data['salaryStart'];
        $salaryEnd = $data['salaryEnd'];
        $selectedUserNames = $data['selectedUserNames'];

        $this->addExcelApprovalStampFrame($sheet, 'F');
        
        $sheet->setCellValue('I1', '担当者');
        $sheet->mergeCells('I2:I3');

        // 中央揃え
        $sheet->getStyle('I1:I3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER
        );

        $sheet->getStyle('I1:I3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER
        );

        // 太字
        $sheet->getStyle('I1:I3')->getFont()->setBold(true);

        // 枠線
        $sheet->getStyle('I1:I3')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN
        );


        $sheet->setCellValue('A1', '営業手当管理表');
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A2', '集計期間: ' . $salesStart->format('Y-m-d') . ' 〜 ' . $salesEnd->format('Y-m-d'));
        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A3', '対象ユーザー: ' . ($selectedUserNames->isNotEmpty() ? $selectedUserNames->implode('、') : '全ユーザー'));
        $sheet->mergeCells('A3:E3');
        $sheet->setCellValue('A2', '評価対象期間: ' . $salesStart->format('Y-m-d') . ' ～ ' . $salesEnd->format('Y-m-d'));
        $sheet->setCellValue('A3', '給与締切期間: ' . $salaryStart->format('Y-m-d') . ' ～ ' . $salaryEnd->format('Y-m-d'));
        $sheet->setCellValue('A4', '対象ユーザー: ' . ($selectedUserNames->isNotEmpty() ? $selectedUserNames->implode('、') : '全ユーザー'));
        $sheet->mergeCells('A4:E4');
        $sheet->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:E1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:E3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A2:E3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:E4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A2:E4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getRowDimension(4)->setRowHeight(20);

        $sheet->setCellValue('A5', '区分');
        $sheet->setCellValue('C5', '成約金額');
        $sheet->setCellValue('F5', '利益率');
        $sheet->setCellValue('I5', '支給額');
        $sheet->mergeCells('A5:B5');
        $sheet->mergeCells('C5:E5');
        $sheet->mergeCells('F5:H5');
        $sheet->mergeCells('I5:K5');

        $ruleRows = collect($allowanceSales)
            ->values()
            ->map(fn ($allowanceSale) => [
                'kubun' => (string) $allowanceSale->kubun,
                'amount' => is_null($allowanceSale->amount) ? '-' : number_format($allowanceSale->amount) . '万円以上',
                'profit_rate' => is_null($allowanceSale->profit_rate) ? '-' : number_format($allowanceSale->profit_rate) . '%',
                'payment' => is_null($allowanceSale->payment) ? '-' : number_format($allowanceSale->payment) . '円',
            ])
            ->push([
                'kubun' => '-',
                'amount' => '200万円未満',
                'profit_rate' => '-',
                'payment' => '-',
            ]);

        $row = 6;
        foreach ($ruleRows as $ruleRow) {
            $sheet->setCellValue("A{$row}", $ruleRow['kubun']);
            $sheet->setCellValue("C{$row}", $ruleRow['amount']);
            $sheet->setCellValue("F{$row}", $ruleRow['profit_rate']);
            $sheet->setCellValue("I{$row}", $ruleRow['payment']);
            $row++;
        }

        $ruleEndRow = $row - 1;

        $mergeRuleColumn = static function ($sheet, $rows, string $startColumn, string $endColumn, string $key, int $startRow): void {
            $rowCount = $rows->count();
            $mergeStartIndex = 0;

            for ($index = 1; $index <= $rowCount; $index++) {
                if ($index < $rowCount && (string) $rows[$index][$key] === (string) $rows[$mergeStartIndex][$key]) {
                    continue;
                }

                $firstRow = $startRow + $mergeStartIndex;
                $lastRow = $startRow + $index - 1;
                $sheet->mergeCells("{$startColumn}{$firstRow}:{$endColumn}{$lastRow}");
                $mergeStartIndex = $index;
            }
        };

        $mergeRuleColumn($sheet, $ruleRows, 'A', 'B', 'kubun', 6);
        $mergeRuleColumn($sheet, $ruleRows, 'C', 'E', 'amount', 6);
        $mergeRuleColumn($sheet, $ruleRows, 'F', 'H', 'profit_rate', 6);
        $mergeRuleColumn($sheet, $ruleRows, 'I', 'K', 'payment', 6);

        $row = $ruleEndRow + 2;

        $sheet->setCellValue("A{$row}", '見積金額合計');
        $sheet->setCellValue("D{$row}", '利益率');
        $sheet->setCellValue("F{$row}", '区分');
        $sheet->setCellValue("I{$row}", '支給額');
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->mergeCells("D{$row}:E{$row}");
        $sheet->mergeCells("F{$row}:H{$row}");
        $sheet->mergeCells("I{$row}:K{$row}");
        $sheet->setCellValue("A" . ($row + 1), number_format($totalEstimate) . '円');
        $sheet->setCellValue("D" . ($row + 1), number_format($profitMargin, 1) . '%');
        $sheet->setCellValue("F" . ($row + 1), $matchedRule->kubun ?? '-');
        $sheet->setCellValue("I" . ($row + 1), isset($matchedRule->payment) && $matchedRule->payment !== null ? number_format($matchedRule->payment) . '円' : '-');
        $sheet->mergeCells("A" . ($row + 1) . ":C" . ($row + 1));
        $sheet->mergeCells("D" . ($row + 1) . ":E" . ($row + 1));
        $sheet->mergeCells("F" . ($row + 1) . ":H" . ($row + 1));
        $sheet->mergeCells("I" . ($row + 1) . ":K" . ($row + 1));

        $summaryStartRow = $row;
        $summaryEndRow = $row + 1;
        $row += 3;

        $sheet->setCellValue("A{$row}", '案件名');
        $sheet->setCellValue("C{$row}", '顧客名');
        $sheet->setCellValue("E{$row}", '担当者');
        $sheet->setCellValue("F{$row}", '受注日');
        $sheet->setCellValue("G{$row}", '見積金額');
        $sheet->setCellValue("H{$row}", '外注費');
        $sheet->setCellValue("I{$row}", 'その他経費');
        $sheet->setCellValue("J{$row}", '利益');
        $sheet->mergeCells("J{$row}:K{$row}");
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->mergeCells("C{$row}:D{$row}");

        $dataStartRow = $row + 1;
        foreach ($projects as $index => $project) {
            $currentRow = $dataStartRow + $index;
            $profit = (($project->estimate_money ?? 0) - ($project->outsourcing_cost ?? 0) - ($project->other_expenses ?? 0));

            $sheet->setCellValue("A{$currentRow}", Str::limit($project->project_name, 20, '...'));
            $sheet->mergeCells("A{$currentRow}:B{$currentRow}");
            $sheet->setCellValue("C{$currentRow}", $project->customer_name ?? '-');
            $sheet->mergeCells("C{$currentRow}:D{$currentRow}");
            $sheet->setCellValue("E{$currentRow}", $project->user_name);
            $sheet->setCellValue("F{$currentRow}", $project->order_date);
            $sheet->setCellValue("G{$currentRow}", $project->estimate_money);
            $sheet->setCellValue("H{$currentRow}", $project->outsourcing_cost);
            $sheet->setCellValue("I{$currentRow}", $project->other_expenses);
            $sheet->setCellValue("J{$currentRow}", $profit);
            $sheet->mergeCells("J{$currentRow}:K{$currentRow}");

        }

        $projectEndRow = $dataStartRow + max(count($projects) - 1, 0);

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Yu Gothic')->setSize(10);
        $sheet->getStyle('A1:F4')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1:K' . max($projectEndRow, $summaryEndRow))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:E1')->getFont()->setBold(true)->setSize(14);

        $this->applyExcelTableStyle($sheet, 'A5:K' . $ruleEndRow);
        $this->applyExcelHeaderStyle($sheet, 'A5:K5');
        $this->applyExcelTableStyle($sheet, 'A' . $summaryStartRow . ':K' . $summaryEndRow);
        $this->applyExcelHeaderStyle($sheet, 'A' . $summaryStartRow . ':K' . $summaryStartRow);
        if (!empty($projects)) {
            $this->applyExcelTableStyle($sheet, 'A' . $row . ':K' . $projectEndRow);
            $this->applyExcelHeaderStyle($sheet, 'A' . $row . ':K' . $row);
            $this->applyExcelNumberFormat($sheet, 'G' . $dataStartRow . ':G' . $projectEndRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'H' . $dataStartRow . ':H' . $projectEndRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'I' . $dataStartRow . ':I' . $projectEndRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'J' . $dataStartRow . ':J' . $projectEndRow, '#,##0');
            $sheet->getStyle('A' . $dataStartRow . ':D' . $projectEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('A' . $dataStartRow . ':D' . $projectEndRow)->getAlignment()->setWrapText(true);
            $sheet->getStyle('E' . $dataStartRow . ':E' . $projectEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('F' . $dataStartRow . ':F' . $projectEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $dataStartRow . ':K' . $projectEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('A' . $row . ':K' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $this->applyExcelNumberFormat($sheet, 'A' . $summaryEndRow, '#,##0"円"');
        $this->applyExcelNumberFormat($sheet, 'C' . $summaryEndRow, '0.0"%"');
        $this->applyExcelNumberFormat($sheet, 'G' . $summaryEndRow, '#,##0"円"');
        $sheet->getStyle('A' . $summaryStartRow . ':K' . $summaryEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A' . $summaryStartRow . ':K' . $summaryEndRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A5:K' . $ruleEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A5:K' . $ruleEndRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(16);
        $sheet->getColumnDimension('F')->setWidth(14);
        $sheet->getColumnDimension('G')->setWidth(12);
        $sheet->getColumnDimension('H')->setWidth(12);
        $sheet->getColumnDimension('I')->setWidth(12);
        $sheet->getColumnDimension('J')->setWidth(10);
        $sheet->getColumnDimension('K')->setWidth(10);

        $this->configureExcelPrintLayout($sheet, 'K', max($projectEndRow, $summaryEndRow));
    }
    private function applyExcelTableStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFBFBFBF'],
                ],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFFFFFFF'],
            ],
        ]);
    }

    private function applyExcelHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFF2F2F2'],
            ],
        ]);
    }

    private function applyExcelNumberFormat($sheet, string $range, string $formatCode): void
    {
        $sheet->getStyle($range)->getNumberFormat()->setFormatCode($formatCode);
    }
}
