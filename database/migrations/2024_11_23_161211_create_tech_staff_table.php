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
        Schema::create('tech_staffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->comment('受注案件id')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('user_id')->comment('担当ユーザーid')->constrained()->onUpdate('cascade');
            $table->tinyInteger('ratio')->comment('作業割合')->nullable();
            $table->integer('money')->comment('割り当て金額')->nullable();
            $table->integer('target_work_time')->comment('目標作業時間')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('worry_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('ユーザーid')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('project_id')->comment('受注案件id')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->string('note', 300)->comment('備考')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tech_staffs');
        Schema::dropIfExists('worry_projects');
    }
};
