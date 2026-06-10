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
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('workplace_id');
            $table->foreignId('workplace_id')->comment('勤務先id')->after('alias')->constrained()->onUpdate('cascade')->onDelete('cascade');
        });

        Schema::table('auth_type_user', function (Blueprint $table) {
            $table->dropColumn('auth_type_id');
            $table->dropColumn('user_id');
            $table->foreignId('auth_type_id')->comment('承認権限id')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('user_id')->comment('ユーザーid')->constrained()->onUpdate('cascade')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (BluePrint $table) {
            $table->dropForeign(['workplace_id']);
            $table->dropColumn('workplace_id');
            $table->bigInteger('workplace_id')->comment('勤務先id')->after('alias');
        });

        Schema::table('auth_type_user', function (Blueprint $table) {
            $table->dropForeign(['auth_type_id']);
            $table->dropColumn('auth_type_id');
            $table->bigInteger('auth_type_id')->comment('承認権限id');
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->bigInteger('user_id')->comment('ユーザーid');
        });
    }
};
