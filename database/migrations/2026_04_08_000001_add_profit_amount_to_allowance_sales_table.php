<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_sales', function (Blueprint $table) {
            $table->integer('profit_amount')->nullable()->after('amount')->comment('利益金額 円単位');
        });
    }

    public function down(): void
    {
        Schema::table('allowance_sales', function (Blueprint $table) {
            $table->dropColumn('profit_amount');
        });
    }
};