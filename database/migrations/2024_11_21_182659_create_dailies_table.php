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
        Schema::create('dailies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('日報送信者id')->constrained()->onUpdate('cascade');
            $table->foreignId('timecard_id')->comment('タイムカードid')->constrained()->onUpdate('cascade');
            $table->tinyInteger('state')->comment('0:下書き/1:提出済み（承認待ち）/2:承認済み/3:修正（承認待ち）');
            $table->integer('outside_worktime')->nullable()->comment('外出業務時間(分)');
            $table->integer('inside_worktime')->nullable()->comment('内勤業務時間(分)');
            $table->integer('project_worktime')->nullable()->comment('受注案件作業時間(分)');
            $table->integer('customer_worktime')->nullable()->comment('顧客業務作業時間(分)');
            $table->integer('internal_worktime')->nullable()->comment('社内業務作業時間(分)');
            $table->string('nextday_schedule', 500)->comment('翌営業日予定内容');
            $table->json('deadline_list')->comment('納期一覧');
            $table->json('worry_project')->comment('懸念案件');
            $table->json('leave_shcedule')->comment('休暇取得予定');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dailies');
    }
};
