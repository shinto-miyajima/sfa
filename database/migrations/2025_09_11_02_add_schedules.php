<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE schedules MODIFY COLUMN place TINYINT(4) COMMENT '0:指定なし/1:事務所/2:会議室'");

        Schema::table('schedules', function (Blueprint $table) {
            $table->string('color_type', 20)->nullable()->comment('表示色コード')->change();
            $table->string('repeat_weeks', 100)->nullable()->comment('繰り返し週設定')->after('repeat_type');
        });
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE schedules MODIFY COLUMN place TINYINT(4) COMMENT ''");

        Schema::table('schedules', function (Blueprint $table) {
            $table->integer('color_type')->nullable()->comment('')->change();
            $table->dropColumn('repeat_weeks');
        });
    }
};