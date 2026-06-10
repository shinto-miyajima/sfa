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
        Schema::create('allowance_sales', function (Blueprint $table) {
            $table->id();

            $table->string('kubun', 50)->comment('区分');

            $table->integer('amount')->nullable()->comment('成約金額 円単位');

            $table->integer('profit_rate')->nullable()->comment('利益率');

            $table->integer('payment')->nullable()->comment('支給額 円単位');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allowance_sales');
    }
};
