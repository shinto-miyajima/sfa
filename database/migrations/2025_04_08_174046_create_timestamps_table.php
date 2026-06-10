<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CAOCAM-AIとの連携用
     * 勤怠の実際の打刻時間を保存するテーブル
     */
    public function up(): void
    {
        Schema::create('timestamps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('caocam_id')->nullable()->comment('CAOCAM-AIでのユーザーID');
            $table->string('caocam_name')->nullable()->comment('CAOCAM-AIでのユーザー名');
            $table->date('date');               // 対象日
            $table->timestamp('in_time')->nullable()->comment('出勤時間');
            $table->timestamp('out_time')->nullable()->comment('退勤時間');
            $table->timestamps();
               
            $table->unique(['caocam_name', 'date']); // ユニーク制約で重複防止
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timestamps');
    }
};
