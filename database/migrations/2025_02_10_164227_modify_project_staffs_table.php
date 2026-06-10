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
        Schema::table('project_staffs', function (Blueprint $table) {
            $table->dropForeign('tech_staffs_user_id_foreign'); // 「project_staffs」テーブルの以前のテーブル名が「tech_staffs」のため
            $table->dropColumn('user_id');
            $table->foreignId('user_id')->nullable()->comment('担当ユーザーid')->after('project_id')->constrained()->onUpdate('cascade')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_staffs', function (Blueprint $table) {
            $table->dropForeign('project_staffs_user_id_foreign');
            $table->dropColumn('user_id');
            $table->foreignId('user_id')->comment('担当ユーザーid')->after('project_id')->constrained()->onUpdate('cascade');
        });
    }
};
