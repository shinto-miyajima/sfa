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
        Schema::table('projects', function (Blueprint $table) {
            $table->bigInteger('customer_id')->nullable()->comment('顧客id')->change();
            $table->integer('customer_no')->nullable()->comment('顧客No.（取引先コード）')->change();
            $table->integer('estimate_no')->nullable()->comment('見積No.')->change();
            $table->integer('estimate_money')->nullable()->comment('見積金額')->change();
            $table->date('order_date')->nullable()->comment('契約日（受注日）')->change();
            $table->tinyInteger('state')->default(0)->comment('進行状況 0: 開始前/1: 進行中/2: 停滞中/3: 完了')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->bigInteger('customer_id')->comment('顧客id')->change();
            $table->integer('customer_no')->comment('顧客No.（取引先コード）')->change();
            $table->integer('estimate_no')->comment('見積No.')->change();
            $table->integer('estimate_money')->comment('見積金額')->change();
            $table->date('order_date')->comment('契約日（受注日）')->change();
            $table->tinyInteger('state')->comment('進行状況 0: 開始前/1: 進行中/2: 停滞中/3: 完了')->change();
        });
    }
};
