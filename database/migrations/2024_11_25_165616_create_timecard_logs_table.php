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
        Schema::create('timecard_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timecard_id')->comment('タイムカードid')->constrained()->onUpdate('cascade');
            $table->foreignId('action_user_id')->nullable()->comment('操作したユーザーid')->references('id')->on('users')->onUpdate('cascade');
            $table->string('action', 50)->comment('操作');
            $table->datetime('from_start_at')->nullable()->comment('修正前出勤時間');
            $table->datetime('from_end_at')->nullable()->comment('修正前退勤時間');
            $table->integer('from_working_time')->nullable()->comment('修正前勤務時間(分)');
            $table->datetime('from_rest_start_at')->nullable()->comment('修正前休憩開始時間');
            $table->datetime('from_rest_end_at')->nullable()->comment('修正前休憩終了時間');
            $table->integer('from_rest_time')->nullable()->comment('修正前休憩時間(分)');
            $table->integer('from_overtime')->nullable()->comment('修正前残業時間(分)');
            $table->integer('from_night_work')->nullable()->comment('修正前深夜時間(分)');
            $table->integer('from_night_overtime')->nullable()->comment('修正前深夜残業時間(分)');
            $table->datetime('to_start_at')->nullable()->comment('修正後出勤時間');
            $table->datetime('to_end_at')->nullable()->comment('修正後退勤時間');
            $table->integer('to_working_time')->nullable()->comment('修正後勤務時間(分)');
            $table->datetime('to_rest_start_at')->nullable()->comment('修正後休憩開始時間');
            $table->datetime('to_rest_end_at')->nullable()->comment('修正後休憩終了時間');
            $table->integer('to_rest_time')->nullable()->comment('修正後休憩時間(分)');
            $table->integer('to_overtime')->nullable()->comment('修正後残業時間(分)');
            $table->integer('to_night_work')->nullable()->comment('修正後深夜時間(分)');
            $table->integer('to_night_overtime')->nullable()->comment('修正後深夜残業時間(分)');
            $table->timestamps();
        });

        Schema::create('overtime_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('overtime_request_id')->comment('残業申請id')->constrained()->onUpdate('cascade');
            $table->foreignId('action_user_id')->nullable()->comment('操作したユーザーid')->references('id')->on('users')->onUpdate('cascade');
            $table->string('action', 50)->comment('操作');
            $table->string('total_hours_before')->nullable()->comment('修正前の合計残業時間(分)');
            $table->tinyInteger('flow_order')->nullable()->comment('承認フロー段階 0:申請中/1:1人目/2:2人目');
            $table->datetime('from_start_at')->nullable()->comment('修正前残業開始時間');
            $table->datetime('from_end_at')->nullable()->comment('修正前残業終了時間');
            $table->string('from_note', 300)->nullable()->comment('修正前理由');
            $table->datetime('to_start_at')->nullable()->comment('修正後残業開始時間');
            $table->datetime('to_end_at')->nullable()->comment('修正後残業終了時間');
            $table->string('to_note', 300)->nullable()->comment('修正後理由');
            $table->timestamps();
        });

        Schema::create('leave_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->comment('休暇申請id')->constrained()->onUpdate('cascade');
            $table->foreignId('action_user_id')->nullable()->comment('操作したユーザーid')->references('id')->on('users')->onUpdate('cascade');
            $table->string('action', 50)->comment('操作');
            $table->tinyInteger('remaining_leave_days')->nullable()->comment('修正前の休暇残日数');
            $table->tinyInteger('remaining_leave_hours')->nullable()->comment('修正前の休暇残時間');
            $table->tinyInteger('flow_order')->nullable()->comment('承認フロー段階 0:申請中/1:1人目/2:2人目');
            $table->foreignId('from_leave_type_id')->nullable()->comment('修正前休暇タイプid')->references('id')->on('leave_types')->onUpdate('cascade');
            $table->datetime('from_start_at')->nullable()->comment('修正前休暇開始時間');
            $table->datetime('from_end_at')->nullable()->comment('修正前休暇終了時間');
            $table->string('from_note', 300)->nullable()->comment('修正前備考');
            $table->foreignId('to_leave_type_id')->nullable()->comment('修正後休暇タイプid')->references('id')->on('leave_types')->onUpdate('cascade');
            $table->datetime('to_start_at')->nullable()->comment('修正後休暇開始時間');
            $table->datetime('to_end_at')->nullable()->comment('修正後休暇終了時間');
            $table->string('to_note', 300)->nullable()->comment('修正後備考');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timecard_logs');
        Schema::dropIfExists('overtime_logs');
        Schema::dropIfExists('leave_logs');
    }
};
