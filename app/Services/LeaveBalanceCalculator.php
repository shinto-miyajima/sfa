<?php

namespace App\Services;

use App\Models\LeaveInfo;
use App\Models\LeaveRequest;
use App\Models\SystemSetting;
use Carbon\Carbon;

class LeaveBalanceCalculator
{
    public static function addedLeavesForBaseDate(Carbon $hireDate, Carbon $baseDate): int
    {
        $yearsWorked = $hireDate->floatDiffInYears($baseDate);

        if (
            $hireDate->lt(Carbon::parse('2019-11-04')) &&
            ($hireDate->month >= 7 && $hireDate->month <= 12)
        ) {
            $yearsWorked += 1;
        }

        return match (true) {
            $yearsWorked < 0.42 => 0,
            $yearsWorked < 1 => 10,
            $yearsWorked < 2 => 11,
            $yearsWorked < 3 => 12,
            $yearsWorked < 4 => 14,
            $yearsWorked < 5 => 16,
            $yearsWorked < 6 => 18,
            default => 20,
        };
    }

    public static function carriedLeavesForBaseDate(
        int $userId,
        Carbon $baseDate,
        Carbon $hireDate,
        float $workingHourInHours,
        ?array $states = null
    ): int {
        $targetBaseDate = $baseDate->copy()->startOfDay();
        $anchorInfo = LeaveInfo::where('user_id', $userId)
            ->whereDate('base_date', '<=', $targetBaseDate->format('Y-m-d'))
            ->whereMonth('base_date', $targetBaseDate->month)
            ->whereDay('base_date', $targetBaseDate->day)
            ->orderBy('base_date')
            ->first();

        if (!$anchorInfo) {
            return 0;
        }

        $cursorBaseDate = Carbon::parse($anchorInfo->base_date)->startOfDay();
        $carryIn = (int) ($anchorInfo->carried_leaves ?? 0);

        while ($cursorBaseDate->lt($targetBaseDate)) {
            $yearInfo = LeaveInfo::where('user_id', $userId)
                ->whereDate('base_date', $cursorBaseDate->format('Y-m-d'))
                ->first();
            $addedLeaves = (int) ($yearInfo->added_leaves ?? self::addedLeavesForBaseDate($hireDate, $cursorBaseDate));
            $usedLeaves = self::paidLeaveDaysUsed(
                $userId,
                $cursorBaseDate,
                $cursorBaseDate->copy()->addYear()->subDay()->endOfDay(),
                $workingHourInHours,
                $states
            );

            $carryIn = SystemSetting::carriedLeavesAfterConsumption($addedLeaves, $usedLeaves, $carryIn, null, 20);
            $cursorBaseDate->addYear();
        }

        return $carryIn;
    }

    public static function totalLeavesForBaseDate(
        int $userId,
        Carbon $baseDate,
        Carbon $hireDate,
        float $workingHourInHours,
        ?array $states = null
    ): array {
        $leaveInfo = LeaveInfo::where('user_id', $userId)
            ->whereDate('base_date', $baseDate->format('Y-m-d'))
            ->first();
        $addedLeaves = (int) ($leaveInfo->added_leaves ?? self::addedLeavesForBaseDate($hireDate, $baseDate));
        $carriedLeaves = self::carriedLeavesForBaseDate($userId, $baseDate, $hireDate, $workingHourInHours, $states);

        return [
            'added_leaves' => $addedLeaves,
            'carried_leaves' => $carriedLeaves,
            'total_leaves' => $addedLeaves + $carriedLeaves,
        ];
    }

    public static function paidLeaveDaysUsed(
        int $userId,
        Carbon $startDate,
        Carbon $endDate,
        float $workingHourInHours,
        ?array $states = null
    ): int {
        $workingHourInHours = max(1, $workingHourInHours);
        $leaveRequests = LeaveRequest::where('user_id', $userId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('leave_start_at', [$startDate, $endDate])
                    ->orWhereBetween('leave_end_at', [$startDate, $endDate])
                    ->orWhere(function ($query) use ($startDate, $endDate) {
                        $query->where('leave_start_at', '<', $startDate)
                            ->where('leave_end_at', '>', $endDate);
                    });
            })
            ->whereHas('leave_type', function ($query) {
                $query->where('is_paid', 1);
            })
            ->whereNull('deleted_at')
            ->with('leave_type')
            ->when($states !== null, function ($query) use ($states) {
                $query->whereIn('state', $states);
            })
            ->get();

        $usedDayDates = collect();
        $usedHours = 0;

        foreach ($leaveRequests as $leave) {
            $leaveStart = Carbon::parse($leave->leave_start_at);
            $leaveEnd = Carbon::parse($leave->leave_end_at);
            $overlapStart = $leaveStart->greaterThan($startDate) ? $leaveStart->copy() : $startDate->copy();
            $overlapEnd = $leaveEnd->lessThan($endDate) ? $leaveEnd->copy() : $endDate->copy();

            if ($overlapStart->gt($overlapEnd)) {
                continue;
            }

            if ($leave->leave_type->is_day) {
                for ($date = $overlapStart->copy()->startOfDay(); $date->lte($overlapEnd); $date->addDay()) {
                    $usedDayDates->push($date->toDateString());
                }

                continue;
            }

            $hours = floor($overlapStart->diffInMinutes($overlapEnd) / 60);
            $noonStart = Carbon::parse($overlapStart->format('Y-m-d') . ' 12:00:00');
            $noonEnd = Carbon::parse($overlapStart->format('Y-m-d') . ' 13:00:00');

            if ($overlapStart->lessThan($noonEnd) && $overlapEnd->greaterThan($noonStart)) {
                $hours = max(0, $hours - 1);
            }

            $usedHours += $hours;
        }

        return $usedDayDates->unique()->count() + (int) ceil($usedHours / $workingHourInHours);
    }
}
