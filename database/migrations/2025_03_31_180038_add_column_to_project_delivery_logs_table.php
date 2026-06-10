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
            $table->integer('old_is_worry')->nullable()->after('new_accept');
            $table->integer('new_is_worry')->nullable()->after('old_is_worry');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_delivery_logs', function (Blueprint $table) {
            //
            $table->dropColumn(['old_is_worry','new_is_worry']);
        });
    }
};
