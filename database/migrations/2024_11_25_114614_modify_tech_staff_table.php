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
        Schema::rename('tech_staffs', 'project_staffs');

        Schema::table('project_staffs', function (Blueprint $table) {
            $table->tinyInteger('role')->comment('役割 0:営業/1:技術')->after('user_id');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['sales_staff']);
            $table->dropColumn('sales_staff');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('project_staffs', 'tech_staffs');

        Schema::table('tech_staffs', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('sales_staff')->nullable()->comment('営業担当')->references('id')->on('users')->onUpdate('cascade');
        });
    }
};
