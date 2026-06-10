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
        Schema::create('schedules', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('schedule_group_id')->nullable()->comment('スケジュールグループid');
            $table->unsignedBigInteger('registrant')->comment('登録者');
            $table->string('schedule_title', 100)->comment('題名');
            $table->text('schedule_content')->nullable()->comment('内容');
            $table->date('schedule_start_date')->nullable()->comment('開始日');
            $table->time('schedule_start_time')->nullable()->comment('開始時間');
            $table->date('schedule_end_date')->nullable()->comment('終了日');
            $table->time('schedule_end_time')->nullable()->comment('終了時間');
            $table->tinyInteger('repeat_type')->default(0)->comment('0:なし/1:毎日/2:毎週/3:毎月/4:毎年');
            $table->date('repeat_start_date')->nullable()->comment('繰り返し開始日');
            $table->time('repeat_start_time')->nullable()->comment('繰り返し開始時間');
            $table->date('repeat_end_date')->nullable()->comment('繰り返し終了日');
            $table->time('repeat_end_time')->nullable()->comment('繰り返し終了時間');
            $table->tinyInteger('place')->nullable()->comment('0:会議室/1:事務所');
            $table->unsignedBigInteger('view_restriction')->default(0)->comment('0:制限なし/user_id:制限あり');
            $table->tinyInteger('color_type')->default(0)->comment('0:緑/1:赤/2:青/3:紫/4:茶');
            $table->timestamps();
            $table->softDeletes()->comment('削除日');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
