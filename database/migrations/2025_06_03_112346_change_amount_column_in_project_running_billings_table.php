<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('project_running_billings', function (Blueprint $table) {
            // decimalの小数点以下を0に変更
            $table->decimal('amount', 10, 0)->change();
        });
    }

    public function down()
    {
        Schema::table('project_running_billings', function (Blueprint $table) {
            // 元に戻すなら小数点以下2に戻す
            $table->decimal('amount', 10, 2)->change();
        });
    }
};
