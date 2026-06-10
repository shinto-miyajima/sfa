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
        Schema::create('timecards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('ユーザーid')->constrained()->onUpdate('cascade');
            $table->date('work_date')->comment('勤務日');
            $table->datetime('start_at')->nullable()->comment('出勤時間');
            $table->datetime('end_at')->nullable()->comment('退勤時間');
            $table->integer('working_time')->nullable()->comment('勤務時間(分)');
            $table->datetime('rest_start_at')->nullable()->comment('休憩開始時間');
            $table->datetime('rest_end_at')->nullable()->comment('休憩終了時間');
            $table->integer('rest_time')->nullable()->comment('休憩時間(分)');
            $table->datetime('overtime1_start_at')->nullable()->comment('残業1開始時間');
            $table->datetime('overtime1_end_at')->nullable()->comment('残業1終了時間');
            $table->datetime('overtime2_start_at')->nullable()->comment('残業2開始時間');
            $table->datetime('overtime2_end_at')->nullable()->comment('残業2終了時間');
            $table->integer('overtime_total')->nullable()->comment('残業時間(分)');
            $table->datetime('leave_start_at')->nullable()->comment('休暇開始時間');
            $table->datetime('leave_end_at')->nullable()->comment('休暇終了時間');
            $table->integer('core_time')->nullable()->comment('コアタイム(分)');
            $table->integer('flex_time')->nullable()->comment('フレキシブルタイム(分)');
            $table->integer('night_work')->nullable()->comment('深夜出勤(分)');
            $table->integer('night_overtime')->nullable()->comment('深夜残業(分)');
            $table->integer('holiday_work')->nullable()->comment('休日出勤(分)');
            $table->integer('holiday_overtime')->nullable()->comment('休日残業(分)');
            $table->integer('statutory_holidays_work')->nullable()->comment('法定休日出勤(分)');
            $table->integer('statutory_holidays_overtime')->nullable()->comment('法定休日残業(分)');
            $table->foreignId('approval_labor_by')->nullable()->comment('承認者（総務）')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('approval_labor_at')->nullable()->comment('承認日時（総務）');
            $table->foreignId('approval_manager_by')->nullable()->comment('承認（上長）')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('approval_manager_at')->nullable()->comment('承認日時（上長）');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timecards');
    }
};
