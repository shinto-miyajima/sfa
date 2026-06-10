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
        Schema::table('monthly_work_infos', function (Blueprint $table) {
            $table->integer('core_time')->after('working_time')->comment('コアタイム合計(分)');
            $table->integer('flex_time')->after('core_time')->comment('フレキシブルタイム合計(分)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monthly_work_infos', function (Blueprint $table) {
            $table->dropColumn('core_time');
            $table->dropColumn('flex_time');
        });
    }
};
