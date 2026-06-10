<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_skills', function (Blueprint $table) {

            // カラム名変更 + コメント変更
            $table->renameColumn('Achievement_rate_min', 'amount_min');
            $table->renameColumn('Achievement_rate_max', 'amount_max');
        });

        Schema::table('allowance_skills', function (Blueprint $table) {

            // コメント追加・変更
            $table->integer('amount_min')->nullable()->comment('受注金額（下限）')->change();
            $table->integer('amount_max')->nullable()->comment('受注金額（上限）')->change();

            // 達成率追加
            $table  ->integer('achievement_rate')
                    ->nullable()
                    ->comment('達成率')
                    ->after('amount_max');

            // assessment の桁数変更
            $table->string('assessment', 50)->comment('評価')->change();
        });
    }

    public function down(): void
    {
        Schema::table('allowance_skills', function (Blueprint $table) {

            // assessment 戻す
            $table->string('assessment', 20)->change();

            // achievement_rate 削除
            $table->dropColumn('achievement_rate');

            // コメント戻す（必要なら）
            $table->integer('amount_min')->nullable()->comment(null)->change();
            $table->integer('amount_max')->nullable()->comment(null)->change();
        });

        Schema::table('allowance_skills', function (Blueprint $table) {

            // カラム名戻す
            $table->renameColumn('amount_min', 'Achievement_rate_min');
            $table->renameColumn('amount_max', 'Achievement_rate_max');
        });
    }
};
