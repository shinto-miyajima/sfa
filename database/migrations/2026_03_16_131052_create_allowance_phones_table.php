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
        Schema::create('allowance_phones', function (Blueprint $table) {
            $table->id();
            $table->string('kubun', 50)->comment('区分');

            // 見積書作成数 条件
            $table->string('estimate_count_text', 50)->nullable()->comment('見積数 テキスト');
            $table->integer('estimate_count_min')->nullable()->comment('見積数 下限');
            $table->integer('estimate_count_max')->nullable()->comment('見積数 上限');

            // 見積書金額 条件
            $table->string('estimate_amount_text', 50)->nullable()->comment('見積金額 テキスト');
            $table->integer('estimate_amount_min')->nullable()->comment('見積金額 下限');
            $table->integer('estimate_amount_max')->nullable()->comment('見積金額 上限');

            $table->integer('payment')->nullable()->comment('支給額 円単位');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allowance_phones');
    }
};