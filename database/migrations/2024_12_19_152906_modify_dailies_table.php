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
        Schema::table('dailies', function (Blueprint $table) {
            $table->string('nextday_schedule', 500)->nullable()->comment('翌営業日予定内容')->change();
            $table->json('deadline_list')->nullable()->comment('納期一覧')->change();
            $table->json('worry_project')->nullable()->comment('懸念案件')->change();
            $table->json('leave_shcedule')->nullable()->comment('休暇取得予定')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dailies', function (Blueprint $table) {
            $table->string('nextday_schedule', 500)->comment('翌営業日予定内容')->change();
            $table->json('deadline_list')->comment('納期一覧')->change();
            $table->json('worry_project')->comment('懸念案件')->change();
            $table->json('leave_shcedule')->comment('休暇取得予定')->change();
        });
    }
};
