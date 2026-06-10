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
        Schema::table('worry_projects', function (Blueprint $table) {
            $table->tinyInteger('is_active')->default(1)->comment('0:無効/1:有効');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worry_projects', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
