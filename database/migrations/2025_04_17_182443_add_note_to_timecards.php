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
        Schema::table('timecards', function (Blueprint $table) {
            $table->string('note', 500)->nullable()->comment('備考')->after('approval_manager_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('timecards', function (Blueprint $table) {
            $table->string('note', 500)->nullable()->comment('備考')->after('approval_manager_at');
        });
    }
};
