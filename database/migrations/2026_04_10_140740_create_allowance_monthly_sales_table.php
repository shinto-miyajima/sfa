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
        Schema::create('allowance_monthly_sales', function (Blueprint $table) {
            $table->id();
            $table->string('kubun', 50)->comment('区分');
            $table->integer('amount_min')->nullable()->comment('月次売上実績金額（下限）');
            $table->integer('amount_max')->nullable()->comment('月次売上実績金額（上限）');
            $table->integer('achievement_rate')->nullable()->comment('達成率');
            $table->integer('payment')->comment('支給額 円単位');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allowance_monthly_sales');
    }
};
