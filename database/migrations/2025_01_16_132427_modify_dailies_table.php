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
        Schema::table('dailies', function (Blueprint $table) {
            $table->renameColumn('leave_shcedule', 'leave_schedule');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dailies', function (Blueprint $table) {
            $table->renameColumn('leave_schedule', 'leave_shcedule');
        });
    }
};
