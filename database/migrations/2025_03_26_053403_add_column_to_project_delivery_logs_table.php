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
            $table->integer('old_accept')->nullable()->after('new_sales_staff');
            $table->integer('new_accept')->nullable()->after('old_accept');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            //
            $table->dropColumn(['old_accept','new_accept']);
        });
    }
};
