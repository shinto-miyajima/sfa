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
            $table->integer('old_own_deadline')->nullable()->after('new_estimate_money');
            $table->integer('new_own_deadline')->nullable()->after('old_own_deadline');
            $table->integer('old_sales_staff')->nullable()->after('new_own_deadline');
            $table->integer('new_sales_staff')->nullable()->after('old_sales_staff');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            //
            $table->dropColumn(['old_own_deadline','new_own_deadline','old_sales_staff','new_sales_staff']);
        });
    }
};
