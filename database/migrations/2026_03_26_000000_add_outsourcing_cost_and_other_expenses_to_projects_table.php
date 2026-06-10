<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->integer('outsourcing_cost')
                ->default(0)
                ->comment('外注費')
                ->after('order_entry_date');

            $table->integer('other_expenses')
                ->default(0)
                ->comment('その他経費')
                ->after('outsourcing_cost');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['outsourcing_cost', 'other_expenses']);
        });
    }
};
