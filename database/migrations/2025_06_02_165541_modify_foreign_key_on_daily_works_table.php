<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


class ModifyForeignKeyOnDailyWorksTable extends Migration
{
    public function up(): void
    {
        Schema::table('daily_works', function (Blueprint $table) {
            // 既存の外部キーを削除
            $table->dropForeign(['daily_id']);

            // 新しい外部キー制約を追加（ON DELETE CASCADE）
            $table->foreign('daily_id')
                ->references('id')->on('dailies')
                ->onDelete('cascade')
                ->onUpdate('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('daily_works', function (Blueprint $table) {
            // 新しい外部キーを削除
            $table->dropForeign(['daily_id']);

            // 元の外部キーを再作成（ON DELETE RESTRICT）
            $table->foreign('daily_id')
                ->references('id')->on('dailies')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });
    }
}