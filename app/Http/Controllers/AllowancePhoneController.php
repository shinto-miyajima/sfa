<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AllowancePhoneController extends Controller
{
    public function index(Request $request)
    {
        // 管理者以外は手当画面に入れないようにする。
        // abort_unless((int) ($request->user()?->user_type ?? -1) === 0, 403);

        $data = $this->buildAllowancePhoneData($request);

        return view('pages.admin.allowance.allowance', [
            // 表示中のタブを明示して、電話手当用の部分ビューだけを読み込む
            'activeTab' => 'phone',
        ] + $data);
    }

    public function export(Request $request) // Excel出力のリクエストを受ける
    {
        // 管理者以外はエクスポートできないようにする。
        // abort_unless((int) ($request->user()?->user_type ?? -1) === 0, 403);

        $data = $this->buildAllowancePhoneData($request);

        // 既存テンプレートの書式に引っ張られないよう、新規Workbookで出力する
        $spreadsheet = new Spreadsheet();
        $usedSheetTitles = [];

        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle($this->buildPhoneSheetTitle('電話手当', $usedSheetTitles));
        $this->writeAllowancePhoneExcel($summarySheet, $data);

        foreach ($data['results'] as $result) {
            $projectSheet = $spreadsheet->createSheet();
            $projectSheet->setTitle($this->buildPhoneSheetTitle($result->user_name, $usedSheetTitles));
            $this->writeAllowancePhoneProjectExcel($projectSheet, $result);
        }

        $exportDir = storage_path('app/tmp');
        File::ensureDirectoryExists($exportDir);

        $fileName = 'allowance_phone_' . $data['month'] . '.xlsx';
        $filePath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        (new Xlsx($spreadsheet))->save($filePath);

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }

    private function buildAllowancePhoneData(Request $request): array
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = Carbon::createFromFormat('!Y-m', $month)->endOfMonth();
        $salaryStart = $start->copy()->addDays(15);
        $salaryEnd = $salaryStart->copy()->addMonth()->subDay();

        $users = DB::table('users') 
            ->whereNull('deleted_at')
            ->where('auth_project', 1)
            ->orderByRaw('department_id = 1 DESC')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get();

        $targets = DB::table('project_target') // 全体目標と個人目標の両方を取得する
            ->where('target_date', $start)
            ->get()
            ->groupBy('user_id');

        $allowances = DB::table('allowance_phones') // 電話手当の支給ルールを取得する
            ->orderByDesc('payment')
            ->get();

        $estimateResults = DB::table('projects') // 見積書の作成数と金額の集計を取る
            ->select(
                'assignee',
                DB::raw('COUNT(*) as result_count'),
                DB::raw('SUM(estimate_money) as result_amount')
            )
            ->whereBetween('estimate_create_date', [
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
            ])
            ->where('first_or_reissue', 1) //見積書の新規作成のみを対象とする（再発行はカウントしない）
            ->whereNull('deleted_at')
            ->groupBy('assignee')
            ->get()
            ->keyBy('assignee');

        $projectsByAssignee = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->select(
                'projects.id',
                'projects.project_name',
                'projects.customer_name',
                'projects.assignee',
                'projects.estimate_money',
                'projects.estimate_create_date',
                DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name")
            )
            ->whereBetween('projects.estimate_create_date', [
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
            ])
            ->where('projects.first_or_reissue', 1)
            ->whereNull('projects.deleted_at')
            ->orderBy('projects.assignee')
            ->orderBy('projects.estimate_create_date')
            ->orderBy('projects.id')
            ->get()
            ->groupBy('assignee');

        $results = [];

        // ユーザーごとに全体目標と個人目標の両方を見て、達成率の低い方を評価に使う
        foreach ($users as $user) {
            $target = $targets[$user->id] ?? collect();

            $globalTarget = $target->firstWhere('target_type', 1);
            $personalTarget = $target->firstWhere('target_type', 2);

            $globalCount = $globalTarget->target_count ?? 0;
            $globalAmount = $globalTarget->target_amount ?? 0;
            $personalCount = $personalTarget->target_count ?? 0;
            $personalAmount = $personalTarget->target_amount ?? 0;

            $hasActualResult = isset($estimateResults[$user->id]);
            $resultCount = $estimateResults[$user->id]->result_count ?? 0;
            $resultAmount = $estimateResults[$user->id]->result_amount ?? 0;
            $userProjects = $projectsByAssignee[$user->id] ?? collect();

            // 全体目標と個人目標の両方を見て、低い達成率を判定に使う
            $countAchievementRate = $this->lowerAchievementRate([
                $this->achievementRate($resultCount, $globalCount),
                $this->achievementRate($resultCount, $personalCount),
            ]);

            // 金額も同じ考え方で、低い達成率を採用する
            $amountAchievementRate = $this->lowerAchievementRate([
                $this->achievementRate($resultAmount, $globalAmount),
                $this->achievementRate($resultAmount, $personalAmount),
            ]);

            // まず通常の判定を出してから、全体目標と個人目標の関係で評価の上限をかける
            $rule = $this->resolveAllowanceRule(
                $allowances,
                $countAchievementRate,
                $amountAchievementRate,
                $hasActualResult,
                $personalTarget !== null
            );

            // 全体目標と個人目標の関係で評価の上限をかける。上限をかけるルールが適用されるときは、通常の判定で出たルールよりも支給額が少ないルールに置き換える
            $ruleCapId = $this->resolveAllowanceRuleCapId(
                $globalCount,
                $personalCount,
                $globalAmount,
                $personalAmount
            );

            // 上限をかけるルールが適用されるときは、通常の判定で出たルールよりも支給額が少ないルールに置き換える
            if ($ruleCapId !== null && isset($rule->payment)) {
                $ruleCap = $allowances->firstWhere('id', $ruleCapId);

                if ($ruleCap && (int) $rule->payment > (int) $ruleCap->payment) {
                    $rule = $ruleCap;
                }
            }

            $isTrialPeriod = (bool) ($user->trial_period ?? false);

            $results[] = (object) [
                'user_id' => $user->id,
                'user_name' => $user->last_name . ' ' . $user->first_name,
                'is_trial_period' => $isTrialPeriod,
                'global_target_count' => $globalCount,
                'global_target_amount' => $globalAmount, 
                'personal_target_count' => $personalCount,
                'personal_target_amount' => $personalAmount,
                'result_count' => $resultCount,
                'result_amount' => $resultAmount,
                'result_count_achievement_rate' => $this->formatAchievementRate($countAchievementRate), // 達成率は小数点1位まで計算して、表示は四捨五入して整数%で出す
                'result_amount_achievement_rate' => $this->formatAchievementRate($amountAchievementRate),// 達成率は小数点1位まで計算して、表示は四捨五入して整数%で出す
                'category' => $isTrialPeriod ? '-' : ($rule->kubun ?? ''),
                'reward' => $isTrialPeriod ? null : ($rule->payment ?? 0),
                'projects' => $userProjects->values(),
                'project_count' => $userProjects->count(),
                // クリックした行と同じ担当者・同じ月の案件一覧へ遷移する
                'project_list_url' => route('order.project_list', [
                    'active_tab' => '#tab-1',
                    'tally' => 'month',
                    'sales_staff' => $user->id,
                    'first_or_reissue' => 1,
                    'month_tally_start' => $start->format('Y-m-d'),
                    'month_tally_end' => $end->format('Y-m-d'),
                ]),
            ];
        }

        return [
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'salaryStart' => $salaryStart,
            'salaryEnd' => $salaryEnd,
            'allowances' => $allowances,
            'results' => $results,
        ];
    }

    private function writeAllowancePhoneProjectExcel($sheet, object $result): void
    {
        $projects = collect($result->projects ?? []);
        $userName = $result->user_name ?? '対象ユーザー';

        $this->addExcelApprovalStampFrame($sheet, 'F');

        $sheet->setCellValue('A1', $userName . ' の案件一覧');
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A2', '担当者: ' . $userName);
        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A3', '件数: ' . $projects->count() . '件');
        $sheet->mergeCells('A3:E3');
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

        $sheet->setCellValue('A5', '案件名');
        $sheet->setCellValue('B5', '顧客名');
        $sheet->setCellValue('C5', '担当者');
        $sheet->mergeCells('C5:D5');
        $sheet->setCellValue('E5', '見積作成日');
        $sheet->mergeCells('E5:F5');
        $sheet->setCellValue('G5', '見積金額');
        $sheet->mergeCells('G5:H5');

        $row = 6;
        foreach ($projects as $project) {
            $sheet->setCellValue("A{$row}", $project->project_name ?? '-');
            $sheet->setCellValue("B{$row}", $project->customer_name ?? '-');
            $sheet->mergeCells("C{$row}:D{$row}");
            $sheet->setCellValue("C{$row}", $project->user_name ?? $userName);
            $sheet->mergeCells("E{$row}:F{$row}");
            $sheet->setCellValue(
                "E{$row}",
                !empty($project->estimate_create_date)
                    ? Carbon::parse($project->estimate_create_date)->format('Y-m-d')
                    : '-'
            );
            $sheet->mergeCells("G{$row}:H{$row}");
            $sheet->setCellValue("G{$row}", $project->estimate_money ?? 0);
            $row++;
        }

        $lastRow = $row - 1;

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Yu Gothic')->setSize(10);
        $sheet->getStyle('A1:E3')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1:H' . max($lastRow, 5))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:E1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:E3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $this->applyExcelTableStyle($sheet, 'A5:H' . max($lastRow, 5));
        $this->applyExcelHeaderStyle($sheet, 'A5:H5');

        if ($projects->isEmpty()) {
            $sheet->setCellValue('A6', '対象案件がありません。');
            $sheet->mergeCells('A6:H6');
            $sheet->getStyle('A6:H6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $this->applyExcelNumberFormat($sheet, 'G6:G' . $lastRow, '#,##0"円"');
            $sheet->getStyle('A6:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('D6:F' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G6:H' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(10);
        $sheet->getColumnDimension('F')->setWidth(10);
        $sheet->getColumnDimension('G')->setWidth(10);
        $sheet->getColumnDimension('H')->setWidth(10);
        $sheet->getColumnDimension('I')->setWidth(10);

        $this->configureExcelPrintLayout($sheet, 'I', max($lastRow, 6));
    }

    private function buildPhoneSheetTitle(string $baseTitle, array &$usedSheetTitles): string
    {
        $baseTitle = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '', $baseTitle) ?: 'Sheet';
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

    private function resolveAllowanceRule($allowances, ?float $countRate, ?float $amountRate, bool $hasActualResult, bool $hasPersonalTarget)
    {
        if (!$hasPersonalTarget) {
            return $allowances->firstWhere('id', '6') ?? $allowances->last();
        } // 実績がない場合は、見積書作成数0%とみなして判定する（見積書金額は0円で達成率も0%になる）

        if (!$hasActualResult) {
            return $allowances->firstWhere('id', '5') ?? $allowances->last();
        } // どちらの達成率も0%未満のときは、見積書作成数0%のルールを適用する

        $rule = $allowances->first(function ($allowance) use ($countRate, $amountRate) {
            return
                (is_null($allowance->estimate_count_min) || $countRate >= $allowance->estimate_count_min) &&
                (is_null($allowance->estimate_count_max) || $countRate <= $allowance->estimate_count_max) &&
                (is_null($allowance->estimate_amount_min) || $amountRate >= $allowance->estimate_amount_min) &&
                (is_null($allowance->estimate_amount_max) || $amountRate <= $allowance->estimate_amount_max);
        }); // 達成率の範囲に当てはまるルールを探す。見つからないときは、見積書作成数0%のルールを適用する

        return $rule ?? $allowances->firstWhere('id', '6') ?? $allowances->last();
    }

    private function resolveAllowanceRuleCapId($globalCount, $personalCount, $globalAmount, $personalAmount): ?int
    {
        $countCapId = $this->targetCapRuleId($globalCount, $personalCount);
        $amountCapId = $this->targetCapRuleId($globalAmount, $personalAmount);

        $capIds = array_values(array_filter([
            $countCapId,
            $amountCapId,
        ]));  // どちらもnullでないときは、より厳しい方（数値が小さい方）を採用する。どちらか一方だけがnullでないときは、そのルールIDを採用する。両方ともnullのときは、上限なしとする。

        if (empty($capIds)) {
            return null;
        }

        return max($capIds);
    }

    private function targetCapRuleId($globalTarget, $personalTarget): ?int
    {
        if (!is_numeric($globalTarget) || !is_numeric($personalTarget)) {
            return null;
        } // どちらも数値として比較できないときは、上限なしとする

        $globalTarget = (float) $globalTarget;
        $personalTarget = (float) $personalTarget;

        // 個人目標が小さいときはCまで、同じときはBまでに制限する
        if ($personalTarget < $globalTarget) {
            return 4; // C評価が上限
        }

        if ($personalTarget == $globalTarget) {
            return 3; // B評価が上限
        }

        return null;
    }

    private function achievementRate($actual, $target): ?float
    {
        if (!is_numeric($target) || (float) $target <= 0) {
            return null;
        }

        return round(((float) $actual / (float) $target) * 100, 1);
    }

    private function lowerAchievementRate(array $rates): ?float
    {
        $rates = array_values(array_filter($rates, static function ($rate) {
            return $rate !== null;
        }));

        if (empty($rates)) {
            return null;
        }

        return min($rates);
    }

    private function formatAchievementRate(?float $rate): string
    {
        if ($rate === null) {
            return '-';
        }

        return number_format($rate, 0) . '%';
    }

    private function writeAllowancePhoneExcel($sheet, array $data): void
    {
        $allowances = $data['allowances'];
        $results = $data['results'];
        $start = $data['start'];
        $end = $data['end'];
        $salaryStart = $data['salaryStart'];
        $salaryEnd = $data['salaryEnd'];

        $this->addExcelApprovalStampFrame($sheet, 'I');

        $sheet->setCellValue('A1', '携帯電話補助手当の支給対象一覧');
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A2', '勤務6ヵ月以上の社員を支給対象とする手当です。個人目標設定値、見積書提出実績および見積書金額実績は、日報システム「案件」内の「月次集計表」に基づき評価します。');
        $sheet->mergeCells('A2:H2');

        $sheet->setCellValue('A5', '区分');
        $sheet->mergeCells('A5:B5');
        $sheet->setCellValue('C5', '実績：見積書作成数達成率');
        $sheet->mergeCells('C5:E5');
        $sheet->setCellValue('F5', '実績：見積書金額達成率');
        $sheet->mergeCells('F5:H5');
        $sheet->setCellValue('I5', '支給額（月額）');
        $sheet->mergeCells('I5:J5');

        $row = 6;
        $allowanceRows = collect($allowances)->values();

        foreach ($allowanceRows as $allowance) {

            $sheet->setCellValue("A{$row}", $allowance->kubun);
            $sheet->setCellValue("C{$row}", $allowance->estimate_count_text);
            $sheet->setCellValue("F{$row}", $allowance->estimate_amount_text);
            $sheet->setCellValue("I{$row}", $allowance->payment);

            // 中央寄せ
            $sheet->getStyle("A{$row}:J{$row}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // 支給額は右寄せ
            $sheet->getStyle("I{$row}:J{$row}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $row++;
        }

        $allowanceEndRow = $row - 1;

        $mergeAllowanceColumn = static function ($sheet, $rows, string $startColumn, string $endColumn, callable $valueResolver, int $startRow): void {
            $rowCount = $rows->count();
            $mergeStartIndex = 0;

            for ($index = 1; $index <= $rowCount; $index++) {
                if (
                    $index < $rowCount &&
                    (string) $valueResolver($rows[$index]) === (string) $valueResolver($rows[$mergeStartIndex])
                ) {
                    continue;
                }

                if ($index - $mergeStartIndex > 1) {
                    $firstRow = $startRow + $mergeStartIndex;
                    $lastRow = $startRow + $index - 1;
                    $sheet->mergeCells("{$startColumn}{$firstRow}:{$endColumn}{$lastRow}");
                } else {
                    $currentRow = $startRow + $mergeStartIndex;
                    $sheet->mergeCells("{$startColumn}{$currentRow}:{$endColumn}{$currentRow}");
                }

                $mergeStartIndex = $index;
            }
        };

        if ($allowanceRows->isNotEmpty()) {
            $mergeAllowanceColumn($sheet, $allowanceRows, 'A', 'B', fn ($allowance) => $allowance->kubun, 6);
            $mergeAllowanceColumn($sheet, $allowanceRows, 'C', 'E', fn ($allowance) => $allowance->estimate_count_text, 6);
            $mergeAllowanceColumn($sheet, $allowanceRows, 'F', 'H', fn ($allowance) => $allowance->estimate_amount_text, 6);
            $mergeAllowanceColumn($sheet, $allowanceRows, 'I', 'J', fn ($allowance) => $allowance->payment, 6);
        }

        // =====================
        // 罫線
        // =====================
        $sheet->getStyle("A5:J" . $allowanceEndRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);
        // 上の支給一覧の最終行を先に固定して、下の表に書式がはみ出さないようにする

        $row += 2;
        $sheet->setCellValue("A{$row}", '評価対象期間: ' . $start->format('Y-m-d') . ' ～ ' . $end->format('Y-m-d'));
        $sheet->mergeCells("A{$row}:K{$row}");
        $row++;
        $sheet->setCellValue("A{$row}", '給与締切期間: ' . $salaryStart->format('Y-m-d') . ' ～ ' . $salaryEnd->format('Y-m-d'));
        $sheet->mergeCells("A{$row}:K{$row}");
        $row++;
        $sheet->setCellValue(
            "A{$row}",
            '全体目標と個人目標が同じ場合はB評価が上限です。個人目標が全体目標より大きい場合は上限をかけません。個人目標が全体目標より小さい場合はC評価が上限です。'
        );
        $sheet->mergeCells("A{$row}:K{$row}");
        $row += 2;

        // 表のヘッダー行を作成する
        $sheet->setCellValue("A{$row}", '見積作成');
        $sheet->setCellValue("B{$row}", '全体目標');
        $sheet->mergeCells("B{$row}:C{$row}");
        $sheet->setCellValue("D{$row}", '個人目標');
        $sheet->mergeCells("D{$row}:E{$row}");
        $sheet->setCellValue("F{$row}", '実績');
        $sheet->mergeCells("F{$row}:J{$row}");
        $sheet->setCellValue("K{$row}", '区分');
        $sheet->setCellValue("L{$row}", '支給額');
        $sheet->setCellValue("M{$row}", '担当印');
        $sheet->mergeCells("K{$row}:K" . ($row + 1));
        $sheet->mergeCells("L{$row}:L" . ($row + 1));
        $sheet->mergeCells("M{$row}:M" . ($row + 1));
        $sheet->setCellValue("A" . ($row + 1), '名前');
        $sheet->setCellValue("B" . ($row + 1), '作成数');
        $sheet->setCellValue("C" . ($row + 1), '金額');
        $sheet->setCellValue("D" . ($row + 1), '作成数');
        $sheet->setCellValue("E" . ($row + 1), '金額');
        $sheet->setCellValue("F" . ($row + 1), '作成数');
        $sheet->setCellValue("G" . ($row + 1), '作成数達成率');
        $sheet->setCellValue("H" . ($row + 1), '金額');
        $sheet->setCellValue("I" . ($row + 1), '金額達成率');
        $sheet->mergeCells("I" . ($row + 1) . ":J" . ($row + 1));

        $dataStartRow = $row + 2;
        foreach ($results as $index => $result) {
            $currentRow = $dataStartRow + ($index * 2);
            $nextRow = $currentRow + 1;

            $sheet->setCellValue("A{$currentRow}", $result->user_name);
            $sheet->mergeCells("A{$currentRow}:A{$nextRow}");

            $sheet->setCellValue("B{$currentRow}", $result->global_target_count);
            $sheet->mergeCells("B{$currentRow}:B{$nextRow}");

            $sheet->setCellValue("C{$currentRow}", $result->global_target_amount);
            $sheet->mergeCells("C{$currentRow}:C{$nextRow}");

            $sheet->setCellValue("D{$currentRow}", $result->personal_target_count);
            $sheet->mergeCells("D{$currentRow}:D{$nextRow}");

            $sheet->setCellValue("E{$currentRow}", $result->personal_target_amount);
            $sheet->mergeCells("E{$currentRow}:E{$nextRow}");

            $sheet->setCellValue("F{$currentRow}", $result->result_count);
            $sheet->mergeCells("F{$currentRow}:F{$nextRow}");

            $sheet->setCellValue("G{$currentRow}", $result->result_count_achievement_rate);
            $sheet->mergeCells("G{$currentRow}:G{$nextRow}");

            $sheet->setCellValue("H{$currentRow}", $result->result_amount);
            $sheet->mergeCells("H{$currentRow}:H{$nextRow}");

            $sheet->setCellValue("I{$currentRow}", $result->result_amount_achievement_rate);
            $sheet->mergeCells("I{$currentRow}:J{$nextRow}");

            $sheet->setCellValue("K{$currentRow}", $result->category);
            $sheet->mergeCells("K{$currentRow}:K{$nextRow}");

            $sheet->setCellValue("L{$currentRow}", $result->reward === null ? '-' : $result->reward);
            $sheet->mergeCells("L{$currentRow}:L{$nextRow}");

            $sheet->mergeCells("M{$currentRow}:M{$nextRow}");
        }

        $lastRow = !empty($results)
        ? $dataStartRow + (count($results) * 2) - 1
        : $dataStartRow;

        // 見た目をページ寄りに整える
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Yu Gothic')->setSize(10);
        $sheet->getStyle('A1:L2')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1:M' . max($lastRow, 2))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:M' . max($lastRow, 2))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:H1')->getFont()->setBold(true)->setSize(14);

        $this->applyExcelTableStyle($sheet, 'A5:J' . $allowanceEndRow);
        $this->applyExcelHeaderStyle($sheet, 'A5:J5');
        $this->applyExcelTableStyle($sheet, 'A' . $row . ':M' . ($row + 1));
        $this->applyExcelHeaderStyle($sheet, 'A' . $row . ':M' . ($row + 1));
        if (!empty($results)) {
            $this->applyExcelTableStyle($sheet, 'A' . $dataStartRow . ':M' . $lastRow);
            $this->applyExcelNumberFormat($sheet, 'C' . $dataStartRow . ':C' . $lastRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'E' . $dataStartRow . ':E' . $lastRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'H' . $dataStartRow . ':H' . $lastRow, '#,##0');
            $this->applyExcelNumberFormat($sheet, 'L' . $dataStartRow . ':L' . $lastRow, '#,##0"円"');
        }
        if ($allowanceEndRow >= 6) {
            $this->applyExcelNumberFormat($sheet, 'I6:I' . $allowanceEndRow, '#,##0"円"');
        }

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(20);
        $sheet->getColumnDimension('G')->setWidth(20);
        $sheet->getColumnDimension('H')->setWidth(20);
        $sheet->getColumnDimension('I')->setWidth(10);
        $sheet->getColumnDimension('J')->setWidth(10);
        $sheet->getColumnDimension('K')->setWidth(10);
        $sheet->getColumnDimension('L')->setWidth(10);
        $sheet->getColumnDimension('M')->setWidth(10);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $this->configureExcelPrintLayout($sheet, 'M', max($lastRow, $dataStartRow));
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
