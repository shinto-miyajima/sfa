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
            $table->tinyInteger('leave1_paid')->nullable()->comment('0:時間有休/1:外出/2:遅刻/3:早退')->after('leave1_time')->change();
            $table->tinyInteger('leave2_paid')->nullable()->comment('0:時間有休/1:外出/2:遅刻/3:早退')->after('leave2_time')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timecards', function (Blueprint $table) {
            $table->tinyInteger('leave1_paid')->nullable()->comment('0:無給(外出)/1:有給(時間有休)')->after('leave1_time')->change();
            $table->tinyInteger('leave2_paid')->nullable()->comment('0:無給(外出)/1:有給(時間有休)')->after('leave2_time')->change();
        });
    }
};
