<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    use BelongsToTenant;

    public const LEAVE_CONSUMPTION_ORDER = 'leave_consumption_order';
    public const LEAVE_INFO_EDIT_ENABLED = 'leave_info_edit_enabled';
    public const ORDER_ADDED_FIRST = 'added_first';
    public const ORDER_CARRIED_FIRST = 'carried_first';
    public const ENABLED = '1';
    public const DISABLED = '0';

    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    public static function getValue(string $key, string $default = ''): string
    {
        if (!Schema::hasTable('system_settings')) {
            return $default;
        }

        return (string) (static::where('setting_key', $key)->value('setting_value') ?? $default);
    }

    public static function leaveConsumptionOrder(): string
    {
        // Default to the current behavior: consume carried leave first.
        return static::getValue(self::LEAVE_CONSUMPTION_ORDER, self::ORDER_CARRIED_FIRST);
    }

    public static function useCarriedLeaveFirst(): bool
    {
        return static::leaveConsumptionOrder() === self::ORDER_CARRIED_FIRST;
    }

    public static function leaveInfoEditEnabled(): bool
    {
        return static::getValue(self::LEAVE_INFO_EDIT_ENABLED, self::ENABLED) === self::ENABLED;
    }

    public static function carriedLeavesAfterConsumption(
        int|float|null $addedLeaves,
        int|float|null $usedLeaves,
        int|float|null $carriedLeaves = 0,
        ?string $order = null,
        ?int $maxCarry = null
    ): int {
        $addedLeaves = (int) ($addedLeaves ?? 0);
        $usedLeaves = (int) ($usedLeaves ?? 0);
        $carriedLeaves = (int) ($carriedLeaves ?? 0);
        $order = $order ?? static::leaveConsumptionOrder();

        if ($order === self::ORDER_CARRIED_FIRST) {
            // Carry-over is consumed first, so the leftover grant days roll forward.
            $usedFromAddedLeaves = max(0, $usedLeaves - $carriedLeaves);
            $remaining = max(0, $addedLeaves - $usedFromAddedLeaves);
        } else {
            // Grant days are consumed first, so only unused grant days roll forward.
            $remaining = max(0, $addedLeaves - $usedLeaves);
        }

        return $maxCarry === null ? $remaining : min($remaining, $maxCarry);
    }
}
