<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daily_works', function (Blueprint $table) {
            $table->dropForeign('daily_works_daily_work_content_id_foreign');
            $table->dropColumn('daily_work_content_id');
            $table->foreignId('daily_work_content_id')->nullable()->comment('業務内容id')->after('work_class')->constrained()->onUpdate('cascade');
            $table->datetime('start_at')->nullable()->comment('業務開始時間')->change();
            $table->datetime('end_at')->nullable()->comment('業務終了時間')->change();
            $table->integer('work_total')->nullable()->comment('業務時間(分)')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_works', function (Blueprint $table) {
            $table->dropForeign('daily_works_daily_work_content_id_foreign');
            $table->dropColumn('daily_work_content_id');
            $table->foreignId('daily_work_content_id')->comment('業務内容id')->after('work_class')->constrained()->onUpdate('cascade');
            $table->datetime('start_at')->comment('業務開始時間')->change();
            $table->datetime('end_at')->comment('業務終了時間')->change();
            $table->integer('work_total')->comment('業務時間(分)')->change();
        });
    }
};
