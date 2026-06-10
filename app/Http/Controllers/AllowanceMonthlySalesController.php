<?php

namespace App\Http\Controllers;

use App\Models\AllowanceMonthlySale;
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

class AllowanceMonthlySalesController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildAllowanceMonthlySalesData($request);

        return view('pages.admin.allowance.allowance', [
            'activeTab' => 'monthly_sales',
        ] + $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildAllowanceMonthlySalesData($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('月商手当');

        $this->writeAllowanceMonthlySalesExcel($sheet, $data);

        $exportDir = storage_path('app/tmp');
        File::ensureDirectoryExists($exportDir);

        $fileName = 'allowance_monthly_sales_' . $data['month'] . '.xlsx';
        $filePath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        (new Xlsx($spreadsheet))->save($filePath);

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }

    private function buildAllowanceMonthlySalesData(Request $request): array
    {
        $month = $this->resolveMonth($request);
        [$periodStart, $periodEnd] = $this->resolvePeriod($month);
        [$salaryStart, $salaryEnd] = $this->resolveSalaryPeriod($month);

        $allowances = AllowanceMonthlySale::all();
        $selectedInvoiceCompanyCode = $request->input('company_code');
        [$invoiceCompanies, $invoiceCompaniesTotal, $invoiceCompaniesInitialTotal, $invoiceCompaniesRunningTotal, $invoiceCompaniesOtherTotal, $invoiceCompaniesTaxTotal, $invoiceCompaniesError] = $this->buildInvoiceCompanySummaries($periodStart, $periodEnd);
        [$selectedInvoiceCompany, $invoiceDetails, $invoiceDetailsTotal, $invoiceInitialTotal, $invoiceRunningTotal, $invoiceOtherTotal, $invoiceTaxTotal, $invoiceDetailsError] = $this->buildInvoiceCompanyDetails(
            $periodStart,
            $periodEnd,
            $selectedInvoiceCompanyCode
        );

        $projects = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->whereNull('projects.deleted_at')
            ->whereBetween('projects.billing_date', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->select(
                'projects.*',
                DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name"),
                DB::raw('(COALESCE(projects.billing_amount, 0) - COALESCE(projects.outsourcing_cost, 0) - COALESCE(projects.other_expenses, 0)) as profit')
            )
            ->orderByDesc('projects.billing_date')
            ->orderByDesc('projects.id')
            ->get();

        foreach ($projects as $project) {
            $billing = (float) ($project->billing_amount ?? 0);
            $outsourcing = (float) ($project->outsourcing_cost ?? 0);
            $expenses = (float) ($project->other_expenses ?? 0);

            $project->profit = $billing - $outsourcing - $expenses;
            $project->profit_rate = $billing > 0
                ? round(($project->profit / $billing) * 100, 1)
                : 0;
        }

        $outsourcingProjects = $projects
            ->filter(function ($project) {
                return (float) ($project->outsourcing_cost ?? 0) >= 1
                    || (float) ($project->other_expenses ?? 0) >= 1;
            })
            ->values();

        $totalBillingAmount = (float) $invoiceCompaniesTotal;
        $totalBillingAmountExcludingTax = (float) ($invoiceCompaniesInitialTotal + $invoiceCompaniesRunningTotal + $invoiceCompaniesOtherTotal);
        $invoiceDetailsAmountExcludingTax = (float) ($invoiceInitialTotal + $invoiceRunningTotal + $invoiceOtherTotal);

        $selectedProjectIds = $this->extractSelectedProjectIds($request);
        $selectedProjectId = $selectedProjectIds[0] ?? null;
        $selectedProject = $selectedProjectId
            ? $projects->firstWhere('id', $selectedProjectId)
            : null;

        $totalOutsourcing = $projects->sum(fn ($project) => (float) ($project->outsourcing_cost ?? 0));
        $totalExpenses = $projects->sum(fn ($project) => (float) ($project->other_expenses ?? 0));
        $totalCostAmount = $totalOutsourcing + $totalExpenses;
        $totalProfit = $totalBillingAmount - $totalCostAmount;
        $avgAchievementRate = $totalBillingAmount > 0
            ? round(($totalProfit / $totalBillingAmount) * 100, 1)
            : 0;

        $matchedRule = $this->resolveAllowanceRule($allowances, $totalBillingAmount, $avgAchievementRate);

        foreach ($projects as $project) {
            $rule = $this->resolveAllowanceRule(
                $allowances,
                (float) ($project->billing_amount ?? 0),
                (float) ($project->profit_rate ?? 0)
            );

            $project->kubun = $rule->kubun ?? '-';
            $project->payment = $rule->payment ?? 0;
        }

        return [
            'month' => $month,
            'selectedProjectIds' => $selectedProjectIds,
            'selectedProjectId' => $selectedProjectId,
            'selectedProject' => $selectedProject,
            'allowances' => $allowances,
            'projects' => $projects,
            'outsourcingProjects' => $outsourcingProjects,
            'avgAchievementRate' => $avgAchievementRate,
            'matchedRule' => $matchedRule,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'salaryStart' => $salaryStart,
            'salaryEnd' => $salaryEnd,
            'selectedInvoiceCompanyCode' => $selectedInvoiceCompanyCode,
            'selectedInvoiceCompany' => $selectedInvoiceCompany,
            'invoiceCompanies' => $invoiceCompanies,
            'invoiceCompaniesTotal' => $invoiceCompaniesTotal,
            'invoiceCompaniesInitialTotal' => $invoiceCompaniesInitialTotal,
            'invoiceCompaniesRunningTotal' => $invoiceCompaniesRunningTotal,
            'invoiceCompaniesOtherTotal' => $invoiceCompaniesOtherTotal,
            'invoiceCompaniesTaxTotal' => $invoiceCompaniesTaxTotal,
            'invoiceCompaniesError' => $invoiceCompaniesError,
            'invoiceDetails' => $invoiceDetails,
            'invoiceDetailsTotal' => $invoiceDetailsTotal,
            'invoiceInitialTotal' => $invoiceInitialTotal,
            'invoiceRunningTotal' => $invoiceRunningTotal,
            'invoiceOtherTotal' => $invoiceOtherTotal,
            'invoiceTaxTotal' => $invoiceTaxTotal,
            'invoiceDetailsError' => $invoiceDetailsError,
            'totalBillingAmount' => $totalBillingAmount,
            'totalBillingAmountExcludingTax' => $totalBillingAmountExcludingTax,
            'invoiceDetailsAmountExcludingTax' => $invoiceDetailsAmountExcludingTax,
            'totalCostAmount' => $totalCostAmount,
        ];
    }

    private function buildInvoiceCompanySummaries(Carbon $periodStart, Carbon $periodEnd): array
    {
        try {
            $invoiceRows = $this->buildFilteredInvoiceQuery($periodStart, $periodEnd)
                ->selectRaw("
                    invoices.id,
                    invoices.company_code,
                    COALESCE(NULLIF(companies.disp_name, ''), companies.name, '取引先未登録') AS company_name,
                    invoices.billing_date,
                    invoices.document_number,
                    invoices.sales_classes,
                    invoices.merchandise_code,
                    invoices.merchandise_name,
                    invoices.quantity,
                    invoices.unit_price,
                    invoices.amount,
                    invoices.voucher_total
                ")
                ->orderBy('invoices.billing_date')
                ->orderBy('invoices.document_number')
                ->orderBy('invoices.id')
                ->get()
                ->map(fn ($invoiceRow) => $this->decorateInvoiceRow($invoiceRow));

            $invoiceCompanies = $invoiceRows
                ->groupBy('company_code')
                ->map(function ($companyRows, $companyCode) {
                    $initialTotal = (float) $companyRows->sum(fn ($invoiceRow) => ($invoiceRow->billing_type_label ?? '') === 'イニシャル' ? (float) ($invoiceRow->amount ?? 0) : 0);
                    $runningTotal = (float) $companyRows->sum(fn ($invoiceRow) => ($invoiceRow->billing_type_label ?? '') === 'ランニング' ? (float) ($invoiceRow->amount ?? 0) : 0);
                    $otherTotal = (float) $companyRows->sum(fn ($invoiceRow) => ($invoiceRow->billing_type_label ?? '') === 'その他' ? (float) ($invoiceRow->amount ?? 0) : 0);
                    $taxTotal = (float) $companyRows->sum(fn ($invoiceRow) => ($invoiceRow->billing_type_label ?? '') === '消費税等' ? (float) ($invoiceRow->amount ?? 0) : 0);
                    $totalAmount = (float) $companyRows->sum(fn ($invoiceRow) => (float) ($invoiceRow->amount ?? 0));

                    return (object) [
                        'company_code' => $companyCode,
                        'company_name' => $companyRows->first()->company_name ?? '取引先未登録',
                        'initial_total' => $initialTotal,
                        'running_total' => $runningTotal,
                        'other_total' => $otherTotal,
                        'tax_total' => $taxTotal,
                        'ex_tax_total' => $initialTotal + $runningTotal + $otherTotal,
                        'total_amount' => $totalAmount,
                    ];
                })
                ->sortByDesc('total_amount')
                ->values();

            $invoiceCompaniesTotal = (float) $invoiceCompanies->sum(fn ($invoiceCompany) => (float) ($invoiceCompany->total_amount ?? 0));
            $invoiceCompaniesInitialTotal = (float) $invoiceCompanies->sum(fn ($invoiceCompany) => (float) ($invoiceCompany->initial_total ?? 0));
            $invoiceCompaniesRunningTotal = (float) $invoiceCompanies->sum(fn ($invoiceCompany) => (float) ($invoiceCompany->running_total ?? 0));
            $invoiceCompaniesOtherTotal = (float) $invoiceCompanies->sum(fn ($invoiceCompany) => (float) ($invoiceCompany->other_total ?? 0));
            $invoiceCompaniesTaxTotal = (float) $invoiceCompanies->sum(fn ($invoiceCompany) => (float) ($invoiceCompany->tax_total ?? 0));

            return [$invoiceCompanies, $invoiceCompaniesTotal, $invoiceCompaniesInitialTotal, $invoiceCompaniesRunningTotal, $invoiceCompaniesOtherTotal, $invoiceCompaniesTaxTotal, null];
        } catch (\Throwable $e) {
            report($e);

            return [collect(), 0, 0, 0, 0, 0, '請求一覧を取得できませんでした。'];
        }
    }

    private function buildInvoiceCompanyDetails(Carbon $periodStart, Carbon $periodEnd, $companyCode): array
    {
        if ($companyCode === null || $companyCode === '') {
            return [null, collect(), 0, 0, 0, 0, 0, null];
        }

        try {
            $invoiceDetails = $this->buildFilteredInvoiceQuery($periodStart, $periodEnd)
                ->where('invoices.company_code', $companyCode)
                ->selectRaw("
                    invoices.id,
                    invoices.company_code,
                    COALESCE(NULLIF(companies.disp_name, ''), companies.name, '取引先未登録') AS company_name,
                    invoices.billing_date,
                    invoices.document_number,
                    invoices.sales_classes,
                    invoices.merchandise_code,
                    invoices.merchandise_name,
                    invoices.quantity,
                    invoices.unit_price,
                    invoices.amount,
                    invoices.voucher_total
                ")
                ->orderBy('invoices.billing_date')
                ->orderBy('invoices.document_number')
                ->orderBy('invoices.id')
                ->get()
                ->map(fn ($invoiceDetail) => $this->decorateInvoiceRow($invoiceDetail));

            $selectedInvoiceCompany = $invoiceDetails->isNotEmpty()
                ? (object) [
                    'company_code' => $invoiceDetails->first()->company_code,
                    'company_name' => $invoiceDetails->first()->company_name,
                ]
                : (object) [
                    'company_code' => $companyCode,
                    'company_name' => '取引先未登録',
                ];

            $invoiceDetailsTotal = (float) $invoiceDetails->sum(fn ($invoiceDetail) => (float) ($invoiceDetail->amount ?? 0));

            $invoiceInitialTotal = (float) $invoiceDetails->sum(fn ($invoiceDetail) => ($invoiceDetail->billing_type_label ?? '') === 'イニシャル' ? (float) ($invoiceDetail->amount ?? 0) : 0);
            $invoiceRunningTotal = (float) $invoiceDetails->sum(fn ($invoiceDetail) => ($invoiceDetail->billing_type_label ?? '') === 'ランニング' ? (float) ($invoiceDetail->amount ?? 0) : 0);
            $invoiceOtherTotal = (float) $invoiceDetails->sum(fn ($invoiceDetail) => ($invoiceDetail->billing_type_label ?? '') === 'その他' ? (float) ($invoiceDetail->amount ?? 0) : 0);
            $invoiceTaxTotal = (float) $invoiceDetails->sum(fn ($invoiceDetail) => ($invoiceDetail->billing_type_label ?? '') === '消費税等' ? (float) ($invoiceDetail->amount ?? 0) : 0);

            return [$selectedInvoiceCompany, $invoiceDetails, $invoiceDetailsTotal, $invoiceInitialTotal, $invoiceRunningTotal, $invoiceOtherTotal, $invoiceTaxTotal, null];
        } catch (\Throwable $e) {
            report($e);

            return [null, collect(), 0, 0, 0, 0, 0, '取引先ごとの請求内容を取得できませんでした。'];
        }
    }

    private function resolveInvoiceBillingTypeLabel(?string $salesClass): string
    {
        $normalizedSalesClass = $this->normalizeInvoiceSalesClass($salesClass);

        if ($normalizedSalesClass === '') {
            return 'その他';
        }

        if ($this->isTaxSalesClass($normalizedSalesClass)) {
            return '消費税等';
        }

        if (preg_match('/^売(\d+)$/u', $normalizedSalesClass, $matches) !== 1) {
            return 'その他';
        }

        return ((int) $matches[1] % 2) === 1
            ? 'イニシャル'
            : 'ランニング';
    }

    private function buildFilteredInvoiceQuery(Carbon $periodStart, Carbon $periodEnd)
    {
        return DB::connection('other_mysql')
            ->table('invoices')
            ->leftJoin('companies', function ($join) {
                $join->on('invoices.company_code', '=', 'companies.company_code')
                    ->whereNull('companies.deleted_at');
            })
            ->whereBetween('invoices.billing_date', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->whereNotNull('invoices.company_code');
    }

    private function decorateInvoiceRow($invoiceRow): object
    {
        $invoiceRow->billing_type_label = $this->resolveInvoiceBillingTypeLabel($invoiceRow->sales_classes ?? null);

        return $invoiceRow;
    }

    private function normalizeInvoiceSalesClass(?string $salesClass): string
    {
        if ($salesClass === null || $salesClass === '') {
            return '';
        }

        $normalizedSalesClass = function_exists('mb_convert_kana')
            ? mb_convert_kana($salesClass, 'n', 'UTF-8')
            : $salesClass;

        return trim($normalizedSalesClass);
    }

    private function isTaxSalesClass(?string $salesClass): bool
    {
        return $this->normalizeInvoiceSalesClass($salesClass) === '消費税等';
    }

    private function writeAllowanceMonthlySalesExcel($sheet, array $data): void
    {
        $allowances = collect($data['allowances']);
        $projects = collect($data['projects']);
        $invoiceCompanies = collect($data['invoiceCompanies']);
        $invoiceDetails = collect($data['invoiceDetails']);
        $outsourcingProjects = collect($data['outsourcingProjects'] ?? []);
        $month = $data['month'];
        $periodStart = $data['periodStart'];
        $periodEnd = $data['periodEnd'];
        $salaryStart = $data['salaryStart'];
        $salaryEnd = $data['salaryEnd'];
        $selectedInvoiceCompanyCode = $data['selectedInvoiceCompanyCode'] ?? null;
        $selectedInvoiceCompany = $data['selectedInvoiceCompany'] ?? null;
        $invoiceCompaniesInitialTotal = (float) ($data['invoiceCompaniesInitialTotal'] ?? 0);
        $invoiceCompaniesRunningTotal = (float) ($data['invoiceCompaniesRunningTotal'] ?? 0);
        $invoiceCompaniesOtherTotal = (float) ($data['invoiceCompaniesOtherTotal'] ?? 0);
        $invoiceCompaniesTaxTotal = (float) ($data['invoiceCompaniesTaxTotal'] ?? 0);
        $invoiceCompaniesError = $data['invoiceCompaniesError'] ?? null;
        $invoiceInitialTotal = (float) ($data['invoiceInitialTotal'] ?? 0);
        $invoiceRunningTotal = (float) ($data['invoiceRunningTotal'] ?? 0);
        $invoiceOtherTotal = (float) ($data['invoiceOtherTotal'] ?? 0);
        $invoiceTaxTotal = (float) ($data['invoiceTaxTotal'] ?? 0);
        $invoiceDetailsError = $data['invoiceDetailsError'] ?? null;
        $totalBillingAmount = (float) ($data['totalBillingAmount'] ?? 0);
        $totalBillingAmountExcludingTax = (float) ($data['totalBillingAmountExcludingTax'] ?? ($invoiceCompaniesInitialTotal + $invoiceCompaniesRunningTotal + $invoiceCompaniesOtherTotal));
        $invoiceDetailsAmountExcludingTax = (float) ($data['invoiceDetailsAmountExcludingTax'] ?? ($invoiceInitialTotal + $invoiceRunningTotal + $invoiceOtherTotal));
        $totalCostAmount = (float) ($data['totalCostAmount'] ?? 0);
        $avgAchievementRate = (float) ($data['avgAchievementRate'] ?? 0);
        $matchedRule = $data['matchedRule'];

        $this->addExcelApprovalStampFrame($sheet, 'E');

        $sheet->setCellValue('A1', '月商達成手当管理表');
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A2', '対象月: ' . $month);
        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A3', '評価対象期間: ' . $periodStart->format('Y-m-d') . ' ～ ' . $periodEnd->format('Y-m-d'));
        $sheet->mergeCells('A3:D3');
        $sheet->setCellValue('A4', '給与締切期間: ' . $salaryStart->format('Y-m-d') . ' ～ ' . $salaryEnd->format('Y-m-d'));
        $sheet->mergeCells('A4:D4');
        $sheet->getStyle('A1:D1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:D1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:D4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A2:D4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getRowDimension(4)->setRowHeight(20);

        $rulesHeaderRow = 5;
        $sheet->setCellValue("A{$rulesHeaderRow}", '区分');
        $sheet->setCellValue("B{$rulesHeaderRow}", '請求売上金額');
        $sheet->setCellValue("C{$rulesHeaderRow}", '達成率');
        $sheet->setCellValue("D{$rulesHeaderRow}", '支給額');

        $ruleDataStartRow = $rulesHeaderRow + 1;
        if ($allowances->isEmpty()) {
            $sheet->setCellValue("A{$ruleDataStartRow}", '支給ルールがありません。');
            $sheet->mergeCells("A{$ruleDataStartRow}:D{$ruleDataStartRow}");
            $rulesEndRow = $ruleDataStartRow;
        } else {
            $ruleRows = $allowances
                ->values()
                ->map(function ($allowance) {
                    $amountRange = '';

                    if (!is_null($allowance->amount_min)) {
                        $amountRange .= number_format($allowance->amount_min) . '万円以上';
                    }

                    return [
                        'kubun' => (string) $allowance->kubun,
                        'amount_range' => $amountRange !== '' ? $amountRange : '-',
                        'achievement_rate' => is_null($allowance->achievement_rate) ? '-' : $allowance->achievement_rate . '%',
                        'payment' => is_null($allowance->payment) ? '-' : (float) $allowance->payment,
                    ];
                });

            foreach ($ruleRows as $index => $ruleRow) {
                $row = $ruleDataStartRow + $index;

                $sheet->setCellValue("A{$row}", $ruleRow['kubun']);
                $sheet->setCellValue("B{$row}", $ruleRow['amount_range']);
                $sheet->setCellValue("C{$row}", $ruleRow['achievement_rate']);
                $sheet->setCellValue("D{$row}", $ruleRow['payment']);
            }

            $rulesEndRow = $ruleDataStartRow + $allowances->count() - 1;

            $mergeRuleColumn = static function ($sheet, $rows, string $column, string $key, int $startRow): void {
                $rowCount = $rows->count();
                $mergeStartIndex = 0;

                for ($index = 1; $index <= $rowCount; $index++) {
                    if ($index < $rowCount && (string) $rows[$index][$key] === (string) $rows[$mergeStartIndex][$key]) {
                        continue;
                    }

                    if ($index - $mergeStartIndex > 1) {
                        $firstRow = $startRow + $mergeStartIndex;
                        $lastRow = $startRow + $index - 1;
                        $sheet->mergeCells("{$column}{$firstRow}:{$column}{$lastRow}");
                    }

                    $mergeStartIndex = $index;
                }
            };

            $mergeRuleColumn($sheet, $ruleRows, 'A', 'kubun', $ruleDataStartRow);
            $mergeRuleColumn($sheet, $ruleRows, 'B', 'amount_range', $ruleDataStartRow);
            $mergeRuleColumn($sheet, $ruleRows, 'C', 'achievement_rate', $ruleDataStartRow);
            $mergeRuleColumn($sheet, $ruleRows, 'D', 'payment', $ruleDataStartRow);
        }

        $this->applyExcelTableStyle($sheet, "A{$rulesHeaderRow}:D{$rulesEndRow}");
        $this->applyExcelHeaderStyle($sheet, "A{$rulesHeaderRow}:D{$rulesHeaderRow}");
        if ($allowances->isNotEmpty()) {
            $this->applyExcelNumberFormat($sheet, "D{$ruleDataStartRow}:D{$rulesEndRow}", '#,##0"円"');
        }
        $sheet->getStyle("A{$rulesHeaderRow}:D{$rulesEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sectionRow = $rulesEndRow + 2;
        $this->setExcelSectionTitle($sheet, $sectionRow, '月次集計', 'D');

        $summaryHeaderRow = $sectionRow + 1;
        $summaryValueRow = $summaryHeaderRow + 1;
        $summaryHeaders = [
            'A' => '請求イニシャル合計',
            'B' => '請求ランニング合計',
            'C' => '請求売上金額',
            'D' => '外注費+その他経費合計',
            'E' => '達成率',
            'F' => '区分',
            'G' => '支給額',
        ];

        foreach ($summaryHeaders as $column => $label) {
            $sheet->setCellValue("{$column}{$summaryHeaderRow}", $label);
        }

        $sheet->setCellValue("A{$summaryValueRow}", $invoiceCompaniesInitialTotal);
        $sheet->setCellValue("B{$summaryValueRow}", $invoiceCompaniesRunningTotal);
        $sheet->setCellValue("C{$summaryValueRow}", $totalBillingAmount);
        $sheet->setCellValue("D{$summaryValueRow}", $totalCostAmount);
        $sheet->setCellValue("E{$summaryValueRow}", $avgAchievementRate / 100);
        $sheet->setCellValue("F{$summaryValueRow}", $matchedRule->kubun ?? '-');
        $sheet->setCellValue(
            "G{$summaryValueRow}",
            isset($matchedRule->payment) && $matchedRule->payment !== null
                ? (float) $matchedRule->payment
                : '-'
        );

        $this->applyExcelTableStyle($sheet, "A{$summaryHeaderRow}:G{$summaryValueRow}");
        $this->applyExcelHeaderStyle($sheet, "A{$summaryHeaderRow}:G{$summaryHeaderRow}");
        $this->applyExcelNumberFormat($sheet, "A{$summaryValueRow}:G{$summaryValueRow}", '#,##0"円"');
        $this->applyExcelNumberFormat($sheet, "E{$summaryValueRow}", '0.0%');
        $this->applyExcelNumberFormat($sheet, "G{$summaryValueRow}", '#,##0"円"');
        $sheet->getStyle("A{$summaryHeaderRow}:G{$summaryHeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$summaryValueRow}:G{$summaryValueRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$summaryValueRow}:G{$summaryValueRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $projectSectionRow = $summaryValueRow + 3;
        $this->setExcelSectionTitle($sheet, $projectSectionRow, '外注案件一覧', 'F');
        $this->setExcelNoteRow($sheet, $projectSectionRow + 1, '外注費またはその他経費を含む請求を表示しています。', 'F');

        $projectHeaderRow = $projectSectionRow + 3;
        $sheet->setCellValue("A{$projectHeaderRow}", '案件名');
        $sheet->setCellValue("B{$projectHeaderRow}", '顧客名');
        $sheet->setCellValue("C{$projectHeaderRow}", '請求月');
        $sheet->setCellValue("D{$projectHeaderRow}", '外注費');
        $sheet->setCellValue("E{$projectHeaderRow}", 'その他経費');
        $sheet->mergeCells("E{$projectHeaderRow}:F{$projectHeaderRow}");
    
        $sheet->setCellValue("G{$projectHeaderRow}", '外注+その他経費');
        $sheet->mergeCells("G{$projectHeaderRow}:H{$projectHeaderRow}");


        $projectDataStartRow = $projectHeaderRow + 1;
        if ($outsourcingProjects->isEmpty()) {
            $sheet->setCellValue("A{$projectDataStartRow}", '対象の案件がありません。');
            $sheet->mergeCells("A{$projectDataStartRow}:H{$projectDataStartRow}");
            $projectEndRow = $projectDataStartRow;
        } else {
            foreach ($outsourcingProjects as $index => $project) {
                $row = $projectDataStartRow + $index;
                $sheet->setCellValue("A{$row}", Str::limit((string) $project->project_name, 40, '...'));
                $sheet->setCellValue("B{$row}", $project->customer_name ?? '-');
                $sheet->setCellValue("C{$row}", $project->billing_date ?? '-');
                $sheet->setCellValue("D{$row}", (float) ($project->outsourcing_cost ?? 0));
                $sheet->setCellValue("E{$row}", (float) ($project->other_expenses ?? 0));
                $sheet->mergeCells("E{$row}:F{$row}");
                $sheet->setCellValue("G{$row}", (float) (($project->outsourcing_cost ?? 0) + ($project->other_expenses ?? 0)));
                $sheet->mergeCells("G{$row}:H{$row}");
            }

            $projectEndRow = $projectDataStartRow + $outsourcingProjects->count() - 1;
        }

        $this->applyExcelTableStyle($sheet, "A{$projectHeaderRow}:H{$projectEndRow}");
        $this->applyExcelHeaderStyle($sheet, "A{$projectHeaderRow}:H{$projectHeaderRow}");
        if ($outsourcingProjects->isNotEmpty()) {
            $this->applyExcelNumberFormat($sheet, "D{$projectDataStartRow}:H{$projectEndRow}", '#,##0"円"');
            $sheet->getStyle("A{$projectDataStartRow}:B{$projectEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C{$projectDataStartRow}:C{$projectEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$projectDataStartRow}:H{$projectEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $detailSectionStartRow = $projectEndRow + 3;

        if (filled($selectedInvoiceCompanyCode)) {
            $this->setExcelSectionTitle($sheet, $detailSectionStartRow, '請求内容', 'I');

            if ($invoiceDetailsError) {
                $messageRow = $detailSectionStartRow + 3;
                $this->setExcelMessageRow($sheet, $messageRow, $invoiceDetailsError, 'I');
                $detailSectionEndRow = $messageRow;
            } else {
                $companySummaryHeaderRow = $detailSectionStartRow + 3;
                $companySummaryValueRow = $companySummaryHeaderRow + 1;

                $sheet->setCellValue("A{$companySummaryHeaderRow}", '取引先コード');
                $sheet->setCellValue("B{$companySummaryHeaderRow}", '取引先名');
                $sheet->setCellValue("C{$companySummaryHeaderRow}", '請求イニシャル金額');
                $sheet->setCellValue("D{$companySummaryHeaderRow}", '請求ランニング金額');
                $sheet->setCellValue("E{$companySummaryHeaderRow}", '請求売上金額');

                $sheet->setCellValue("A{$companySummaryValueRow}", $selectedInvoiceCompany?->company_code ?? $selectedInvoiceCompanyCode);
                $sheet->setCellValue("B{$companySummaryValueRow}", $selectedInvoiceCompany?->company_name ?? '取引先未登録');
                $sheet->setCellValue("C{$companySummaryValueRow}", $invoiceInitialTotal);
                $sheet->setCellValue("D{$companySummaryValueRow}", $invoiceRunningTotal);
                $sheet->setCellValue("E{$companySummaryValueRow}", $invoiceDetailsTotal);

                $this->applyExcelTableStyle($sheet, "A{$companySummaryHeaderRow}:E{$companySummaryValueRow}");
                $this->applyExcelHeaderStyle($sheet, "A{$companySummaryHeaderRow}:E{$companySummaryHeaderRow}");
                $this->applyExcelNumberFormat($sheet, "C{$companySummaryValueRow}:E{$companySummaryValueRow}", '#,##0"円"');
                $sheet->getStyle("A{$companySummaryHeaderRow}:E{$companySummaryHeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$companySummaryValueRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$companySummaryValueRow}:E{$companySummaryValueRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $invoiceHeaderRow = $companySummaryValueRow + 3;
                $sheet->setCellValue("A{$invoiceHeaderRow}", '請求日');
                $sheet->setCellValue("B{$invoiceHeaderRow}", '伝票番号');
                $sheet->setCellValue("C{$invoiceHeaderRow}", '請求種別');
                $sheet->setCellValue("D{$invoiceHeaderRow}", '商品コード');
                $sheet->setCellValue("E{$invoiceHeaderRow}", '商品名');
                $sheet->setCellValue("F{$invoiceHeaderRow}", '数量');
                $sheet->setCellValue("G{$invoiceHeaderRow}", '単価');
                $sheet->setCellValue("H{$invoiceHeaderRow}", '金額');

                $invoiceDataStartRow = $invoiceHeaderRow + 1;
                if ($invoiceDetails->isEmpty()) {
                    $sheet->setCellValue("A{$invoiceDataStartRow}", 'この取引先の請求データがありません。');
                    $sheet->mergeCells("A{$invoiceDataStartRow}:H{$invoiceDataStartRow}");
                    $detailSectionEndRow = $invoiceDataStartRow;
                } else {
                    foreach ($invoiceDetails as $index => $invoiceDetail) {
                        $row = $invoiceDataStartRow + $index;
                        $sheet->setCellValue("A{$row}", $invoiceDetail->billing_date ?? '-');
                        $sheet->setCellValue("B{$row}", $invoiceDetail->document_number ?? '-');
                        $sheet->setCellValue("C{$row}", $invoiceDetail->billing_type_label ?? '-');
                        $sheet->setCellValue("D{$row}", $invoiceDetail->merchandise_code ?? '-');
                        $sheet->setCellValue("E{$row}", $invoiceDetail->merchandise_name ?? '-');
                        $sheet->setCellValue("F{$row}", is_null($invoiceDetail->quantity) ? '-' : (float) $invoiceDetail->quantity);
                        $sheet->setCellValue("G{$row}", is_null($invoiceDetail->unit_price) ? '-' : (float) $invoiceDetail->unit_price);
                        $sheet->setCellValue("H{$row}", is_null($invoiceDetail->amount) ? '-' : (float) $invoiceDetail->amount);
                    }

                    $detailSectionEndRow = $invoiceDataStartRow + $invoiceDetails->count() - 1;
                }

                $this->applyExcelTableStyle($sheet, "A{$invoiceHeaderRow}:H{$detailSectionEndRow}");
                $this->applyExcelHeaderStyle($sheet, "A{$invoiceHeaderRow}:H{$invoiceHeaderRow}");
                if ($invoiceDetails->isNotEmpty()) {
                    $this->applyExcelNumberFormat($sheet, "F{$invoiceDataStartRow}:F{$detailSectionEndRow}", '#,##0');
                    $this->applyExcelNumberFormat($sheet, "G{$invoiceDataStartRow}:H{$detailSectionEndRow}", '#,##0"円"');
                    $sheet->getStyle("E{$invoiceDataStartRow}:E{$detailSectionEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("F{$invoiceDataStartRow}:H{$detailSectionEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            }
        } else {
            $this->setExcelSectionTitle($sheet, $detailSectionStartRow, '請求一覧', 'H');
            $this->setExcelNoteRow($sheet, $detailSectionStartRow + 1, '全請求を対象にし、税抜と税込の両方を表示しています。税抜は消費税等を除外した金額です。', 'H');

            if ($invoiceCompaniesError) {
                $messageRow = $detailSectionStartRow + 3;
                $this->setExcelMessageRow($sheet, $messageRow, $invoiceCompaniesError, 'H');
                $detailSectionEndRow = $messageRow;
            } else {
                $invoiceCompanyHeaderRow = $detailSectionStartRow + 3;
                $sheet->setCellValue("A{$invoiceCompanyHeaderRow}", '取引先コード');
                $sheet->setCellValue("B{$invoiceCompanyHeaderRow}", '取引先名');
                $sheet->setCellValue("C{$invoiceCompanyHeaderRow}", 'イニシャル合計');
                $sheet->setCellValue("D{$invoiceCompanyHeaderRow}", 'ランニング合計');
                $sheet->setCellValue("E{$invoiceCompanyHeaderRow}", 'その他合計');
                $sheet->mergeCells("E{$invoiceCompanyHeaderRow}:F{$invoiceCompanyHeaderRow}");

                $sheet->setCellValue("G{$invoiceCompanyHeaderRow}", '請求合計');
                $sheet->mergeCells("G{$invoiceCompanyHeaderRow}:H{$invoiceCompanyHeaderRow}");

                $invoiceCompanyDataStartRow = $invoiceCompanyHeaderRow + 1;
                if ($invoiceCompanies->isEmpty()) {
                    $sheet->setCellValue("A{$invoiceCompanyDataStartRow}", '評価対象期間の請求データがありません。');
                    $sheet->mergeCells("A{$invoiceCompanyDataStartRow}:H{$invoiceCompanyDataStartRow}");
                    $detailSectionEndRow = $invoiceCompanyDataStartRow;
                } else {
                    foreach ($invoiceCompanies as $index => $invoiceCompany) {
                        $row = $invoiceCompanyDataStartRow + $index;
                        $sheet->setCellValue("A{$row}", $invoiceCompany->company_code ?? '-');
                        $sheet->setCellValue("B{$row}", $invoiceCompany->company_name ?? '取引先未登録');
                        $sheet->setCellValue("C{$row}", (float) ($invoiceCompany->initial_total ?? 0));
                        $sheet->setCellValue("D{$row}", (float) ($invoiceCompany->running_total ?? 0));
                        $sheet->setCellValue("E{$row}", (float) ($invoiceCompany->other_total ?? 0));
                        $sheet->mergeCells("E{$row}:F{$row}");
                        $sheet->setCellValue("G{$row}", (float) ($invoiceCompany->total_amount ?? 0));
                        $sheet->mergeCells("G{$row}:H{$row}");
                    }

                    $detailSectionEndRow = $invoiceCompanyDataStartRow + $invoiceCompanies->count() - 1;
                }

                $this->applyExcelTableStyle($sheet, "A{$invoiceCompanyHeaderRow}:H{$detailSectionEndRow}");
                $this->applyExcelHeaderStyle($sheet, "A{$invoiceCompanyHeaderRow}:H{$invoiceCompanyHeaderRow}");
                if ($invoiceCompanies->isNotEmpty()) {
                    $this->applyExcelNumberFormat($sheet, "C{$invoiceCompanyDataStartRow}:H{$detailSectionEndRow}", '#,##0"円"');
                    $sheet->getStyle("B{$invoiceCompanyDataStartRow}:B{$detailSectionEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("C{$invoiceCompanyDataStartRow}:H{$detailSectionEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            }
        }

        $lastContentRow = max($detailSectionEndRow, $summaryValueRow);

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Yu Gothic')->setSize(10);
        $sheet->getStyle("A1:H{$lastContentRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:H{$lastContentRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->setSize(14);

        $sheet->getColumnDimension('A')->setWidth(26);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(10);
        $sheet->getColumnDimension('F')->setWidth(10);
        $sheet->getColumnDimension('G')->setWidth(10);


        $this->configureExcelPrintLayout($sheet, 'H', $lastContentRow);
    }

    private function setExcelSectionTitle($sheet, int $row, string $title, string $endColumn = 'H'): void
    {
        $sheet->setCellValue("A{$row}", $title);
        $sheet->mergeCells("A{$row}:{$endColumn}{$row}");
        $sheet->getStyle("A{$row}:{$endColumn}{$row}")->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle("A{$row}:{$endColumn}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function setExcelNoteRow($sheet, int $row, string $note, string $endColumn = 'H'): void
    {
        $sheet->setCellValue("A{$row}", $note);
        $sheet->mergeCells("A{$row}:{$endColumn}{$row}");
        $sheet->getStyle("A{$row}:{$endColumn}{$row}")->getFont()->setItalic(true);
        $sheet->getStyle("A{$row}:{$endColumn}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function setExcelMessageRow($sheet, int $row, string $message, string $endColumn = 'H'): void
    {
        $sheet->setCellValue("A{$row}", $message);
        $sheet->mergeCells("A{$row}:{$endColumn}{$row}");
        $sheet->getStyle("A{$row}:{$endColumn}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function resolveMonth(Request $request): string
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

    private function resolvePeriod(string $month): array
    {
        $targetMonth = Carbon::createFromFormat('!Y-m', $month);

        $periodStart = $targetMonth->copy()->startOfMonth();
        $periodEnd = $targetMonth->copy()->endOfMonth();

        return [$periodStart, $periodEnd];
    }

    private function resolveSalaryPeriod(string $month): array
    {
        $targetMonth = Carbon::createFromFormat('!Y-m', $month);

        $salaryStart = $targetMonth->copy()->startOfMonth()->addDays(15);
        $salaryEnd = $salaryStart->copy()->addMonth()->subDay();

        return [$salaryStart, $salaryEnd];
    }

    private function extractSelectedProjectIds(Request $request): array
    {
        $projectIds = $request->input('project_ids', $request->input('project_id', []));

        if (!is_array($projectIds)) {
            $projectIds = [$projectIds];
        }

        return collect($projectIds)
            ->flatten()
            ->filter()
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values()
            ->all();
    }

    private function resolveAllowanceRule($allowances, ?float $projectAmount, ?float $profitRate): object
    {
        if ($projectAmount === null || $profitRate === null) {
            return (object) ['kubun' => '-', 'payment' => 0];
        }

        $rule = collect($allowances)
            ->sortByDesc(fn ($row) => (float) ($row->amount_min ?? -PHP_FLOAT_MAX))
            ->first(function ($row) use ($projectAmount, $profitRate) {
                $min = is_null($row->amount_min) ? null : (float) $row->amount_min * 10000;
                $max = is_null($row->amount_max) ? null : (float) $row->amount_max * 10000;

                return
                    (is_null($min) || $projectAmount >= $min) &&
                    (is_null($max) || $projectAmount < $max) &&
                    (is_null($row->achievement_rate) || $profitRate >= (float) $row->achievement_rate);
            });

        return $rule
            ? (object) ['kubun' => $rule->kubun, 'payment' => (int) $rule->payment]
            : (object) ['kubun' => '-', 'payment' => 0];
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
