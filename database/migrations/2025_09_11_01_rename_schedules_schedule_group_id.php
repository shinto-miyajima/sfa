<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->renameColumn('schedule_group_id', 'schedule_group');
        });
        DB::statement("ALTER TABLE schedules MODIFY COLUMN schedule_group BIGINT(20) COMMENT '0:共有予定'");
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->renameColumn('schedule_group', 'schedule_group_id');
        });
        DB::statement("ALTER TABLE schedules MODIFY schedule_group_id COMMENT ''");
    }
};
