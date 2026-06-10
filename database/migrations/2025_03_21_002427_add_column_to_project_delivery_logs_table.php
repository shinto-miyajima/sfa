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
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            //
            $table->string('old_project_name',300)->nullable()->after('new_scheduled_delivery');
            $table->string('new_project_name',300)->nullable()->after('old_project_name');
            $table->integer('old_estimate_money')->nullable()->after('new_project_name');
            $table->integer('new_estimate_money')->nullable()->after('old_estimate_money');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            //
            $table->dropColumn(['old_project_name','new_project_name','old_estimate_money','new_estimate_money']);
        });
    }
};
