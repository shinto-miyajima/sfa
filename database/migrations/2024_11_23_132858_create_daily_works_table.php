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
        Schema::create('work_types', function (Blueprint $table) {
            $table->id();
            $table->string('work_type', 50)->comment('業務内容');
            $table->tinyInteger('is_outside')->default(0)->comment('0:内勤/1:外勤');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('daily_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_id')->comment('日報id')->constrained();
            $table->tinyInteger('work_class')->comment('0:受注案件/1:社内業務/2:顧客業務');
            $table->foreignId('work_type_id')->comment('業務内容id')->constrained();
            $table->foreignId('project_id')->nullable()->comment('受注案件id')->constrained();
            $table->string('customer_name', 100)->nullable()->comment('顧客名');
            $table->datetime('start_at')->comment('業務開始時間');
            $table->datetime('end_at')->comment('業務終了時間');
            $table->integer('work_total')->comment('業務時間(分)');
            $table->string('work_detail', 500)->nullable()->comment('業務詳細');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_works');
        Schema::dropIfExists('work_types');

    }
};
