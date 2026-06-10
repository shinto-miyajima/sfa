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
        Schema::table('timecards', function (Blueprint $table) {
            $table->renameColumn('leave_start_at', 'leave1_start_at');
            $table->renameColumn('leave_end_at', 'leave1_end_at');
            $table->integer('leave1_time')->nullable()->comment('休暇1時間(分)')->after('leave1_end_at');
            $table->tinyInteger('leave1_paid')->nullable()->comment('0:無給(外出)/1:有給(時間有休)')->after('leave1_time');
            $table->datetime('leave2_start_at')->nullable()->comment('休暇2開始時間')->after('leave1_paid');
            $table->datetime('leave2_end_at')->nullable()->comment('休暇2終了時間')->after('leave2_start_at');
            $table->integer('leave2_time')->nullable()->comment('休暇2時間(分)')->after('leave2_end_at');
            $table->tinyInteger('leave2_paid')->nullable()->comment('0:無給(外出)/1:有給(時間有休)')->after('leave2_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timecards', function (Blueprint $table) {
            $table->renameColumn('leave1_start_at', 'leave_start_at');
            $table->renameColumn('leave1_end_at', 'leave_end_at');
            $table->dropColumn('leave1_time');
            $table->dropColumn('leave1_paid');
            $table->dropColumn('leave2_start_at');
            $table->dropColumn('leave2_end_at');
            $table->dropColumn('leave2_time');
            $table->dropColumn('leave2_paid');
        });
    }
};
