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
            $table->string('estimate_no')->nullable()->comment('見積No.')->change();
            $table->date('estimate_create_date')->nullable()->comment('見積作成日')->after('estimate_money');
            $table->date('order_entry_date')->nullable()->comment('受注表登録日')->after('order_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('order_entry_date');
            $table->dropColumn('estimate_create_date');
        });
    }
};
