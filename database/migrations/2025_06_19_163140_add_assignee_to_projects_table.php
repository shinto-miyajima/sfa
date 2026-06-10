<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1) カラムを追加
        Schema::table('projects', function (Blueprint $table) {
            $table->integer('assignee')
                ->nullable()
                ->after('accept')
                ->comment('担当者id');
        });

        // 2) 追加直後に既存レコードを更新
        DB::statement("
            UPDATE projects
            JOIN project_staffs
            ON project_staffs.project_id = projects.id
            SET projects.assignee = project_staffs.user_id
            WHERE project_staffs.role = 0
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('assignee');
        });
    }
};
