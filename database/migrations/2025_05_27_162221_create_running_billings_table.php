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
        Schema::create('running_billings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id'); // 紐付ける案件ID
            $table->decimal('amount', 10, 2); // ランニング金額
            $table->date('billing_month'); // 請求月
            $table->timestamps(); // created_at と updated_at
            $table->softDeletes(); // deleted_at

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('running_billings');
    }
};
