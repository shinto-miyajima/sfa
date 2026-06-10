<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            $table->integer('old_assignee')->nullable()->after('project_id');
            $table->integer('new_assignee')->nullable()->after('old_assignee');
        });
    }

    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            $table->dropColumn('old_assignee');
            $table->dropColumn('new_assignee');
        });
    }
};
