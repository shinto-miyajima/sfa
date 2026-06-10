<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * マルチテナント化（案C: 単一DB + tenant_id 行レベル分離）
 *
 * 業務テーブルへ tenant_id を追加し、既存データを初期テナント（T1006 / id=9）へ割り当てる。
 * - notifications（Laravel多態）・各pivot・共通マスタ（auth_types/leave_types）・インフラ系は対象外。
 * - email はテナント横断でグローバル一意のため users_email_unique は変更しない。
 */
return new class extends Migration
{
    /** 既存データの初期テナント（hub.tenants T1006） */
    private const INITIAL_TENANT_ID = 9;

    /** tenant_id を付与する業務テーブル */
    private array $tables = [
        'allowance_monthly_sales',
        'allowance_phones',
        'allowance_sales',
        'allowance_skills',
        'categories',
        'comments',
        'dailies',
        'daily_work_contents',
        'daily_works',
        'departments',
        'holidays',
        'leave_infos',
        'leave_logs',
        'leave_requests',
        'monthly_work_infos',
        'overtime_logs',
        'overtime_requests',
        'positions',
        'project_delivery_logs',
        'project_running_billings',
        'project_target',
        'projects',
        'regular_daily_works',
        'schedules',
        'system_settings',
        'timecard_logs',
        'timecards',
        'timestamps',
        'users',
        'workplaces',
    ];

    /**
     * テナント単位で一意にすべき制約（グローバル一意 → (tenant_id, ...) 複合へ）。
     * [テーブル => [既存インデックス名, [複合カラム...]]]
     */
    private array $uniqueRebuilds = [
        'projects'        => ['projects_estimate_no_unique', ['tenant_id', 'estimate_no']],
        'system_settings' => ['system_settings_setting_key_unique', ['tenant_id', 'setting_key']],
        'timestamps'      => ['timestamps_caocam_name_date_unique', ['tenant_id', 'caocam_name', 'date']],
    ];

    public function up(): void
    {
        // 1. tenant_id 列を追加（まず nullable）
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('tenant_id')->nullable()->after('id')->comment('所属テナントID');
                    $t->index('tenant_id');
                });
            }
        }

        // 2. 既存データを初期テナントへ割り当て
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => self::INITIAL_TENANT_ID]);
            }
        }

        // 3. NOT NULL 化
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `tenant_id` BIGINT UNSIGNED NOT NULL COMMENT '所属テナントID'");
            }
        }

        // 4. ユニーク制約をテナント単位へ作り直す
        foreach ($this->uniqueRebuilds as $table => [$oldIndex, $columns]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($oldIndex, $columns) {
                $t->dropUnique($oldIndex);
                $t->unique($columns);
            });
        }
    }

    public function down(): void
    {
        // ユニーク制約を元へ戻す
        foreach ($this->uniqueRebuilds as $table => [$oldIndex, $columns]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $original = array_values(array_diff($columns, ['tenant_id']));
            Schema::table($table, function (Blueprint $t) use ($columns, $original, $oldIndex) {
                $t->dropUnique($columns);
                $t->unique($original, $oldIndex);
            });
        }

        // tenant_id 列を削除
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropIndex(['tenant_id']);
                    $t->dropColumn('tenant_id');
                });
            }
        }
    }
};
