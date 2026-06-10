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
        Schema::table('users', function (Blueprint $table) {
            // working_system の後ろに追加
            $table->integer('estimate_target_count')->default(0)->comment('見積目標枚数')->after('working_system');
            $table->integer('estimate_target_amount')->default(0)->comment('見積目標金額')->after('estimate_target_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'estimate_target_count',
                'estimate_target_amount',
            ]);
        });
    }
};
