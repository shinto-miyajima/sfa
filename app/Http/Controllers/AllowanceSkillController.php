<?php

namespace App\Http\Controllers;

use App\Models\DailyWork;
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

class AllowanceSkillController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildAllowanceSkillData($request);

        return view('pages.admin.allowance.allowance', [
            'activeTab' => 'skill',
        ] + $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildAllowanceSkillData($request);

        $spreadsheet = new Spreadsheet();
        $usedSheetTitles = [];

        foreach ($data['selectedProjectIds'] as $index => $projectId) {
            $projectData = $this->buildAllowanceSkillData($request, (int) $projectId);

            $sheet = $index === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();

            $sheet->setTitle($this->buildAllowanceSkillSheetTitle($projectData['selectedProject'], $usedSheetTitles, $index));
            $this->writeAllowanceSkillExcel($sheet, $projectData);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $exportDir = storage_path('app/tmp');
        File::ensureDirectoryExists($exportDir);

        $fileName = 'allowance_skill_' . $data['month'] . '.xlsx';
        $filePath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        (new Xlsx($spreadsheet))->save($filePath);

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }

    public function projects(Request $request)
    {
        $data = $this->buildAllowanceSkillData($request);

        return response()->json([
            'month' => $data['month'],
            'html' => view('modals.allowance_skill_export_project_list', [
                'projects' => $data['projects'],
                'selectedProjectIds' => $data['selectedProjectIds'],
            ])->render(),
        ]);
    }

    private function buildAllowanceSkillData(Request $request, ?int $selectedProjectIdOverride = null): array
    {
        $month = $this->resolveSkillMonth($request);

        [$periodStart, $periodEnd] = $this->resolveSkillPeriod($month);
        [$salaryStart, $salaryEnd] = $this->resolveSkillSalaryPeriod($month);

        $allowanceSkills = DB::table('allowance_skills')->get();

        $projects = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->whereNull('projects.deleted_at')
            ->where('projects.state', 3)
            ->where('projects.accept', 1)
            ->where(function ($query) {
                $query->whereNull('projects.tech_start')
                    ->orWhere('projects.tech_start', '<>', '1000-01-01');
            })
            ->whereBetween('projects.scheduled_delivery', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('project_staffs')
                    ->whereColumn('project_staffs.project_id', 'projects.id')
                    ->whereNull('project_staffs.deleted_at')
                    ->where('project_staffs.role', 1)
                    ->where('project_staffs.user_id', 999998);
            })
            ->select(
                'projects.*',
                DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name"),
                DB::raw("COALESCE(tech_staffs.tech_staff_names, '-') as tech_staff_names")
            )
            ->select('projects.*', DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name"))
            ->orderByRaw('CASE WHEN (COALESCE(projects.estimate_money, 0) - COALESCE(projects.outsourcing_cost, 0) - COALESCE(projects.other_expenses, 0)) >= 1000000 THEN 0 ELSE 1 END')
            ->orderByRaw('(COALESCE(projects.estimate_money, 0) - COALESCE(projects.outsourcing_cost, 0) - COALESCE(projects.other_expenses, 0)) DESC')
            ->orderByDesc('projects.scheduled_delivery')
            ->orderByDesc('projects.id')
            ->get();

        $selectedProjectIds = $this->extractSelectedProjectIds($request, $projects);

        $isProjectExplicitlySelected = $request->filled('project_id') || $request->filled('project_ids');

        if ($selectedProjectIdOverride !== null) {
            $availableProjectIds = collect($projects)->pluck('id')->map(static fn ($value) => (int) $value)->all();

            if (in_array($selectedProjectIdOverride, $availableProjectIds, true)) {
                $selectedProjectIds = [(int) $selectedProjectIdOverride];
                $isProjectExplicitlySelected = true;
            } else {
                $selectedProjectIds = [];
                $isProjectExplicitlySelected = false;
            }
        }

        $selectedProjectId = $isProjectExplicitlySelected ? ($selectedProjectIds[0] ?? null) : null;

        $selectedProject = null;

        if ($selectedProjectId) {
            $selectedProject = DB::table('projects')
                ->join('users', 'projects.assignee', '=', 'users.id')
                ->where('projects.id', $selectedProjectId)
                ->whereNull('projects.deleted_at')
                ->where(function ($query) {
                    $query->whereNull('projects.tech_start')
                        ->orWhere('projects.tech_start', '<>', '1000-01-01');
                })
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('project_staffs')
                        ->whereColumn('project_staffs.project_id', 'projects.id')
                        ->whereNull('project_staffs.deleted_at')
                        ->where('project_staffs.role', 1)
                        ->where('project_staffs.user_id', 999998);
                })
                ->select(
                    'projects.id',
                    'projects.project_name',
                    'projects.estimate_money',
                    'projects.customer_name',
                    DB::raw('(COALESCE(projects.estimate_money, 0) - COALESCE(projects.outsourcing_cost, 0) - COALESCE(projects.other_expenses, 0)) AS profit'),
                    DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name")
                )
                ->first();
        }

        $projectTechStaffs = collect();

        if ($selectedProjectId) {

            $projectTechStaffs = DB::table('project_staffs')
                ->join('users', 'project_staffs.user_id', '=', 'users.id')
                ->where('project_staffs.project_id', $selectedProjectId)
                ->where('project_staffs.role', 1)
                ->where('users.department_id', 2)
                ->whereNull('project_staffs.deleted_at')
                ->select(
                    'project_staffs.user_id',
                    'project_staffs.ratio',
                    'project_staffs.money',
                    'project_staffs.target_work_time',
                    'users.department_id',
                    'users.last_name',
                    'users.first_name',
                    'users.trial_period'
                )
                ->orderBy('project_staffs.user_id')
                ->get()
                ->keyBy('user_id');

            $projectWorkUsers = DB::table('daily_works')
                ->join('dailies', 'daily_works.daily_id', '=', 'dailies.id')
                ->join('users', 'dailies.user_id', '=', 'users.id')
                ->where('daily_works.project_id', $selectedProjectId)
                ->where('users.department_id', 2)
                ->whereNull('daily_works.deleted_at')
                ->whereNull('dailies.deleted_at')
                ->select(
                    'dailies.user_id',
                    'users.department_id',
                    'users.last_name',
                    'users.first_name',
                    'users.trial_period',
                    DB::raw('SUM(daily_works.work_total) as actual_minutes')
                )
                ->groupBy('dailies.user_id', 'users.department_id', 'users.last_name', 'users.first_name', 'users.trial_period')
                ->orderBy('dailies.user_id')
                ->get()
                ->keyBy('user_id');

            // 作業実績のみ存在するユーザーも追加
            $missingWorkUsers = $projectWorkUsers->reject(function ($workUser, $userId) use ($projectTechStaffs) {
                return $projectTechStaffs->has($userId);
            })->map(function ($workUser) {
                return (object) [
                    'user_id' => $workUser->user_id,
                    'ratio' => null,
                    'money' => null,
                    'target_work_time' => 0,
                    'department_id' => $workUser->department_id ?? null,
                    'last_name' => $workUser->last_name,
                    'first_name' => $workUser->first_name,
                    'trial_period' => $workUser->trial_period ?? 0,
                ];
            });

            $projectTechStaffs = $projectTechStaffs
                ->values()
                ->concat($missingWorkUsers)
                ->map(function ($staff) use ($projectWorkUsers, $allowanceSkills, $selectedProject) {

                    $actualMinutes = (int) ($projectWorkUsers[$staff->user_id]->actual_minutes ?? 0);
                    $plannedMinutes = (int) ($staff->target_work_time ?? 0);
                    $plannedRatio = (int) ($staff->ratio ?? 0);
                    $isTrialPeriod = (bool) ($staff->trial_period ?? false);

                    $achievementRate = $plannedMinutes > 0
                        ? round(($actualMinutes / $plannedMinutes) * 100, 1)
                        : 0;

                    $projectAmount = (float) ($selectedProject->estimate_money ?? 0);
                    $matchedRule = $this->resolveAllowanceSkillRule($allowanceSkills, $projectAmount, $achievementRate);

                    return (object) [
                        'user_id' => $staff->user_id,
                        'user_name' => $staff->last_name . ' ' . $staff->first_name,
                        'planned_hours' => $this->formatMinutes($plannedMinutes),
                        'actual_hours' => $this->formatMinutes($actualMinutes),
                        'raw_planned_minutes' => $plannedMinutes,
                        'raw_actual_minutes' => $actualMinutes,
                        'ratio' => $plannedRatio,
                        'achievement_rate' => $achievementRate,
                        'is_trial_period' => $isTrialPeriod,
                        'matched_kubun' => $isTrialPeriod ? '-' : ($matchedRule->kubun ?? '-'),
                    ];
                });
        }

        $allowanceEligibleStaffs = $projectTechStaffs->reject(fn ($staff) => (bool) ($staff->is_trial_period ?? false))->values();

        $avgAchievementRate = $allowanceEligibleStaffs->isNotEmpty()
            ? round((float) $allowanceEligibleStaffs->avg('achievement_rate'), 1)
            : 0;

        $selectedProjectAmount = $selectedProject?->estimate_money !== null
            ? (float) $selectedProject->estimate_money
            : null;

        $matchedRule = $allowanceEligibleStaffs->isEmpty()
            ? (object) [
                'kubun' => '-',
                'payment' => null,
            ]
            : $this->resolveAllowanceSkillRule(
                $allowanceSkills,
                $selectedProjectAmount,
                $avgAchievementRate
            );

        $totalAllowancePayment = $matchedRule->payment ?? 0;

        /**
         * =========================================
         * 🔥 修正ポイント：比率ベース按分
         * weight = 予定 / 実績
         * =========================================
         */

        $remainders = [];
        $floorSum = 0;
        $eligibleRatioTotal = (float) $allowanceEligibleStaffs->sum(fn ($staff) => max(0, (float) ($staff->ratio ?? 0)));
        $eligibleCount = $allowanceEligibleStaffs->count();

        foreach ($projectTechStaffs as $i => $staff) {
            if ((bool) ($staff->is_trial_period ?? false)) {
                $staff->distributed_payment = null;
                continue;
            }

            $plannedRatio = max(0, (float) ($staff->ratio ?? 0));
            $weight = $eligibleRatioTotal > 0
                ? $plannedRatio / $eligibleRatioTotal
                : ($eligibleCount > 0 ? 1 / $eligibleCount : 0);
            $exact = $totalAllowancePayment * $weight;

            $staff->distributed_payment = (int) floor($exact);
            $remainders[$i] = $exact - $staff->distributed_payment;
            $floorSum += $staff->distributed_payment;
        }

        $shortage = $totalAllowancePayment - $floorSum;

        if ($shortage > 0) {
            arsort($remainders);

            foreach ($remainders as $i => $r) {
                if ($shortage <= 0) {
                    break;
                }

                $projectTechStaffs[$i]->distributed_payment += 1;
                $shortage--;
            }
        } elseif ($shortage < 0) {
            asort($remainders);

            foreach ($remainders as $i => $r) {
                if ($shortage >= 0) {
                    break;
                }

                if ($projectTechStaffs[$i]->distributed_payment <= 0) {
                    continue;
                }

                $projectTechStaffs[$i]->distributed_payment -= 1;
                $shortage++;
            }
        }

        if (!$selectedProjectId) {
            $this->injectSkillStatsToProjects($projects, $allowanceSkills, $periodStart, $periodEnd);
        }

        return [
            'month' => $month,
            'selectedProjectIds' => $selectedProjectIds,
            'selectedProjectId' => $selectedProjectId,
            'selectedProject' => $selectedProject,
            'allowance_skills' => $allowanceSkills,
            'projects' => $projects,
            'projectTechStaffs' => $projectTechStaffs,
            'hasTrialPeriodStaff' => $projectTechStaffs->contains(fn ($staff) => (bool) ($staff->is_trial_period ?? false)),
            'hasAllowanceEligibleStaff' => $allowanceEligibleStaffs->isNotEmpty(),
            'avgAchievementRate' => $avgAchievementRate,
            'matchedRule' => $matchedRule,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'salaryStart' => $salaryStart,
            'salaryEnd' => $salaryEnd,
        ];
    }

    private function resolveSkillMonth(Request $request): string
    {
        $month = $request->input('month');

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            return $month;
        }

        // 16日以降は翌月の手当を算出するため、月の途中でも翌月を対象にする。
        $today = now();

        return $today->day >= 16
            ? $today->copy()->addMonthNoOverflow()->format('Y-m')
            : $today->format('Y-m');
    }

    private function resolveSkillPeriod(string $month): array
    {
        $targetMonth = Carbon::createFromFormat('!Y-m', $month);

        // 15日締めの期間を算出するため、月の途中でも期間を固定する。
        $periodStart = $targetMonth->copy()->subMonthNoOverflow()->startOfMonth()->addDays(15);
        $periodStart = $targetMonth->copy()->subMonthNoOverflow()->startOfMonth();
        $periodEnd = $targetMonth->copy()->subMonthNoOverflow()->endOfMonth();

        return [$periodStart, $periodEnd];
    }

    private function resolveSkillSalaryPeriod(string $month): array
    {
        $targetMonth = Carbon::createFromFormat('!Y-m', $month);

        $salaryStart = $targetMonth->copy()->subMonthNoOverflow()->startOfMonth()->addDays(15);
        $salaryEnd = $salaryStart->copy()->addMonth()->subDay();

        return [$salaryStart, $salaryEnd];
    }

    private function extractSelectedProjectIds(Request $request, $projects): array
    {
        $projectIds = $request->input('project_ids', $request->input('project_id', []));
        $availableProjectIds = collect($projects)
            ->pluck('id')
            ->map(static fn ($value) => (int) $value)
            ->filter(static fn ($value) => $value > 0)
            ->values()
            ->all();

        if (!is_array($projectIds)) {
            $projectIds = [$projectIds];
        }

        $projectIds = collect($projectIds)
            ->flatten()
            ->filter(static fn ($value) => $value !== null && $value !== '')
            ->map(static fn ($value) => (int) $value)
            ->filter(static fn ($value) => $value > 0)
            ->filter(static fn ($value) => in_array($value, $availableProjectIds, true))
            ->unique()
            ->values()
            ->all();

        if (empty($projectIds)) {
            $projectIds = collect($projects)
                ->pluck('id')
                ->map(static fn ($value) => (int) $value)
                ->filter(static fn ($value) => $value > 0)
                ->values()
                ->all();
        }

        return $projectIds;
    }

    private function buildAllowanceSkillSheetTitle($selectedProject, array &$usedSheetTitles, int $index): string
    {
        // Excelのシート名は31文字以内で、特定の文字を使用できないため、案件名をベースにシート名を生成します。
        $baseTitle = trim((string) ($selectedProject?->project_name ?? '案件'));
        $baseTitle = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $baseTitle) ?? '';
        $baseTitle = str_replace(
            ['\\', '/', '?', '*', '[', ']', ':', '＼', '／', '？', '＊', '［', '］', '：'],
            '_',
            $baseTitle
        );
        $baseTitle = trim(preg_replace('/\s+/u', ' ', $baseTitle) ?? '', " \t\n\r\0\x0B'");
        $baseTitle = $baseTitle !== '' ? $baseTitle : '案件';
        $baseTitle = $this->truncateExcelSheetTitle($baseTitle, 31);

        $title = $baseTitle;
        $normalizedUsedSheetTitles = array_map(
            fn ($sheetTitle) => function_exists('mb_strtolower') ? mb_strtolower($sheetTitle) : strtolower($sheetTitle),
            $usedSheetTitles
        );

        $duplicateIndex = 2;
        while (in_array(function_exists('mb_strtolower') ? mb_strtolower($title) : strtolower($title), $normalizedUsedSheetTitles, true)) {
            $suffix = ' (' . $duplicateIndex . ')';
            $maxBaseLength = max(1, 31 - $this->excelSheetTitleLength($suffix));
            $title = $this->truncateExcelSheetTitle($baseTitle, $maxBaseLength) . $suffix;
            $duplicateIndex++;
        }

        $usedSheetTitles[] = $title;

        return $title;
    }

    private function truncateExcelSheetTitle(string $title, int $maxLength): string
    {
        return function_exists('mb_substr')
            ? mb_substr($title, 0, $maxLength)
            : substr($title, 0, $maxLength);
    }

    private function excelSheetTitleLength(string $title): int
    {
        return function_exists('mb_strlen')
            ? mb_strlen($title)
            : strlen($title);
    }

    private function writeAllowanceSkillExcel($sheet, array $data): void
    {
        $allowanceSkills = $data['allowance_skills'];
        $projectTechStaffs = $data['projectTechStaffs'];
        $selectedProject = $data['selectedProject'];
        $avgAchievementRate = $data['avgAchievementRate'];
        $matchedRule = $data['matchedRule'];
        $totalAllowancePayment = (int) ($matchedRule->payment ?? 0);
        $periodStart = $data['periodStart'];
        $periodEnd = $data['periodEnd'];
        $salaryStart = $data['salaryStart'];
        $salaryEnd = $data['salaryEnd'];

        $this->addExcelApprovalStampFrame($sheet, 'F');

        // 見出しは画面と同じ意味が伝わるように簡潔にする。
        $sheet->setCellValue('A1', '技術職能手当支給一覧');
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A2', '対象期間: ' . $periodStart->format('Y-m-d') . ' ～ ' . $periodEnd->format('Y-m-d'));
        $sheet->mergeCells('A2:E2');
        $selectedProjectLabel = $selectedProject
            ? trim(($selectedProject->project_name ?? '') . ' / ' . ($selectedProject->customer_name ?? '-'))
            : '未選択';
        $sheet->setCellValue('A3', '選択中の案件: ' . $selectedProjectLabel);
        $sheet->mergeCells('A3:E3');
        $sheet->setCellValue('A4', '給与締切期間: ' . $salaryStart->format('Y-m-d') . ' ～ ' . $salaryEnd->format('Y-m-d'));
        $sheet->mergeCells('A4:E4');
        $sheet->getStyle('A1:E4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:E4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getRowDimension(4)->setRowHeight(20);

        $sheet->setCellValue('A5', '区分');
        $sheet->setCellValue('B5', '判定基準');
        $sheet->setCellValue('D5', '評価');
        $sheet->setCellValue('G5', '支給額');
        $sheet->mergeCells('B5:C5');
        $sheet->mergeCells('D5:F5');
        $sheet->mergeCells('G5:H5');

        $ruleRows = collect($allowanceSkills)
            ->reject(fn ($rule) => (int) $rule->id === 5)
            ->values()
            ->map(function ($rule) {
                $rateText = '';
                if (!is_null($rule->amount_min)) {
                    $rateText .= number_format($rule->amount_min) . '万円以上';
                }
                if (!is_null($rule->amount_max)) {
                    $rateText .= (filled($rateText) ? ' ' : '') . number_format($rule->amount_max) . '万円未満';
                }
                if ($rateText === '') {
                    $rateText = '-';
                }

                return [
                    'kubun' => (string) $rule->kubun,
                    'rate_text' => $rateText,
                    'assessment' => $rule->assessment ?? '-',
                    'payment' => number_format($rule->payment) . '円',
                ];
            });

        $row = 6;
        foreach ($ruleRows as $ruleRow) {
            $sheet->setCellValue("A{$row}", $ruleRow['kubun']);
            $sheet->setCellValue("B{$row}", $ruleRow['rate_text']);
            $sheet->setCellValue("D{$row}", $ruleRow['assessment']);
            $sheet->setCellValue("G{$row}", $ruleRow['payment']);
            $row++;
        }

        $ruleTableEndRow = max(5, $row - 1);

        $mergeRuleColumn = static function ($sheet, $rows, string $startColumn, string $endColumn, string $key, int $startRow): void {
            $rowCount = $rows->count();
            $mergeStartIndex = 0;

            for ($index = 1; $index <= $rowCount; $index++) {
                if ($index < $rowCount && (string) $rows[$index][$key] === (string) $rows[$mergeStartIndex][$key]) {
                    continue;
                }

                $firstRow = $startRow + $mergeStartIndex;
                $lastRow = $startRow + $index - 1;

                if ($startColumn !== $endColumn || $firstRow !== $lastRow) {
                    $sheet->mergeCells("{$startColumn}{$firstRow}:{$endColumn}{$lastRow}");
                }

                $mergeStartIndex = $index;
            }
        };

        if ($ruleRows->isNotEmpty()) {
            $mergeRuleColumn($sheet, $ruleRows, 'A', 'A', 'kubun', 6);
            $mergeRuleColumn($sheet, $ruleRows, 'B', 'C', 'rate_text', 6);
            $mergeRuleColumn($sheet, $ruleRows, 'D', 'F', 'assessment', 6);
            $mergeRuleColumn($sheet, $ruleRows, 'G', 'H', 'payment', 6);
        }

        $summaryStartRow = $ruleTableEndRow + 3;
        $sheet->setCellValue("A{$summaryStartRow}", '受注金額');
        $sheet->setCellValue("C{$summaryStartRow}", '全体達成率');
        $sheet->setCellValue("E{$summaryStartRow}", '区分');
        $sheet->setCellValue("G{$summaryStartRow}", '支給額');
        $sheet->mergeCells("A{$summaryStartRow}:B{$summaryStartRow}");
        $sheet->mergeCells("C{$summaryStartRow}:D{$summaryStartRow}");
        $sheet->mergeCells("E{$summaryStartRow}:F{$summaryStartRow}");
        $sheet->mergeCells("G{$summaryStartRow}:H{$summaryStartRow}");
        $sheet->setCellValue(
            "A" . ($summaryStartRow + 1),
            $selectedProject && $selectedProject->estimate_money !== null
                ? number_format((float) $selectedProject->estimate_money) . '円'
                : '-'
        );
        $sheet->setCellValue("C" . ($summaryStartRow + 1), number_format($avgAchievementRate, 1) . '%');
        $sheet->setCellValue("E" . ($summaryStartRow + 1), $matchedRule->kubun ?? '-');
        $sheet->setCellValue("G" . ($summaryStartRow + 1), isset($matchedRule->payment) ? number_format($matchedRule->payment) . '円' : '-');
        $sheet->mergeCells("A" . ($summaryStartRow + 1) . ":B" . ($summaryStartRow + 1));
        $sheet->mergeCells("C" . ($summaryStartRow + 1) . ":D" . ($summaryStartRow + 1));
        $sheet->mergeCells("E" . ($summaryStartRow + 1) . ":F" . ($summaryStartRow + 1));
        $sheet->mergeCells("G" . ($summaryStartRow + 1) . ":H" . ($summaryStartRow + 1));

        $projectStartRow = $summaryStartRow + 3;
        $sheet->setCellValue("A{$projectStartRow}", '担当者');
        $sheet->setCellValue("B{$projectStartRow}", '予定工数');
        $sheet->setCellValue("C{$projectStartRow}", '実績工数');
        $sheet->setCellValue("D{$projectStartRow}", '各担当者達成率');
        $sheet->setCellValue("E{$projectStartRow}", '支給割合');
        $sheet->setCellValue("F{$projectStartRow}", '支給額');
        $sheet->setCellValue("G{$projectStartRow}", '担当印');

        $detailRow = $projectStartRow + 1;
        foreach ($projectTechStaffs as $staff) {
            $isTrialPeriod = (bool) ($staff->is_trial_period ?? false);
            $payment = $isTrialPeriod ? null : (int) ($staff->distributed_payment ?? 0);
            $ratio = !$isTrialPeriod && $totalAllowancePayment > 0 ? ($payment / $totalAllowancePayment) : 0;
            $mergedEndRow = $detailRow + 1;

            $sheet->setCellValue("A{$detailRow}", $staff->user_name);
            $sheet->setCellValue("B{$detailRow}", $staff->planned_hours);
            $sheet->setCellValue("C{$detailRow}", $staff->actual_hours);
            $sheet->setCellValue("D{$detailRow}", (float) ($staff->achievement_rate ?? 0));
            $sheet->setCellValue("E{$detailRow}", $isTrialPeriod ? '-' : $ratio);
            $sheet->setCellValue("F{$detailRow}", $isTrialPeriod ? '-' : $payment);
            $sheet->mergeCells("A{$detailRow}:A{$mergedEndRow}");
            $sheet->mergeCells("B{$detailRow}:B{$mergedEndRow}");
            $sheet->mergeCells("C{$detailRow}:C{$mergedEndRow}");
            $sheet->mergeCells("D{$detailRow}:D{$mergedEndRow}");
            $sheet->mergeCells("E{$detailRow}:E{$mergedEndRow}");
            $sheet->mergeCells("F{$detailRow}:F{$mergedEndRow}");
            $sheet->mergeCells("G{$detailRow}:G{$mergedEndRow}");
            $detailRow += 2;
        }

        $detailEndRow = $projectTechStaffs->isEmpty()
            ? $detailRow
            : $detailRow - 1;

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Yu Gothic')->setSize(10);
        $sheet->getStyle('A1:H' . max($detailRow - 1, $summaryStartRow + 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:E1')->getFont()->setBold(true)->setSize(14);

        $this->applyExcelTableStyle($sheet, 'A5:H' . $ruleTableEndRow);
        $this->applyExcelHeaderStyle($sheet, 'A5:H5');
        $this->applyExcelTableStyle($sheet, 'A' . $summaryStartRow . ':H' . ($summaryStartRow + 1));
        $this->applyExcelHeaderStyle($sheet, 'A' . $summaryStartRow . ':H' . $summaryStartRow);
        $this->applyExcelTableStyle($sheet, 'A' . $projectStartRow . ':G' . $detailEndRow);
        $this->applyExcelHeaderStyle($sheet, 'A' . $projectStartRow . ':G' . $projectStartRow);
        $this->applyExcelNumberFormat($sheet, 'E' . ($summaryStartRow + 1), '0.0"%"');
        if (!$projectTechStaffs->isEmpty()) {
            $this->applyExcelNumberFormat($sheet, 'D' . ($projectStartRow + 1) . ':D' . $detailEndRow, '0.0"%"');
            $this->applyExcelNumberFormat($sheet, 'E' . ($projectStartRow + 1) . ':E' . $detailEndRow, '0.00%');
            $this->applyExcelNumberFormat($sheet, 'F' . ($projectStartRow + 1) . ':F' . $detailEndRow, '#,##0"円"');
        }

        if ($projectTechStaffs->isEmpty()) {
            $sheet->setCellValue("A{$detailRow}", '選択した案件の技術担当者または作業実績がありません。');
            $sheet->mergeCells("A{$detailRow}:G{$detailRow}");
            $sheet->getStyle("A{$detailRow}:G{$detailRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $sheet->getStyle('A' . ($projectStartRow + 1) . ':A' . $detailEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('B' . ($projectStartRow + 1) . ':D' . $detailEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . ($projectStartRow + 1) . ':G' . $detailEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->getStyle('A5:G' . $detailEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getColumnDimension('F')->setWidth(10);
        $sheet->getColumnDimension('G')->setWidth(10);
        $sheet->getColumnDimension('H')->setWidth(10);

        $this->configureExcelPrintLayout($sheet, 'H', max($detailEndRow, $summaryStartRow + 1));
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

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function resolveAllowanceSkillRule($allowanceSkills, ?float $projectAmount, ?float $achievementRate): object
    {
        if ($projectAmount === null || $achievementRate === null) {
            return (object) [
                'kubun' => '-',
                'payment' => 0,
            ];
        }

        if ($achievementRate > 100) {
            return (object) [
                'kubun' => '-',
                'payment' => 0,
            ];
        }

        $matchedRule = $allowanceSkills
            ->reject(fn ($rule) => (int) $rule->id === 5)
            ->sortByDesc(fn ($rule) => (float) ($rule->amount_min ?? -PHP_FLOAT_MAX))
            ->first(function ($rule) use ($projectAmount, $achievementRate) {

                $minAmount = is_null($rule->amount_min) ? null : (float) $rule->amount_min * 10000;
                $maxAmount = is_null($rule->amount_max) ? null : (float) $rule->amount_max * 10000;

                return
                    (is_null($minAmount) || $projectAmount >= $minAmount) &&
                    (is_null($maxAmount) || $projectAmount < $maxAmount) &&
                    (
                        is_null($rule->achievement_rate)
                        || $achievementRate <= (float) $rule->achievement_rate // ★ここ変更
                    );
            });

        if (!$matchedRule) {
            return (object) [
                'kubun' => '-',
                'payment' => 0,
            ];
        }

        $matchedRule->payment = (int) ($matchedRule->payment ?? 0);

        return $matchedRule;
    }

    private function injectSkillStatsToProjects($projects, $allowanceSkills, Carbon $periodStart, Carbon $periodEnd): void
    {
        if ($projects->isEmpty()) {
            return;
        }

        $projectIds = $projects->pluck('id')->toArray();

        $allProjectTechStaffs = DB::table('project_staffs')
            ->join('users', 'project_staffs.user_id', '=', 'users.id')
            ->whereIn('project_id', $projectIds)
            ->where('role', 1)
            ->where('users.department_id', 2)
            ->whereNull('project_staffs.deleted_at')
            ->select('project_id', 'user_id', 'target_work_time')
            ->select(
                'project_id',
                'user_id',
                'target_work_time',
                'users.trial_period',
                DB::raw("CONCAT(users.last_name, ' ', users.first_name) as user_name")
            )
            ->get()
            ->groupBy('project_id');

        $allProjectWorkUsers = DB::table('daily_works')
            ->join('dailies', 'daily_works.daily_id', '=', 'dailies.id')
            ->join('users', 'dailies.user_id', '=', 'users.id')
            ->whereIn('daily_works.project_id', $projectIds)
            ->where('users.department_id', 2)
            ->whereNull('daily_works.deleted_at')
            ->whereNull('dailies.deleted_at')
            ->select(
                'daily_works.project_id',
                'dailies.user_id',
                'users.trial_period',
                DB::raw('SUM(daily_works.work_total) as actual_minutes')
            )
            ->groupBy('daily_works.project_id', 'dailies.user_id', 'users.trial_period')
            ->get()
            ->groupBy('project_id');

        foreach ($projects as $project) {

            $techStaffs = $allProjectTechStaffs->get($project->id, collect())->keyBy('user_id');
            $workUsers  = $allProjectWorkUsers->get($project->id, collect())->keyBy('user_id');

            // 技術者名を ユーザー1/ユーザー2/ユーザー3 形式で追加
            $project->tech_staff_names = $techStaffs->isNotEmpty()
                ? $techStaffs->pluck('user_name')->filter()->implode('/')
                : '-';

            // 実績だけある人も補完
            $missingWorkUsers = $workUsers->reject(function ($workUser, $userId) use ($techStaffs) {
                return $techStaffs->has($userId);
            })->map(function ($workUser) {
                return (object) [
                    'user_id' => $workUser->user_id,
                    'target_work_time' => 0,
                    'trial_period' => $workUser->trial_period ?? 0,
                ];
            });

            $combinedStaffs = $techStaffs->values()->concat($missingWorkUsers);
            $eligibleStaffs = $combinedStaffs
                ->reject(fn ($staff) => (bool) ($staff->trial_period ?? false))
                ->values();
            $project->has_trial_period_staff = $combinedStaffs->contains(fn ($staff) => (bool) ($staff->trial_period ?? false));
            $project->has_allowance_eligible_staff = $eligibleStaffs->isNotEmpty();

            if ($combinedStaffs->isEmpty()) {
                $project->avg_achievement_rate = 0;
                $project->kubun = '-';
                $project->payment = null;
                continue;
            }

            if ($eligibleStaffs->isEmpty()) {
                $project->avg_achievement_rate = 0;
                $project->kubun = '-';
                $project->payment = null;
                continue;
            }

            $achievementRates = [];

            foreach ($eligibleStaffs as $staff) {

                $actualMinutes = (int) ($workUsers->get($staff->user_id)?->actual_minutes ?? 0);
                $plannedMinutes = (int) ($staff->target_work_time ?? 0);

                $achievementRates[] = $plannedMinutes > 0
                    ? round(($actualMinutes / $plannedMinutes) * 100, 1)
                    : 0;
            }

            /**
             * 🔥 修正ポイント
             * 予定 ÷ 実績 → 実績 ÷ 予定
             * 分母は planned にする
             */
            $avgRate = !empty($achievementRates)
                ? round(array_sum($achievementRates) / count($achievementRates), 1)
                : 0;

            $projectAmount = (float) ($project->estimate_money ?? 0);

            $matchedRule = $this->resolveAllowanceSkillRule(
                $allowanceSkills,
                $projectAmount,
                $avgRate
            );

            $project->avg_achievement_rate = $avgRate;
            $project->kubun = $matchedRule->kubun ?? '-';
            $project->payment = $matchedRule->payment ?? 0;
        }
    }
}
