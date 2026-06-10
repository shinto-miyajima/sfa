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
        Schema::create('leave_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('ユーザーid')->constrained()->onUpdate('cascade');
            $table->date('base_date')->nullable()->comment('基準日');
            $table->tinyInteger('carried_leaves')->nullable()->comment('前年繰越日数');
            $table->tinyInteger('added_leaves')->nullable()->comment('休暇付与日数');
            $table->tinyInteger('total_leaves')->nullable()->comment('合計休暇日数');
            $table->tinyInteger('daily_leaves_taken')->nullable()->comment('一日有休消化数');
            $table->tinyInteger('hourly_leaves_taken')->nullable()->comment('時間有休消化数');
            $table->tinyInteger('total_token')->nullable()->comment('消化日数');
            $table->timestamps();
        });

        Schema::create('monthly_work_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('ユーザーid')->constrained()->onUpdate('cascade');
            $table->date('work_month')->comment('勤務月');
            $table->tinyInteger('work_days')->comment('勤務日数');
            $table->integer('working_time')->comment('勤務時間(分)');
            $table->integer('overtime')->nullable()->comment('残業時間(分)');
            $table->integer('night_work')->nullable()->comment('深夜出勤(分)');
            $table->integer('night_overtime')->nullable()->comment('深夜残業(分)');
            $table->integer('holiday_work')->nullable()->comment('休日出勤(分)');
            $table->integer('holiday_overtime')->nullable()->comment('休日残業(分)');
            $table->integer('statutory_holidays_work')->nullable()->comment('法定休日出勤(分)');
            $table->integer('statutory_holidays_overtime')->nullable()->comment('法定休日残業(分)');
            $table->tinyInteger('last_month_remaining_leave_days')->nullable()->comment('前月残有休日数');
            $table->tinyInteger('last_month_remaining_leave_hours')->nullable()->comment('前月残有休時間');
            $table->tinyInteger('daily_leaves_taken')->nullable()->comment('有休消化日数');
            $table->tinyInteger('hourly_leaves_taken')->nullable()->comment('有休消化時間');
            $table->tinyInteger('remaining_leave_days')->nullable()->comment('有休残日数');
            $table->tinyInteger('remaining_leave_hours')->nullable()->comment('有休残時間');
            $table->tinyInteger('table_output')->default(0)->comment('実績表出力状況 0:未出力/1:出力済み');
            $table->datetime('closing_date')->nullable()->comment('勤怠確定（締め）日');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_infos');
        Schema::dropIfExists('month_work_infos');
    }
};
