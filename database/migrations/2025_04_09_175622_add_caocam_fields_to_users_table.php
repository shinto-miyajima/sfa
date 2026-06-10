<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CAOCAM-AIとの連携用
     * usresテーブルにCAOCAM-AIのユーザーIDを追加
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('caocam_id')->nullable()->after('working_hour')->comment('CAOCAM-AIでのユーザーID');
            $table->string('caocam_name', 30)->nullable()->after('caocam_id')->comment('CAOCAM-AIでのユーザー名');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['caocam_id', 'caocam_name']);
        });
    }
};
