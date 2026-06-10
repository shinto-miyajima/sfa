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
        Schema::create('regular_daily_works', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('work_class')->comment('0:受注案件/1:社内業務/2:顧客業務');
            $table->foreignId('daily_work_content_id')->comment('業務内容id')->constrained()->onUpdate('cascade');
            $table->string('work_detail')->nullable()->comment('業務詳細');
            $table->time('start_at')->comment('業務開始時間');
            $table->time('end_at')->comment('業務終了時間');
            $table->integer('work_total')->comment('業務時間(分)');
            $table->set('day_of_week', ['1', '2', '3', '4', '5', '6', '7'])->comment('業務曜日設定');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('regular_daily_work_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regular_daily_work_id')->comment('定期業務id');
            $table->foreignId('user_id')->comment('ユーザーid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regular_daily_works');
        Schema::dropIfExists('regular_daily_work_user');
    }
};
