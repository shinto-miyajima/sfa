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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_staff')->nullable()->comment('営業担当')->references('id')->on('users')->onUpdate('cascade');
            $table->tinyInteger('accept')->nullable()->comment('成約状況 0:継続/1:成約/2:失注/3:予算');
            $table->bigInteger('customer_id')->comment('顧客id');
            $table->integer('customer_no')->comment('顧客No.（取引先コード）');
            $table->string('customer_name', 100)->comment('顧客名');
            $table->integer('estimate_no')->comment('見積No.');
            $table->integer('estimate_money')->comment('見積金額');
            $table->tinyInteger('sales_ratio')->nullable()->comment('営業割合');
            $table->integer('sales_money')->nullable()->comment('営業割合金額');
            $table->tinyInteger('tech_ratio')->nullable()->comment('技術割合');
            $table->integer('tech_money')->nullable()->comment('技術割合金額');
            $table->string('project_name', 300)->comment('案件名（見積件名）');
            $table->date('order_date')->comment('契約日（受注日）');
            $table->date('scheduled_delivery')->nullable()->comment('納期（納品予定日）');
            $table->date('scheduled_billing')->nullable()->comment('請求予定月');
            $table->date('own_deadline')->nullable()->comment('社内納期');
            $table->date('order_sheet_received')->nullable()->comment('受注管理表受理日');
            $table->integer('target_work_time')->nullable()->comment('目標作業時間(分)');
            $table->date('tech_start')->nullable()->comment('技術作業開始日');
            $table->date('tech_end')->nullable()->comment('技術作業終了日');
            $table->date('tech_check_date')->nullable()->comment('最終品質管理日（完成日）');
            $table->date('sales_check_date')->nullable()->comment('最終品質確認日（営業）');
            $table->date('delivery_date')->nullable()->comment('納品日');
            $table->date('billing_date')->nullable()->comment('請求月');
            $table->string('note', 500)->nullable()->comment('備考');
            $table->foreignId('own_reporter')->nullable()->comment('社内納期ホウレンソウ担当者')->references('id')->on('users')->onUpdate('cascade');
            $table->foreignId('customer_reporter')->nullable()->comment('客先納期ホウレンソウ担当者')->references('id')->on('users')->onUpdate('cascade');
            $table->tinyInteger('state')->comment('進行状況 0: 開始前/1: 進行中/2: 停滞中/3: 完了');
            $table->tinyInteger('issue')->nullable()->comment('不備・返却 0:戻し/1:完了');
            $table->tinyInteger('is_worry')->default(0)->comment('0: 懸念でない/1: 懸念');
            $table->string('worry_note', 500)->nullable()->comment('懸念備考');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
