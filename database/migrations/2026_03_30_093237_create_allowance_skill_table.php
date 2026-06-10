<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_skills', function (Blueprint $table) {
            $table->id();

            $table->string('kubun', 50)->comment('区分 ');

            // 達成率（％）
            $table->integer('Achievement_rate_min')->nullable()->comment('達成率 下限');
            $table->integer('Achievement_rate_max')->nullable()->comment('達成率 上限');

            // 評価
            $table->string('assessment', 20)->nullable()->comment('評価');

            // 支給額
            $table->integer('payment')->nullable()->comment('支給額 円単位');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_skills');
    }
};
