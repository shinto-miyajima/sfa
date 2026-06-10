<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->integer('uploaded_by')->nullable()->default(null)->comment('CSV最終アップロード担当者')->after('created_user_id');
            $table->timestamp('uploaded_at')->nullable()->default(null)->comment('CSV最終アップロード時間')->after('uploaded_by');
        });

    }

    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            $table->dropColumn(['uploaded_by', 'uploaded_at']);
        });
    }
};
