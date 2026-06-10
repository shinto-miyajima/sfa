<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up() {
        Schema::table('users', function (Blueprint $table) {
            $table->time('working_hour')
                ->nullable()
                ->after('position_id')
                ->comment('所定勤務時間');
        });
    }

    public function down() {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('working_hour');
        });
    }
};
