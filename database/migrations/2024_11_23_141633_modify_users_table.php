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
        Schema::table('users', function (BluePrint $table) {
            $table->dropColumn('workplace_id');
            $table->dropColumn('department_id');
            $table->foreignId('workplace_id')->nullable()->comment('勤務先id')->after('resignation_date')->constrained()->onUpdate('cascade');
            $table->foreignId('department_id')->nullable()->comment('部署id')->after('workplace_id')->constrained()->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (BluePrint $table) {
            $table->dropForeign(['workplace_id']);
            $table->dropColumn('workplace_id');
            $table->bigInteger('workplace_id')->nullable()->comment('勤務先id')->after('resignation_date');
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
            $table->bigInteger('department_id')->nullable()->comment('部署id')->after('workplace_id');
        });
    }
};
